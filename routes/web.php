<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Application;
use App\Http\Controllers\User\CartController;
use App\Http\Controllers\User\CheckoutController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\User\UserAddressController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminBrandController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminBestSellerController;
use App\Http\Controllers\Admin\AdminCollectionController;
use App\Http\Controllers\Admin\AdminProductVariationController;
use App\Http\Controllers\Admin\AdminSocialController;
use App\Http\Controllers\User\IveriReturnController;

//user routes

// Blade (non-Inertia) pages: force a full page load when reached from an Inertia <Link>
Route::middleware(\App\Http\Middleware\FullPageVisit::class)->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('home');
    Route::get('/about', [UserController::class, 'about'])->name('about');
});
Route::get('/products', [UserController::class, 'products'])->name('products.index');
// Products are addressed by their random public code, never the database id
Route::get('/products/{product:public_id}', [UserController::class, 'show'])->name('products.show');
Route::get('/collections/{slug}', [UserController::class, 'collection'])->name('collections.show');

// Static pages
Route::get('/privacy', function () {
    return Inertia::render('User/Privacy');
})->name('privacy');

Route::get('/terms', function () {
    return Inertia::render('User/Terms');
})->name('terms');

Route::get('/contact', function () {
    return Inertia::render('User/Contact');
})->name('contact');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    'redirectAdmin',
])->group(function () {
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');
});

//add to cart route

Route::prefix('cart')->controller(CartController::class)->group(function () {
    Route::get('view', 'view')->name('cart.view');
    Route::post('store/{product}', [CartController::class, 'store'])->name('cart.store');
    Route::patch('update/{product}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('delete/{product}', [CartController::class, 'destroy'])->name('cart.destroy');
});

//checkout routes
Route::prefix('checkout')->controller(CheckoutController::class)->group(function () {
    Route::get('index', 'index')->name('checkout.index');
    Route::post('process', 'process')->name('checkout.process');
    Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified'])->group(function () {
        Route::get('payment/{order}', 'payment')->name('checkout.payment');
        Route::get('success', 'success')->name('checkout.success');
        Route::get('failed', 'failed')->name('checkout.failed');
    });
});

// iVeri sends the customer back here from its card page; it posts from its own site, so no CSRF token.
// The browser leaves the session cookie off that cross-site POST, so this route must not start a session:
// a fresh one would overwrite the customer's cookie and log them out. The GET it redirects to has their session.
Route::match(['get', 'post'], '/payments/iveri/return/{outcome}', IveriReturnController::class)
    ->whereIn('outcome', ['success', 'fail', 'trylater', 'error'])
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \App\Http\Middleware\HandleInertiaRequests::class,
    ])
    ->name('payments.iveri.return');

//user orders routes
Route::prefix('orders')->controller(\App\Http\Controllers\User\OrderController::class)->group(function () {
    Route::get('/', 'index')->name('orders.index');
    Route::get('/{id}', 'show')->name('orders.show');
});

//user address routes
Route::prefix('addresses')->controller(UserAddressController::class)->middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified'])->group(function () {
    Route::get('create', 'create')->name('addresses.create');
    Route::post('store', 'store')->name('addresses.store');
});

//admin routes- no auth required here
Route::group(['prefix' => 'admin',], function () {
    Route::get('/login', [AdminAuthController::class, 'showloginform'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.post');
    Route::get('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

//admin routes- this routes are protected

Route::prefix('admin')->middleware(['auth','admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('admin.index');
    Route::resource('brands', AdminBrandController::class)->names('admin.brands');
    Route::resource('products', AdminProductController::class)->names('admin.products');
    // Colours, sizes and stock per colour + size
    Route::get('/products/{product}/variations', [AdminProductVariationController::class, 'edit'])->name('admin.products.variations.edit');
    Route::post('/products/{product}/variations', [AdminProductVariationController::class, 'update'])->name('admin.products.variations.update');
    Route::delete('/products/image/{id}',[AdminProductController::class,'deleteImage'])->name('admin.products.image.delete');
    Route::resource('users', AdminUserController::class)->names('admin.users');
    Route::resource('orders', AdminOrderController::class)->names('admin.orders');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('admin.orders.status.update');
    Route::post('/orders/{order}/payment/confirm', [AdminOrderController::class, 'confirmPayment'])->name('admin.orders.payment.confirm');
    Route::post('/orders/{order}/payment/reject', [AdminOrderController::class, 'rejectPayment'])->name('admin.orders.payment.reject');
    Route::resource('bestsellers', AdminBestSellerController::class)->names('admin.bestsellers');
    Route::resource('collections', AdminCollectionController::class)->names('admin.collections');
    Route::get('/social', [AdminSocialController::class, 'edit'])->name('admin.social.edit');
    Route::post('/social', [AdminSocialController::class, 'update'])->name('admin.social.update');
});
