<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ProductSeeder extends Seeder
{
    public function run()
    {
        $dir = public_path('Products');
        if (!File::isDirectory($dir)) {
            return;
        }

        $category = Category::firstOrCreate(
            ['categ_name' => 'General Goods'],
            ['description' => 'Store products']
        );

        $supplier = Supplier::firstOrCreate(
            ['supplier_name' => 'GB FEVE Store'],
            ['address' => 'Store Inventory', 'contact' => 'N/A', 'status' => true]
        );

        $userId = User::value('id');
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $files = collect(File::files($dir))
            ->filter(fn ($f) => in_array(strtolower($f->getExtension()), $allowedExt, true))
            ->sortBy(fn ($f) => strtolower($f->getFilename()))
            ->values();

        foreach ($files as $index => $file) {
            $filename = $file->getFilename();
            $rawName = pathinfo($filename, PATHINFO_FILENAME);
            $name = preg_replace('/[_]+/', ' ', $rawName);
            $name = preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', $name);
            $name = trim(preg_replace('/\s+/', ' ', $name));

            $imagePath = 'Products/' . $filename;
            $barcode = 'SKU-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);

            $product = Product::firstOrCreate(
                ['image' => $imagePath],
                [
                    'categ_id' => $category->id,
                    'name' => $name,
                    'barcode' => $barcode,
                    'status' => true,
                ]
            );

            $stock = Stock::firstOrCreate(
                ['product_id' => $product->id, 'supplier_id' => $supplier->id],
                [
                    'cost' => 10.00,
                    'selling_price' => 20.00,
                    'quantity' => 50,
                    'status' => true,
                ]
            );

            if ($stock->wasRecentlyCreated) {
                StockMovement::create([
                    'stock_id' => $stock->id,
                    'user_id' => $userId,
                    'type' => 'in',
                    'quantity' => (int) $stock->quantity,
                    'quantity_after' => (int) $stock->quantity,
                    'unit_cost' => $stock->cost,
                    'note' => 'Initial folder import',
                ]);
            }
        }
    }
}
