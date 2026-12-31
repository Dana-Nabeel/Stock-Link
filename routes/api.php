<?php

use App\Http\Controllers\Catalog\BrowseController;
use App\Http\Controllers\Catalog\CategoryController;
use App\Http\Controllers\Catalog\ProductController;
use App\Http\Controllers\Identity\AccountController;
use App\Http\Controllers\Identity\CurrentAccountController;
use App\Http\Controllers\Identity\EmailVerificationController;
use App\Http\Controllers\Identity\LogoutController;
use App\Http\Controllers\Identity\ReapplicationController;
use App\Http\Controllers\Identity\RegistrationController;
use App\Http\Controllers\Identity\RegistrationReviewController;
use App\Http\Controllers\Identity\SessionController;
use App\Http\Controllers\Notifications\LiveChannelController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Ordering\CartController;
use App\Http\Controllers\Ordering\IncomingOrderController;
use App\Http\Controllers\Ordering\OrderController;
use App\Http\Controllers\Ordering\OrderHistoryController;
use Illuminate\Support\Facades\Route;

// Story 13: public routes, limited to 5 requests a minute per client IP (spec 4.1).
Route::middleware('throttle:identity')->group(function () {
    Route::post('registrations', RegistrationController::class);
    Route::post('email-verifications', EmailVerificationController::class);
    Route::post('reapplications', ReapplicationController::class);
});

// Story 1: login is public and limited to 10 requests a minute per client IP (spec 4.1).
Route::post('sessions', SessionController::class)->middleware('throttle:login');

// Story 12: category reads, 120 requests a minute per logged-in user (spec 4.1).
Route::middleware(['auth:sanctum', 'account.active', 'throttle:reads'])->get('categories', [CategoryController::class, 'active']);

// Story 4: the store owner browses the supplier directory and catalogs, 120 reads a minute (spec 4.1).
Route::middleware(['auth:sanctum', 'account.active', 'throttle:reads', 'role:store'])->prefix('suppliers')->controller(BrowseController::class)->group(function () {
    Route::get('/', 'directory');
    Route::get('{supplier}/products', 'catalog');
});

// Story 6: the store owner submits the cart. Its limit, 10 new submissions a minute per store (spec 4.1), is counted by
// SubmitCart itself, because a replay of a used key is not counted.
Route::middleware(['auth:sanctum', 'account.active', 'role:store'])->post('orders', [OrderController::class, 'submit']);

// Every route below needs a session whose account is still approved and active (spec 4.1 "Sessions"). Role groups
// add `role:supplier`, `role:store` or `role:admin` (NFR-3).
Route::middleware(['auth:sanctum', 'account.active', 'throttle:authenticated'])->group(function () {
    Route::get('me', CurrentAccountController::class);

    // Story 16: log out of the current browser.
    Route::delete('sessions/current', LogoutController::class);

    // Story 9: every user's own notifications, and the private channel they arrive on live.
    Route::prefix('notifications')->controller(NotificationController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('unread-count', 'unreadCount');
        Route::get('{notification}', 'show');
        Route::post('{notification}/read', 'read');
    });
    Route::post('broadcasting/auth', LiveChannelController::class);

    // Story 14: the administrator reviews registrations.
    Route::middleware('role:admin')->prefix('admin/registrations')->controller(RegistrationReviewController::class)->group(function () {
        Route::get('/', 'queue');
        Route::get('{registration}', 'show');
        Route::post('{registration}/approval', 'approve');
        Route::post('{registration}/rejection', 'reject');
    });

    // Story 11: the administrator deactivates and reactivates approved accounts.
    Route::middleware('role:admin')->prefix('admin/accounts')->controller(AccountController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('{account}', 'show');
        Route::post('{account}/deactivation', 'deactivate');
        Route::post('{account}/reactivation', 'reactivate');
    });

    // Story 12: the administrator manages categories.
    Route::middleware('role:admin')->prefix('admin/categories')->controller(CategoryController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::patch('{category}', 'update');
        Route::post('{category}/deactivation', 'deactivate');
    });

    // Story 3: the supplier manages its own products.
    Route::middleware('role:supplier')->prefix('supplier/products')->controller(ProductController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::patch('{product}', 'update');
        Route::post('{product}/deactivation', 'deactivate');
    });

    // Stories 7 and 15: the supplier's incoming orders, one order's details, and its status changes.
    Route::middleware('role:supplier')->prefix('supplier/orders')->controller(IncomingOrderController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('{order}', 'show');
        Route::post('{order}/confirmation', 'confirm');
        Route::post('{order}/rejection', 'reject');
        Route::post('{order}/readiness', 'ready');
        Route::post('{order}/completion', 'complete');
    });

    // Story 8: the store owner's orders, and one order with its timeline.
    Route::middleware('role:store')->prefix('orders')->controller(OrderHistoryController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('{order}', 'show');
    });

    // Story 5: the store owner's cart.
    Route::middleware('role:store')->prefix('cart')->controller(CartController::class)->group(function () {
        Route::get('/', 'show');
        Route::post('lines', 'add');
        Route::patch('lines/{line}', 'change');
        Route::delete('lines/{line}', 'remove');
    });
});
