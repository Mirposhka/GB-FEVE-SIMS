<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(int $quantity = 5, float $price = 12.50): array
    {
        $user = User::create([
            'first_name' => 'Test',
            'last_name' => 'Cashier',
            'email' => 'cashier@example.com',
            'password' => bcrypt('password'),
        ]);

        $category = Category::create([
            'categ_name' => 'Beverages',
            'description' => 'Cold drinks',
        ]);

        $supplier = Supplier::create([
            'supplier_name' => 'Acme Supply',
            'address' => '123 Main St',
            'contact' => '555-0100',
            'status' => true,
        ]);

        $product = Product::create([
            'categ_id' => $category->id,
            'name' => 'Sparkling Water',
            'barcode' => 'SW-001',
            'status' => true,
        ]);

        $stock = Stock::create([
            'supplier_id' => $supplier->id,
            'product_id' => $product->id,
            'cost' => 6.00,
            'selling_price' => $price,
            'quantity' => $quantity,
            'status' => true,
        ]);

        return compact('user', 'category', 'supplier', 'product', 'stock');
    }

    public function testEndToEndCartAndTransactionalCheckout()
    {
        extract($this->seedCatalog(5, 12.50));

        // POS stocks JSON endpoint returns active stock with product
        $this->actingAs($user)
            ->getJson('/admin/stocks')
            ->assertOk()
            ->assertJsonPath('data.0.id', $stock->id)
            ->assertJsonPath('data.0.product.name', 'Sparkling Water');

        // Add to cart twice & change qty
        $this->actingAs($user)->postJson('/admin/cart', ['stock_id' => $stock->id])->assertNoContent();
        $this->actingAs($user)->postJson('/admin/cart', ['stock_id' => $stock->id])->assertNoContent();
        $this->actingAs($user)
            ->postJson('/admin/cart/change-qty', ['stock_id' => $stock->id, 'quantity' => 3])
            ->assertOk();

        // Exceeding stock is rejected
        $this->actingAs($user)
            ->postJson('/admin/cart/change-qty', ['stock_id' => $stock->id, 'quantity' => 6])
            ->assertStatus(400);

        // Checkout succeeds atomically
        $res = $this->actingAs($user)
            ->postJson('/admin/orders', ['customer_id' => null, 'amount' => 40.00])
            ->assertCreated()
            ->assertJson(['success' => true]);

        $order = Order::with(['items', 'payments'])->findOrFail($res->json('order_id'));
        $this->assertEquals(37.50, $order->total());
        $this->assertEquals(40.00, $order->receivedAmount());
        $this->assertEquals(2, $stock->fresh()->quantity);
        $this->assertCount(0, $user->fresh()->cart);

        // Dashboard renders with accurate capped revenue (37.50, not 40.00)
        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('37.50');
    }

    public function testCheckoutRejectsEmptyCartAndInsufficientStock()
    {
        extract($this->seedCatalog(2, 10.00));

        // Empty cart rejected
        $this->actingAs($user)
            ->postJson('/admin/orders', ['amount' => 10.00])
            ->assertStatus(422);
        $this->assertEquals(0, Order::count());

        // Cart holds 2 units, then inventory drops to 1 before checkout
        $this->actingAs($user)->postJson('/admin/cart', ['stock_id' => $stock->id])->assertNoContent();
        $this->actingAs($user)->postJson('/admin/cart/change-qty', ['stock_id' => $stock->id, 'quantity' => 2])->assertOk();
        $stock->update(['quantity' => 1]);

        $this->actingAs($user)
            ->postJson('/admin/orders', ['amount' => 20.00])
            ->assertStatus(422);

        $this->assertEquals(0, Order::count());
        $this->assertEquals(1, $stock->fresh()->quantity);
    }

    public function testDeleteGuardsStockRedirectAndSettingsAllowlist()
    {
        extract($this->seedCatalog(4, 15.00));

        // Linked category/supplier/product cannot be deleted
        $this->actingAs($user)->deleteJson("/admin/categories/{$category->id}")->assertStatus(409);
        $this->actingAs($user)->deleteJson("/admin/supplier/{$supplier->id}")->assertStatus(409);
        $this->actingAs($user)->deleteJson("/admin/products/{$product->id}")->assertStatus(409);

        // Stock update redirects cleanly to stocks.index
        $this->actingAs($user)
            ->put("/admin/stocks/{$stock->id}", [
                'supplier_id' => $supplier->id,
                'product_id' => $product->id,
                'cost' => 7.25,
                'selling_price' => 15.75,
                'quantity' => 0,
                'status' => 1,
            ])
            ->assertRedirect(route('stocks.index'));

        // Settings allowlist ignores arbitrary keys
        $this->actingAs($user)
            ->post('/admin/settings', [
                'app_name' => 'FEVE POS',
                'currency_symbol' => '$',
                'warning_quantity' => 5,
                'injected_key' => 'evil',
            ])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHas('success');

        $this->assertNull(Setting::where('key', 'injected_key')->first());
        $this->assertEquals('FEVE POS', Setting::where('key', 'app_name')->value('value'));

        // Smoke-render every core admin & auth page to verify zero Blade/view errors
        foreach ([
            '/admin',
            '/admin/cart',
            '/admin/orders',
            '/admin/stocks',
            '/admin/stocks/create',
            "/admin/stocks/{$stock->id}/edit",
            '/admin/products',
            '/admin/products/create',
            "/admin/products/{$product->id}/edit",
            '/admin/categories',
            '/admin/categories/create',
            "/admin/categories/{$category->id}/edit",
            '/admin/supplier',
            '/admin/supplier/create',
            "/admin/supplier/{$supplier->id}/edit",
            '/admin/customers',
            '/admin/customers/create',
            '/admin/settings',
        ] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        // Smoke-render guest auth pages
        auth()->logout();
        foreach (['/login', '/register', '/password/reset'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function testStockInRestockAdjustmentsAndMovementLog()
    {
        extract($this->seedCatalog(5, 12.00));

        // Creating stock via controller logs initial 'in' movement
        $this->actingAs($user)
            ->post('/admin/stocks', [
                'supplier_id' => $supplier->id,
                'product_id' => $product->id,
                'cost' => 5.50,
                'selling_price' => 11.00,
                'quantity' => 10,
                'status' => 1,
            ])
            ->assertRedirect(route('stocks.index'));

        $newStock = Stock::latest('id')->first();
        $this->assertDatabaseHas('stock_movements', [
            'stock_id' => $newStock->id,
            'type' => 'in',
            'quantity' => 10,
            'quantity_after' => 10,
            'note' => 'Initial stock',
        ]);

        // Restock atomically increments stock & logs 'in' movement with new cost
        $this->actingAs($user)
            ->post("/admin/stocks/{$newStock->id}/restock", [
                'quantity' => 7,
                'unit_cost' => 6.25,
                'note' => 'PO-1042',
            ])
            ->assertRedirect(route('stocks.index'))
            ->assertSessionHas('success');

        $this->assertEquals(17, $newStock->fresh()->quantity);
        $this->assertEquals(6.25, (float) $newStock->fresh()->cost);
        $this->assertDatabaseHas('stock_movements', [
            'stock_id' => $newStock->id,
            'type' => 'in',
            'quantity' => 7,
            'quantity_after' => 17,
            'note' => 'PO-1042',
        ]);

        // Manual edit logs signed 'adjustment' delta
        $this->actingAs($user)
            ->put("/admin/stocks/{$newStock->id}", [
                'supplier_id' => $supplier->id,
                'product_id' => $product->id,
                'cost' => 6.25,
                'selling_price' => 11.00,
                'quantity' => 15,
                'status' => 1,
            ])
            ->assertRedirect(route('stocks.index'));

        $this->assertDatabaseHas('stock_movements', [
            'stock_id' => $newStock->id,
            'type' => 'adjustment',
            'quantity' => -2,
            'quantity_after' => 15,
        ]);

        // POS checkout logs 'out' movement with order reference
        $this->actingAs($user)->postJson('/admin/cart', ['stock_id' => $newStock->id])->assertNoContent();
        $this->actingAs($user)->postJson('/admin/cart/change-qty', ['stock_id' => $newStock->id, 'quantity' => 4])->assertOk();
        $orderRes = $this->actingAs($user)->postJson('/admin/orders', ['amount' => 44.00])->assertCreated();

        $this->assertDatabaseHas('stock_movements', [
            'stock_id' => $newStock->id,
            'type' => 'out',
            'quantity' => -4,
            'quantity_after' => 11,
            'note' => 'Order #' . $orderRes->json('order_id'),
        ]);

        // Movement log and low-stock filter pages render cleanly
        $this->actingAs($user)
            ->get('/admin/stocks/movements?type=in')
            ->assertOk()
            ->assertSee('PO-1042');

        $this->actingAs($user)
            ->get('/admin/stocks?filter=low')
            ->assertOk();
    }
}
