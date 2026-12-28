<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Bookings\BookingController;
use App\Http\Controllers\Bookings\GuestPropertyController;
use App\Http\Controllers\Bookings\HostReservationController;
use App\Http\Controllers\CheckIn\AccessCodeController;
use App\Http\Controllers\CheckIn\BookingCheckInController;
use App\Http\Controllers\CheckIn\HostCheckInGuideController;
use App\Http\Controllers\Cleaning\CleanerController;
use App\Http\Controllers\Cleaning\CleaningScheduleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\AmenityCatalogController;
use App\Http\Controllers\Admin\OversightDashboardController;
use App\Http\Controllers\BookingController as DepositBookingController;
use App\Http\Controllers\CoHostController;
use App\Http\Controllers\HostEarningsController;
use App\Http\Controllers\Messaging\ConversationController;
use App\Http\Controllers\Messaging\HostSearchController;
use App\Http\Controllers\Messaging\InboxController;
use App\Http\Controllers\Messaging\MessageController;
use App\Http\Controllers\Messaging\ReadReceiptController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Promotions\ApplyPromotionController;
use App\Http\Controllers\Promotions\GuestPromotionPreviewController;
use App\Http\Controllers\Promotions\HostPromotionController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyCalendarController;
use App\Http\Controllers\SecurityDepositController;
use App\Http\Controllers\WishlistCollectionController;
use App\Http\Middleware\PrivateMessagingResponse;
use App\Http\Middleware\RequireCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/reviews', [\App\Http\Controllers\ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/reviews/written', [\App\Http\Controllers\ReviewController::class, 'index'])->defaults('section', 'written')->name('reviews.written');
    Route::get('/reviews/pending', [\App\Http\Controllers\ReviewController::class, 'index'])->defaults('section', 'pending')->name('reviews.pending');
    Route::get('/reviews/received', [\App\Http\Controllers\ReviewController::class, 'index'])->defaults('section', 'received')->name('reviews.received');
    Route::get('/reviews/properties/{property}', [\App\Http\Controllers\ReviewController::class, 'index'])->whereNumber('property')->defaults('section', 'property')->name('reviews.property');

    Route::get('/bookings/{booking}/reviews/create', [\App\Http\Controllers\ReviewController::class, 'create'])
        ->whereNumber('booking')->name('reviews.create');
    Route::post('/bookings/{booking}/reviews', [\App\Http\Controllers\ReviewController::class, 'store'])
        ->whereNumber('booking')->middleware([RequireCsrfToken::class, 'throttle:20,1'])->name('reviews.store');
    Route::get('/reviews/{review}', [\App\Http\Controllers\ReviewController::class, 'show'])
        ->whereNumber('review')->name('reviews.show');

    // F4: guest booking request and Instant Book
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])
        ->whereNumber('booking')->middleware(PrivateMessagingResponse::class)->name('bookings.show');
    Route::get('/properties', [GuestPropertyController::class, 'index'])->name('properties.index');
    Route::get('/properties/{property}', [GuestPropertyController::class, 'show'])
        ->whereNumber('property')->name('properties.show');
    Route::get('/properties/{property}/booking-quote', [BookingController::class, 'quote'])
        ->whereNumber('property')->middleware('throttle:60,1')->name('bookings.quote');
    Route::post('/properties/{property}/bookings', [BookingController::class, 'store'])
        ->whereNumber('property')->middleware([RequireCsrfToken::class, 'throttle:20,1'])->name('properties.bookings.store');

    // F5: host reservation management
    Route::controller(HostReservationController::class)->prefix('host/reservations')->name('host.reservations.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{booking}', 'show')->whereNumber('booking')->middleware(PrivateMessagingResponse::class)->name('show');
        Route::middleware(RequireCsrfToken::class)->group(function () {
            Route::patch('/{booking}/approve', 'approve')->whereNumber('booking')->name('approve');
            Route::patch('/{booking}/reject', 'reject')->whereNumber('booking')->name('reject');
            Route::patch('/{booking}/complete', 'complete')->whereNumber('booking')->name('complete');
        });
    });

    // F8: digital check-in. PrivateMessagingResponse keeps codes out of the browser cache.
    Route::middleware(PrivateMessagingResponse::class)->group(function () {
        Route::get('/bookings/{booking}/check-in', [BookingCheckInController::class, 'show'])
            ->whereNumber('booking')->name('bookings.check-in');
        Route::get('/properties/{property}/check-in-guide', [HostCheckInGuideController::class, 'edit'])
            ->whereNumber('property')->name('properties.check-in-guide.edit');
    });
    Route::middleware(RequireCsrfToken::class)->group(function () {
        Route::put('/properties/{property}/check-in-guide', [HostCheckInGuideController::class, 'update'])
            ->whereNumber('property')->name('properties.check-in-guide.update');
        Route::post('/host/reservations/{booking}/access-code', [AccessCodeController::class, 'regenerate'])
            ->whereNumber('booking')->name('host.reservations.access-code.regenerate');
        Route::delete('/host/reservations/{booking}/access-code', [AccessCodeController::class, 'revoke'])
            ->whereNumber('booking')->name('host.reservations.access-code.revoke');
    });

    // F9: cleaning schedule and crew
    Route::prefix('host')->name('host.')->group(function () {
        Route::get('/cleaning', [CleaningScheduleController::class, 'index'])->name('cleaning.index');
        Route::get('/cleaners', [CleanerController::class, 'index'])->name('cleaners.index');
        Route::get('/cleaners/{cleaner}/edit', [CleanerController::class, 'edit'])->whereNumber('cleaner')->name('cleaners.edit');
        Route::middleware(RequireCsrfToken::class)->group(function () {
            Route::patch('/cleaning/{cleaningTask}', [CleaningScheduleController::class, 'update'])
                ->whereNumber('cleaningTask')->name('cleaning.update');
            Route::post('/cleaners', [CleanerController::class, 'store'])->name('cleaners.store');
            Route::patch('/cleaners/{cleaner}', [CleanerController::class, 'update'])->whereNumber('cleaner')->name('cleaners.update');
            Route::delete('/cleaners/{cleaner}', [CleanerController::class, 'destroy'])->whereNumber('cleaner')->name('cleaners.destroy');
        });
    });

    // F19: in-app notifications. The inbox can show access codes, so it stays out of the browser cache.
    Route::controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', 'index')->middleware(PrivateMessagingResponse::class)->name('index');
        Route::middleware(RequireCsrfToken::class)->group(function () {
            Route::patch('/read', 'markAllAsRead')->name('read-all');
            Route::patch('/{notification}/read', 'markAsRead')->whereUuid('notification')->name('read');
        });
    });

    // Team: direct booking from the deposits page
    Route::post('/bookings', [DepositBookingController::class, 'store'])->name('bookings.store');
    Route::delete('/bookings/{booking}', [DepositBookingController::class, 'destroy'])->whereNumber('booking')->name('bookings.destroy');

    Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
    Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
    Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])
        ->whereNumber('property')
        ->name('properties.edit');
    Route::put('/properties/{property}', [PropertyController::class, 'update'])
        ->whereNumber('property')
        ->name('properties.update');
    Route::get('/properties/{property}/calendar', [PropertyCalendarController::class, 'show'])
        ->whereNumber('property')
        ->name('properties.calendar.show');
    Route::patch('/properties/{property}/calendar', [PropertyCalendarController::class, 'update'])
        ->whereNumber('property')
        ->name('properties.calendar.update');
    Route::get('/properties/{property}/calendar/quote', [PropertyCalendarController::class, 'quote'])
        ->whereNumber('property')
        ->name('properties.calendar.quote');

    Route::prefix('admin/amenity-catalog')
        ->name('admin.amenities.')
        ->middleware('can:manage-amenity-catalog')
        ->controller(AmenityCatalogController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/categories', 'storeCategory')->name('categories.store');
            Route::put('/categories/{amenityCategory}', 'updateCategory')->whereNumber('amenityCategory')->name('categories.update');
            Route::patch('/categories/{amenityCategory}/toggle', 'toggleCategory')->whereNumber('amenityCategory')->name('categories.toggle');
            Route::post('/categories/{amenityCategory}/items', 'storeAmenity')->whereNumber('amenityCategory')->name('items.store');
            Route::put('/items/{amenity}', 'updateAmenity')->whereNumber('amenity')->name('items.update');
            Route::patch('/items/{amenity}/toggle', 'toggleAmenity')->whereNumber('amenity')->name('items.toggle');
        });

    Route::get('/discount-preview', GuestPromotionPreviewController::class)
        ->name('discount-preview.index');
    Route::post('/discount-preview', ApplyPromotionController::class)
        ->name('discount-preview.apply');

    Route::controller(HostPromotionController::class)->prefix('promotions')->name('promotions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{promotion}', 'show')->whereNumber('promotion')->name('show');
        Route::get('/{promotion}/edit', 'edit')->whereNumber('promotion')->name('edit');
        Route::match(['put', 'patch'], '/{promotion}', 'update')->whereNumber('promotion')->name('update');
        Route::patch('/{promotion}/activate', 'activate')->whereNumber('promotion')->name('activate');
        Route::patch('/{promotion}/pause', 'pause')->whereNumber('promotion')->name('pause');
        Route::delete('/{promotion}', 'destroy')->whereNumber('promotion')->name('destroy');
    });

    Route::middleware(PrivateMessagingResponse::class)->group(function () {
        Route::get('/messages', [InboxController::class, 'index'])->name('messages.index');
        Route::get('/messages/search', HostSearchController::class)
            ->middleware('throttle:messaging-search')
            ->name('messages.search');
        Route::get('/messages/inbox', [InboxController::class, 'poll'])->name('messages.inbox');
        Route::post('/messages/conversations', [ConversationController::class, 'store'])
            ->middleware([RequireCsrfToken::class, 'throttle:messaging-send'])
            ->name('messages.conversations.store');
        Route::get('/messages/conversations/{conversation}', [ConversationController::class, 'show'])
            ->whereNumber('conversation')
            ->name('messages.show');
        Route::delete('/messages/conversations/{conversation}', [ConversationController::class, 'destroy'])
            ->whereNumber('conversation')
            ->middleware(RequireCsrfToken::class)
            ->name('messages.destroy');
        Route::get('/messages/conversations/{conversation}/items', [MessageController::class, 'index'])
            ->whereNumber('conversation')
            ->name('messages.items');
        Route::post('/messages/conversations/{conversation}/items', [MessageController::class, 'store'])
            ->whereNumber('conversation')
            ->middleware([RequireCsrfToken::class, 'throttle:messaging-send'])
            ->name('messages.store');
        Route::post('/messages/conversations/{conversation}/read', ReadReceiptController::class)
            ->whereNumber('conversation')
            ->middleware(RequireCsrfToken::class)
            ->name('messages.read');
    });

    Route::prefix('deposits')
        ->name('deposits.')
        ->controller(SecurityDepositController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{deposit}', 'show')->whereNumber('deposit')->name('show');
            Route::post('/{deposit}/release', 'release')->whereNumber('deposit')->name('release');
            Route::post('/{deposit}/claim', 'claim')->whereNumber('deposit')->name('claim');
            Route::post('/{deposit}/dispute', 'dispute')->whereNumber('deposit')->name('dispute');
            Route::post('/{deposit}/resolve', 'resolve')->whereNumber('deposit')->name('resolve');
            Route::delete('/{deposit}', 'destroy')->whereNumber('deposit')->name('destroy');
        });

    Route::prefix('earnings')
        ->name('earnings.')
        ->controller(HostEarningsController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/accounts', 'storeAccount')->name('accounts.store');
            Route::delete('/accounts/{account}', 'destroyAccount')->whereNumber('account')->name('accounts.destroy');
            Route::post('/payouts', 'requestPayout')->name('payouts.store');
            Route::delete('/payouts/{batch}', 'destroyPayout')->whereNumber('batch')->name('payouts.destroy');
            Route::get('/export', 'exportCsv')->name('export');
        });

    Route::prefix('wishlists')
        ->name('wishlists.')
        ->controller(WishlistCollectionController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{collection}', 'show')->whereNumber('collection')->name('show');
            Route::put('/{collection}', 'update')->whereNumber('collection')->name('update');
            Route::delete('/{collection}', 'destroy')->whereNumber('collection')->name('destroy');
            Route::post('/{collection}/items', 'addProperty')->whereNumber('collection')->name('items.store');
            Route::delete('/{collection}/items/{property}', 'removeProperty')->whereNumber(['collection', 'property'])->name('items.destroy');
            Route::post('/quick-save/{property}', 'toggleQuickSave')->whereNumber('property')->name('quick-save');
        });

    Route::prefix('co-hosts')
        ->name('cohosts.')
        ->controller(CoHostController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/invite', 'invite')->name('invite');
            Route::patch('/{coHost}/permissions', 'updatePermissions')->whereNumber('coHost')->name('permissions.update');
            Route::post('/{coHost}/accept', 'accept')->whereNumber('coHost')->name('accept');
            Route::post('/{coHost}/decline', 'decline')->whereNumber('coHost')->name('decline');
            Route::delete('/{coHost}', 'revoke')->whereNumber('coHost')->name('revoke');
            Route::delete('/{coHost}/remove', 'destroy')->whereNumber('coHost')->name('destroy');
        });

    Route::prefix('admin/oversight')
        ->name('admin.oversight.')
        ->middleware('can:access-admin-oversight')
        ->controller(OversightDashboardController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::patch('/properties/{property}/toggle', 'togglePropertyStatus')->whereNumber('property')->name('properties.toggle');
            Route::patch('/users/{user}/toggle', 'toggleUserSuspension')->whereNumber('user')->name('users.toggle');
            Route::delete('/users/{user}', 'destroyUser')->whereNumber('user')->name('users.destroy');
            Route::patch('/co-hosts/{coHost}/toggle', 'toggleCoHostSuspension')->whereNumber('coHost')->name('cohosts.toggle');
            Route::delete('/co-hosts/{coHost}', 'destroyCoHost')->whereNumber('coHost')->name('cohosts.destroy');
            Route::patch('/payouts/{batch}/paid', 'markPayoutPaid')->whereNumber('batch')->name('payouts.paid');
            Route::post('/logs/{action}/undo', 'undoModerationAction')->whereNumber('action')->name('logs.undo');
            Route::delete('/logs/{action}', 'destroyLog')->whereNumber('action')->name('logs.destroy');
        });

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::get('/wishlists/shared/{token}', [WishlistCollectionController::class, 'shared'])
    ->name('wishlists.shared');
