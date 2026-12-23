<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\UserHomeController;

Route::get('/landing-page', function () {
    return view('landing-page');
})->name('landing.page');

// Auth Route
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// View Page Route
Route::get('/login', function () {
    return view('login');
})->name('login.page');
Route::get('/register', function () {
    return view('register');
})->name('register.page');

// Route::get('/', function () { return view('components.user-home', ['title' => 'Home']); })->name('user.home');
Route::get('/', [UserHomeController::class, 'index'])->name('user.home');
Route::get('/product', [ProductController::class, 'index'])->name('user.product');
Route::get('/product/{id}', [ProductController::class, 'show'])->name('user.product.detail');

// Laman wajib login
Route::middleware('auth.token')->group(function () {
    // Route::get('/product', function () { return view('components.user-product', ['title' => 'Product']); })->name('user.product');    // User Profile
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'index'])->name('user.profile');
    Route::put('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('user.profile.update');

    // Cart Routes
    Route::get('/cart', [App\Http\Controllers\CartController::class, 'index'])->name('user.cart');
    Route::post('/cart/add', [App\Http\Controllers\CartController::class, 'store'])->name('cart.add');
    Route::post('/cart/update/{itemId}', [App\Http\Controllers\CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/remove/{itemId}', [App\Http\Controllers\CartController::class, 'destroy'])->name('cart.remove');
    Route::post('/checkout', [App\Http\Controllers\CartController::class, 'checkout'])->name('checkout');
    // Pesan ulang: masukkan barang dari pesanan yang gagal/dibatalkan kembali ke keranjang
    Route::post('/cart/reorder/{orderCode}', [App\Http\Controllers\CartController::class, 'reorder'])->name('cart.reorder');

    // Pembatalan pesanan oleh pelanggan (hanya untuk pesanan pending)
    Route::post('/orders/cancel', [App\Http\Controllers\UserOrderController::class, 'cancel'])->name('user.order.cancel');

    // Cek berkala status akun (logout paksa kalau dinonaktifkan/dihapus admin)
    Route::get('/session/check', [App\Http\Controllers\SessionController::class, 'check'])->name('session.check');

    // Payment Status Check
    Route::get('/payment/check', [App\Http\Controllers\PaymentController::class, 'checkStatus'])->name('payment.check');

    Route::prefix('admin')->middleware('admin')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/top-products', [App\Http\Controllers\AdminDashboardController::class, 'topProducts'])->name('admin.top-products');

        // Admin Product Pages
        Route::get('/products', [AdminProductController::class, 'index'])->name('admin.product');
        Route::get('/products/create', [AdminProductController::class, 'create'])->name('admin.product.create');
        Route::post('/products/store', [AdminProductController::class, 'store'])->name('admin.product.store');
        Route::get('/products/edit/{id}', [AdminProductController::class, 'edit'])->name('admin.product.edit');
        Route::post('/products/update/{id}', [AdminProductController::class, 'update'])->name('admin.product.update');
        Route::delete('/products/delete', [AdminProductController::class, 'delete'])->name('admin.product.delete');

        // Admin Category Pages
        Route::get('/products/category/create', [AdminCategoryController::class, 'create'])->name('admin.product.category.create');
        Route::post('/products/category/store', [AdminCategoryController::class, 'store'])->name('admin.product.category.store');
        Route::get('/products/category/edit/{id}', [AdminCategoryController::class, 'edit'])->name('admin.product.category.edit');
        Route::post('/products/category/update/{id}', [AdminCategoryController::class, 'update'])->name('admin.product.category.update');
        Route::delete('/products/category/delete', [AdminCategoryController::class, 'delete'])->name('admin.product.category.delete');

        // Admin User Management
        Route::get('/users', [App\Http\Controllers\AdminUserController::class, 'index'])->name('admin.user');
        Route::get('/users/edit/{id}', [App\Http\Controllers\AdminUserController::class, 'edit'])->name('admin.user.edit');
        Route::post('/users/update/{id}', [App\Http\Controllers\AdminUserController::class, 'update'])->name('admin.user.update');
        Route::put('/users/status', [App\Http\Controllers\AdminUserController::class, 'toggleStatus'])->name('admin.user.status');
        Route::delete('/users/delete', [App\Http\Controllers\AdminUserController::class, 'destroy'])->name('admin.user.delete');

        // Admin Order Management  
        Route::get('/orders', [App\Http\Controllers\AdminOrderController::class, 'index'])->name('admin.order');

        // Laporan Penjualan
        Route::get('/reports', [App\Http\Controllers\AdminReportController::class, 'index'])->name('admin.report');
        Route::get('/reports/pdf', [App\Http\Controllers\AdminReportController::class, 'pdf'])->name('admin.report.pdf');
        Route::get('/reports/excel', [App\Http\Controllers\AdminReportController::class, 'excel'])->name('admin.report.excel');
        Route::get('/orders/data', [App\Http\Controllers\AdminOrderController::class, 'data'])->name('admin.order.data');
        Route::get('/orders/show/{orderCode}', [App\Http\Controllers\AdminOrderController::class, 'show'])->name('admin.order.show');
        Route::post('/orders/update-status', [App\Http\Controllers\AdminOrderController::class, 'updateStatus'])->name('admin.order.updateStatus');
        Route::post('/orders/update-shipping-status', [App\Http\Controllers\AdminOrderController::class, 'updateShippingStatus'])->name('admin.order.updateShippingStatus');
        Route::delete('/orders/delete', [App\Http\Controllers\AdminOrderController::class, 'destroy'])->name('admin.order.delete');
    });
});