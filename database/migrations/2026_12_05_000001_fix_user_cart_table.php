<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        $existing = Schema::hasTable('user_cart')
            ? DB::table('user_cart')
                ->select('user_id', 'stock_id', DB::raw('SUM(quantity) as quantity'))
                ->groupBy('user_id', 'stock_id')
                ->get()
            : collect();

        Schema::dropIfExists('user_cart');

        Schema::create('user_cart', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('stock_id')->constrained('stocks')->onDelete('cascade');
            $table->unsignedInteger('quantity');
            $table->unique(['user_id', 'stock_id']);
        });

        foreach ($existing as $row) {
            if ($row->user_id && $row->stock_id && $row->quantity > 0) {
                DB::table('user_cart')->insert([
                    'user_id' => $row->user_id,
                    'stock_id' => $row->stock_id,
                    'quantity' => $row->quantity,
                ]);
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('user_cart');

        Schema::create('user_cart', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('stock_id')->constrained('stocks')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->unsignedInteger('quantity');
        });
    }
};
