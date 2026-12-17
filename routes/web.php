<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminRolePermissionController;
use App\Http\Controllers\AdminShippingCourierController;
use App\Http\Controllers\AdminShippingOriginController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CategoryProductController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductDiscountController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RajaOngkirShippingController;
use App\Http\Controllers\StorefrontController;
use App\Models\CategoryProduct;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/produk-kami', [StorefrontController::class, 'products'])->name('products.public');
Route::get('/aboutUs', [StorefrontController::class, 'about'])->name('about');
Route::redirect('/about-us', '/aboutUs');
Route::get('/keranjang/produk', [StorefrontController::class, 'cartProducts'])->name('cart.products');
Route::get('/keranjang/wilayah', [RajaOngkirShippingController::class, 'destinations'])
    ->middleware('throttle:30,1')
    ->name('cart.shipping.destinations');
Route::get('/keranjang/lokasi-pengiriman', [RajaOngkirShippingController::class, 'origins'])
    ->middleware('throttle:60,1')
    ->name('cart.shipping.origins');
Route::post('/keranjang/cek-ongkir', [RajaOngkirShippingController::class, 'estimate'])
    ->middleware('throttle:10,1')
    ->name('cart.shipping.estimate');
Route::get('/detail/{product}', [StorefrontController::class, 'detail'])
    ->name('detail');
Route::post('/keranjang/cek-voucher', [CheckoutController::class, 'validateVoucher'])
    ->middleware('throttle:20,1')
    ->name('cart.voucher.validate');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->name('checkout.store');

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'active', 'can:dashboard.view'])->name('dashboard');

Route::middleware(['auth', 'active', 'can:dashboard.view'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('lactonaAdmin')->middleware(['auth', 'active'])->group(function () {
    Route::get('/', function () {
        $totalProducts = Product::count();
        $totalCategories = CategoryProduct::count();

        $activeProducts = Product::where('is_active', true)->count();
        $inactiveProducts = Product::where('is_active', false)->count();

        $recentProducts = Product::with('category')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalProducts',
            'totalCategories',
            'activeProducts',
            'inactiveProducts',
            'recentProducts'
        ));
    })->middleware('can:dashboard.view')->name('admin.dashboard');

    Route::get('products/search', [ProductController::class, 'search'])
        ->middleware('can:products.manage')
        ->name('admin.products.search');
    Route::post('products/variant-option-suggestions', [ProductController::class, 'storeVariantOptionSuggestion'])
        ->middleware('can:products.manage')
        ->name('admin.products.variant-options.store');
    Route::resource('products', ProductController::class)
        ->except('show')
        ->middleware('can:products.manage')
        ->names('admin.products');
    Route::get('vouchers', [VoucherController::class, 'index'])
        ->middleware('can:discounts.manage')->name('admin.vouchers.index');
    Route::get('vouchers/create', [VoucherController::class, 'create'])
        ->middleware('can:discounts.manage')->name('admin.vouchers.create');
    Route::post('vouchers', [VoucherController::class, 'store'])
        ->middleware('can:discounts.manage')->name('admin.vouchers.store');
    Route::get('vouchers/{voucher}/download', [VoucherController::class, 'download'])
        ->middleware('can:discounts.manage')->name('admin.vouchers.download');
    Route::delete('vouchers/{voucher}', [VoucherController::class, 'destroy'])
        ->middleware('can:discounts.manage')->name('admin.vouchers.destroy');

    Route::resource('discounts', ProductDiscountController::class)
        ->except('show')
        ->middleware('can:discounts.manage')
        ->names('admin.discounts');
    Route::resource('categoryProducts', CategoryProductController::class)
        ->except('show')
        ->middleware('can:categories.manage')
        ->names('admin.categoryProducts');

    Route::prefix('orders')
        ->middleware('can:orders.manage')
        ->name('admin.orders.')
        ->group(function () {
            Route::get('/', [AdminOrderController::class, 'index'])
                ->name('index');
            Route::get('/{order}', [AdminOrderController::class, 'show'])
                ->name('show');
            Route::patch('/{order}/status', [AdminOrderController::class, 'updateStatus'])
                ->name('update-status');

            Route::middleware('role:superadmin')->group(function () {
                Route::delete('/{order}', [AdminOrderController::class, 'destroy'])
                    ->name('destroy');
            });
        });

    Route::prefix('users')->middleware('can:users.manage')->name('admin.users.')->group(function () {
        Route::get('/', [AdminUserController::class, 'index'])->name('index');
        Route::get('/create', [AdminUserController::class, 'create'])->name('create');
        Route::post('/', [AdminUserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [AdminUserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [AdminUserController::class, 'update'])->name('update');
        Route::delete('/{user}', [AdminUserController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('roles')
        ->middleware('role:superadmin')
        ->name('admin.roles.')
        ->group(function () {
            Route::get('/', [AdminRolePermissionController::class, 'index'])->name('index');
            Route::get('/{roleName}/edit', [AdminRolePermissionController::class, 'edit'])->name('edit');
            Route::put('/{roleName}', [AdminRolePermissionController::class, 'update'])->name('update');
        });

    Route::prefix('activity-logs')
        ->middleware('can:activity-logs.view')
        ->name('admin.activity-logs.')
        ->group(function () {
            Route::get('/', [ActivityLogController::class, 'index'])
                ->name('index');
        });

    Route::prefix('pengaturan/ekspedisi')
        ->middleware('can:shipping-couriers.manage')
        ->name('admin.shipping-couriers.')
        ->group(function () {
            Route::get('/', [AdminShippingCourierController::class, 'index'])->name('index');
            Route::put('/', [AdminShippingCourierController::class, 'update'])->name('update');
        });

    Route::prefix('pengaturan/lokasi-pengiriman')
        ->middleware('can:shipping-origins.manage')
        ->name('admin.shipping-origins.')
        ->group(function () {
            Route::get('/', [AdminShippingOriginController::class, 'index'])->name('index');
            Route::get('/create', [AdminShippingOriginController::class, 'create'])->name('create');
            Route::post('/', [AdminShippingOriginController::class, 'store'])->name('store');
            Route::get('/{shippingOrigin}/edit', [AdminShippingOriginController::class, 'edit'])
                ->whereNumber('shippingOrigin')
                ->name('edit');
            Route::put('/{shippingOrigin}', [AdminShippingOriginController::class, 'update'])
                ->whereNumber('shippingOrigin')
                ->name('update');
            Route::delete('/{shippingOrigin}', [AdminShippingOriginController::class, 'destroy'])
                ->whereNumber('shippingOrigin')
                ->name('destroy');
        });
});

require __DIR__.'/auth.php';
