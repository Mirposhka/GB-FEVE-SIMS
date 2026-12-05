<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\CategoryController;


use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return redirect('/admin');
});

Auth::routes();

Route::prefix('admin')->middleware('auth')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'store'])->name('settings.store');
    Route::resource('products', controller: ProductController::class);
   



    Route::resource('customers', CustomerController::class);
    Route::resource('orders', OrderController::class);

    Route::get('stock', [StockController::class, 'stock'])->name('stock.stock');
    Route::get('stock/create', [StockController::class, 'create'])->name('stock.create');
    Route::post('stock', [StockController::class, 'store'])->name('stock.store');
    Route::get('stocks', [StockController::class, 'index'])->name('stocks.index');

    Route::get('stocks/{stock}/edit', [StockController::class, 'edit'])->name('stocks.edit');
   Route::put('stocks/{stock}', [StockController::class, 'update'])->name('stocks.update');   
   Route::delete('stocks/{id}', [StockController::class, 'destroy'])->name('stock.destroy');
 

    Route::get('/supplier', [SupplierController::class, 'index'])->name('supplier.index');
    Route::get('supplier/create', [SupplierController::class, 'create'])->name('supplier.create');
    Route::resource('supplier', SupplierController::class);
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('supplier.store');


    Route::get('/category', [CategoryController::class, 'index'])->name('category.index');
    Route::resource('categories', CategoryController::class);

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::post('/cart/change-qty', [CartController::class, 'changeQty']);
    Route::delete('/cart/delete', [CartController::class, 'delete']);
    Route::delete('/cart/empty', [CartController::class, 'empty']);
});
