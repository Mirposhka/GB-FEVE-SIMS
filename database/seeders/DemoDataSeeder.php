<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run()
    {
        $admin = User::orderBy('id')->first();

        if (!$admin) {
            return;
        }

        collect([
            'General Goods' => 'Uncategorized store items',
            'Beverages' => 'Soft drinks, water, and juices',
            'Snacks' => 'Chips, biscuits, and candies',
            'Canned Goods' => 'Canned meat, fish, and vegetables',
            'Noodles' => 'Instant noodles and pasta',
            'Personal Care' => 'Soap, shampoo, and toiletries',
            'Household' => 'Cleaning and kitchen essentials',
            'Liquor' => 'Beer and spirits',
        ])->each(fn ($description, $name) => Category::firstOrCreate(
            ['categ_name' => $name],
            ['description' => $description]
        ));

        collect([
            ['San Miguel Distributors', 'Ortigas Ave, Pasig City', '0917-111-2233'],
            ['Universal Robina Corporation', 'Bagumbayan, Quezon City', '0918-222-3344'],
            ['Nestle Philippines', 'Makati City', '0919-333-4455'],
            ['Procter & Gamble Philippines', 'Taguig City', '0920-444-5566'],
            ['Puregold Wholesale', 'Mandaluyong City', '0921-555-6677'],
            ['Local Sari-Sari Depot', 'Bacoor, Cavite', '0922-666-7788'],
        ])->each(fn ($row) => Supplier::firstOrCreate(
            ['supplier_name' => $row[0]],
            ['address' => $row[1], 'contact' => $row[2], 'status' => true]
        ));

        $this->assignProductCategories();
        $this->assignStockSuppliers();

        $customers = collect([
            ['Maria', 'Santos', 'maria.santos@example.com', '0917-100-1001', '12 Mabini St, Manila'],
            ['Juan', 'Dela Cruz', 'juan.delacruz@example.com', '0918-200-2002', '45 Rizal Ave, Quezon City'],
            ['Ana', 'Reyes', 'ana.reyes@example.com', '0919-300-3003', '8 Luna St, Pasig City'],
            ['Pedro', 'Bautista', 'pedro.bautista@example.com', '0920-400-4004', '23 Bonifacio St, Makati City'],
            ['Liza', 'Mendoza', 'liza.mendoza@example.com', '0921-500-5005', '67 Aguinaldo Hwy, Cavite'],
            ['Carlo', 'Garcia', 'carlo.garcia@example.com', '0922-600-6006', '9 Sampaguita St, Taguig City'],
            ['Rosa', 'Villanueva', 'rosa.villanueva@example.com', '0923-700-7007', '31 Katipunan Ave, Quezon City'],
            ['Mark', 'Aquino', 'mark.aquino@example.com', '0924-800-8008', '18 Mabini St, Caloocan City'],
            ['Grace', 'Lim', 'grace.lim@example.com', '0925-900-9009', '5 Quezon Blvd, Manila'],
            ['Ramon', 'Castillo', 'ramon.castillo@example.com', '0926-101-0101', '72 Molino Rd, Bacoor'],
        ])->map(fn ($row) => Customer::firstOrCreate(
            ['email' => $row[2]],
            [
                'first_name' => $row[0],
                'last_name' => $row[1],
                'phone' => $row[3],
                'address' => $row[4],
                'user_id' => $admin->id,
            ]
        ));

        if (!Order::exists()) {
            $this->seedOrders($admin, $customers);
        }

        if ($admin->cart()->count() === 0) {
            foreach (Stock::where('status', true)->where('quantity', '>', 0)->take(2)->get() as $stock) {
                $admin->cart()->attach($stock->id, ['quantity' => 1]);
            }
        }
    }

    private function assignProductCategories()
    {
        $categories = Category::all();
        $general = $categories->firstWhere('categ_name', 'General Goods');

        if (!$general) {
            return;
        }

        $keywords = [
            'Beverages' => ['coke', 'pepsi', 'royal', 'sprite', 'nature', 'wilkins'],
            'Snacks' => ['chippy', 'cloud 9', 'fita', 'nova', 'piatos', 'rebisco', 'skyflakes'],
            'Canned Goods' => ['tuna', 'billaran', 'bistek', 'shabu'],
            'Noodles' => ['lucky'],
            'Personal Care' => ['clear', 'sep gard'],
            'Household' => ['toyo'],
            'Liquor' => ['ginebra', 'red horse', 'tanduay'],
        ];

        Product::where('categ_id', $general->id)->get()->each(function (Product $product) use ($keywords, $categories) {
            $name = strtolower($product->name);

            foreach ($keywords as $categoryName => $words) {
                foreach ($words as $word) {
                    if (str_contains($name, $word)) {
                        $product->update([
                            'categ_id' => $categories->firstWhere('categ_name', $categoryName)->id,
                        ]);

                        return;
                    }
                }
            }
        });
    }

    private function assignStockSuppliers()
    {
        $importedSupplier = Supplier::where('supplier_name', 'GB FEVE Store')->first();
        $suppliers = Supplier::where('supplier_name', '!=', 'GB FEVE Store')->get();

        if (!$importedSupplier || $suppliers->isEmpty()) {
            return;
        }

        $index = 0;

        foreach (Stock::where('supplier_id', $importedSupplier->id)->get() as $stock) {
            $stock->update([
                'supplier_id' => $suppliers[$index++ % $suppliers->count()]->id,
            ]);
        }
    }

    private function seedOrders(User $admin, $customers)
    {
        $stocks = Stock::where('status', true)->where('quantity', '>', 0)->get();

        if ($stocks->isEmpty() || $customers->isEmpty()) {
            return;
        }

        for ($i = 0; $i < 18; $i++) {
            $placedAt = now()
                ->subDays($i === 0 ? 0 : mt_rand(1, 29))
                ->setTime(mt_rand(9, 19), mt_rand(0, 59));

            $order = new Order([
                'customer_id' => $i % 4 === 0 ? null : $customers->random()->id,
                'user_id' => $admin->id,
            ]);
            $order->created_at = $placedAt;
            $order->updated_at = $placedAt;
            $order->save();

            $total = 0;
            $picked = $stocks->random(min($stocks->count(), mt_rand(1, 4)));

            foreach ($picked as $stock) {
                $quantity = min(mt_rand(1, 3), max(0, (int) $stock->quantity));

                if ($quantity < 1) {
                    continue;
                }

                $lineTotal = round($stock->selling_price * $quantity, 2);
                $total += $lineTotal;

                $item = $order->items()->make([
                    'selling_price' => $lineTotal,
                    'quantity' => $quantity,
                    'stock_id' => $stock->id,
                ]);
                $item->created_at = $placedAt;
                $item->updated_at = $placedAt;
                $item->save();

                $stock->quantity -= $quantity;
                $stock->save();

                $movement = new StockMovement([
                    'stock_id' => $stock->id,
                    'user_id' => $admin->id,
                    'type' => 'out',
                    'quantity' => -$quantity,
                    'quantity_after' => $stock->quantity,
                    'unit_cost' => $stock->cost,
                    'note' => "Order #{$order->id}",
                ]);
                $movement->created_at = $placedAt;
                $movement->updated_at = $placedAt;
                $movement->save();
            }

            $roll = mt_rand(1, 10);

            if ($roll === 1) {
                $paid = round($total / 2, 2);
            } elseif ($roll <= 6) {
                $paid = ceil($total / 10) * 10;
            } else {
                $paid = $total;
            }

            $payment = $order->payments()->make([
                'amount' => $paid,
                'user_id' => $admin->id,
            ]);
            $payment->created_at = $placedAt;
            $payment->updated_at = $placedAt;
            $payment->save();
        }
    }
}
