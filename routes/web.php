<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\RegistrationEmailController;
use App\Http\Controllers\Verification\VerificationController;
use App\Http\Controllers\Verification\PhoneVerificationController;
use App\Http\Controllers\Verification\IdentityVerificationController;
use App\Http\Controllers\Bookings\BookingController;
use App\Http\Controllers\Bookings\BookingCancellationController;
use App\Http\Controllers\Bookings\GuestPropertyController;
use App\Http\Controllers\Bookings\HostReservationController;
use App\Http\Controllers\CheckIn\AccessCodeController;
use App\Http\Controllers\CheckIn\BookingCheckInController;
use App\Http\Controllers\CheckIn\HostCheckInGuideController;
use App\Http\Controllers\Cleaning\CleanerController;
use App\Http\Controllers\Cleaning\CleaningScheduleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AccountAccessController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\Admin\AmenityCatalogController;
use App\Http\Controllers\Admin\IdentityReviewController;
use App\Http\Controllers\Admin\OversightDashboardController;
use App\Http\Controllers\BookingController as LegacyBookingController;
use App\Http\Controllers\CoHostController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\HostEarningsController;
use App\Http\Controllers\Messaging\ConversationController;
use App\Http\Controllers\Messaging\HostSearchController;
use App\Http\Controllers\Messaging\InboxController;

use App\Http\Controllers\Messaging\MessageController;
# it Import a class name so the file can refer to it simply as MessageController, 
# instead of using the full namespace path every time it is referenced in the code. 
#This makes the code cleaner and easier to read.


use App\Http\Controllers\Messaging\ReadReceiptController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Promotions\HostPromotionController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyCalendarController;
use App\Http\Controllers\SecurityDepositController;
use App\Http\Controllers\WishlistCollectionController;
use App\Http\Middleware\PrivateMessagingResponse;
use App\Http\Middleware\RequireCsrfToken;
use App\Http\Middleware\EnsureVerifiedAccount;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () { 
# when When the browser sends a GET request to /
# Laravel runs this anonymous function

    return Auth::check()
        ? redirect()->route('dashboard') #if true
        : redirect()->route('login'); #else
})->name('home');# home is the name of the route

Route::middleware(['guest', PrivateMessagingResponse::class])->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');

    Route::get('/register', [RegistrationEmailController::class, 'create'])->name('register');
    Route::post('/register/email', [RegistrationEmailController::class, 'send'])
        ->middleware([RequireCsrfToken::class, 'throttle:6,10'])->name('register.email.send');
    Route::post('/register/email/verify', [RegistrationEmailController::class, 'verify'])
        ->middleware([RequireCsrfToken::class, 'throttle:10,1'])->name('register.email.verify');
    Route::get('/register/details', [RegisteredUserController::class, 'create'])->name('register.details');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware([RequireCsrfToken::class, 'throttle:6,1'])
        ->name('register.store');
});

Route::middleware(['auth', 'prevent-back-history', EnsureVerifiedAccount::class])->group(function () {
    Route::get('/account', [AccountAccessController::class, 'account'])->name('account.show');
    Route::get('/help', [AccountAccessController::class, 'help'])->name('help.index');
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{propertyId}', [WishlistController::class, 'toggle'])
        ->whereNumber('propertyId')->middleware(RequireCsrfToken::class)->name('wishlist.toggle');
    Route::prefix('admin/identity-requests')->name('admin.identity.')
        ->middleware([PrivateMessagingResponse::class, 'can:viewAny,App\Models\IdentityVerification'])
        ->group(function () {
            Route::get('/', [IdentityReviewController::class, 'index'])->name('index');
            Route::get('/{identityVerification}', [IdentityReviewController::class, 'show'])->whereNumber('identityVerification')->name('show');
            Route::patch('/{identityVerification}/decision', [IdentityReviewController::class, 'decide'])
                ->whereNumber('identityVerification')->middleware([RequireCsrfToken::class, 'throttle:identity-reviews'])->name('decide');
        });
    Route::prefix('verification/identity')->name('verification.identity.')->middleware(PrivateMessagingResponse::class)->group(function () {
        Route::get('/', [IdentityVerificationController::class, 'show'])->name('show');
        Route::post('/', [IdentityVerificationController::class, 'store'])
            ->middleware([RequireCsrfToken::class, 'throttle:identity-submissions'])->name('store');
        Route::get('/{identityVerification}/document/{side}', [IdentityVerificationController::class, 'document'])
            ->whereNumber('identityVerification')->where('side', 'front|back')->name('document');
    });
    Route::prefix('verification/phone')->name('verification.phone.')->middleware(PrivateMessagingResponse::class)->group(function () {
        Route::get('/', [PhoneVerificationController::class, 'show'])->name('show');
        Route::post('/send', [PhoneVerificationController::class, 'send'])
            ->middleware([RequireCsrfToken::class, 'throttle:phone-verification-send'])->name('send');
        Route::post('/confirm', [PhoneVerificationController::class, 'confirm'])
            ->middleware([RequireCsrfToken::class, 'throttle:phone-verification-confirm'])->name('confirm');
    });
    Route::get('/verification', VerificationController::class)
        ->middleware(PrivateMessagingResponse::class)->name('verification.index');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/reviews', [\App\Http\Controllers\ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/reviews/search', \App\Http\Controllers\ReviewSearchController::class)
        ->middleware('throttle:30,1')->name('reviews.search');
    Route::get('/guests/{guest}/reviews', [\App\Http\Controllers\PublishedReviewController::class, 'guest'])
        ->whereNumber('guest')->name('published-reviews.guest');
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
    Route::get('/reviews/{review}/edit', [\App\Http\Controllers\ReviewController::class, 'edit'])
        ->whereNumber('review')->name('reviews.edit');
    Route::patch('/reviews/{review}', [\App\Http\Controllers\ReviewController::class, 'update'])
        ->whereNumber('review')->middleware([RequireCsrfToken::class, 'throttle:20,1'])->name('reviews.update');
    Route::delete('/reviews/{review}', [\App\Http\Controllers\ReviewController::class, 'destroy'])
        ->whereNumber('review')->middleware([RequireCsrfToken::class, 'throttle:20,1'])->name('reviews.destroy');

    // F4: guest booking request and Instant Book
    Route::get('/bookings/{booking}/cancellation', [BookingCancellationController::class, 'show'])
        ->whereNumber('booking')->middleware(PrivateMessagingResponse::class)->name('bookings.cancellation.show');
    Route::post('/bookings/{booking}/cancellation', [BookingCancellationController::class, 'store'])
        ->whereNumber('booking')->middleware([RequireCsrfToken::class, 'throttle:20,1'])->name('bookings.cancellation.store');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])
        ->whereNumber('booking')->middleware(PrivateMessagingResponse::class)->name('bookings.show');
    Route::get('/properties', [GuestPropertyController::class, 'index'])->name('properties.index');
    Route::get('/properties/{property}/reviews', [\App\Http\Controllers\PublishedReviewController::class, 'property'])
        ->whereNumber('property')->name('published-reviews.property');
    Route::get('/hosts/{host}/reviews', [\App\Http\Controllers\PublishedReviewController::class, 'host'])
        ->whereNumber('host')->name('published-reviews.host');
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
    Route::post('/bookings', [LegacyBookingController::class, 'store'])->middleware([RequireCsrfToken::class, 'throttle:20,1'])->name('bookings.legacy-store');
    Route::delete('/bookings/{booking}', [LegacyBookingController::class, 'destroy'])->whereNumber('booking')->name('bookings.destroy');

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
    Route::patch('/properties/{property}/calendar/minimum-stay', [PropertyCalendarController::class, 'updateMinimumStay'])
        ->whereNumber('property')
        ->middleware(RequireCsrfToken::class)
        ->name('properties.calendar.minimum-stay');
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
            ->whereNumber('conversation')->missing([ConversationController::class, 'unavailable'])
            ->name('messages.show');
        Route::delete('/messages/conversations/{conversation}', [ConversationController::class, 'destroy'])
            ->whereNumber('conversation')->missing([ConversationController::class, 'unavailable'])
            ->middleware(RequireCsrfToken::class)
            ->name('messages.destroy');
        Route::get('/messages/conversations/{conversation}/items', [MessageController::class, 'index'])
            ->whereNumber('conversation')->missing([ConversationController::class, 'unavailable'])
            ->name('messages.items');
        Route::post('/messages/conversations/{conversation}/items', [MessageController::class, 'store'])
            ->whereNumber('conversation')->missing([ConversationController::class, 'unavailable'])
            ->middleware([RequireCsrfToken::class, 'throttle:messaging-send'])
            ->name('messages.store');
        Route::patch('/messages/conversations/{conversation}/items/{message}', [MessageController::class, 'update'])
            ->whereNumber(['conversation', 'message'])->scopeBindings()->missing([ConversationController::class, 'unavailable'])
            ->middleware([RequireCsrfToken::class, 'throttle:messaging-send'])->name('messages.update');
        Route::delete('/messages/conversations/{conversation}/items/{message}', [MessageController::class, 'destroy'])
            ->whereNumber(['conversation', 'message'])->scopeBindings()->missing([ConversationController::class, 'unavailable'])
            ->middleware([RequireCsrfToken::class, 'throttle:messaging-send'])->name('messages.delete');
        Route::post('/messages/conversations/{conversation}/read', ReadReceiptController::class)
            ->whereNumber('conversation')->missing([ConversationController::class, 'unavailable'])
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

    // F14: dispute resolution and mediation portal
    Route::prefix('disputes')
        ->name('disputes.')
        ->controller(DisputeController::class)
        ->group(function () {
            Route::get('/', 'index')->middleware(PrivateMessagingResponse::class)->name('index');
            Route::get('/{dispute}', 'show')->whereNumber('dispute')->middleware(PrivateMessagingResponse::class)->name('show');
            Route::get('/{dispute}/messages/{message}/evidence', 'downloadEvidence')
                ->whereNumber(['dispute', 'message'])->middleware(PrivateMessagingResponse::class)->name('evidence');
            Route::middleware(RequireCsrfToken::class)->group(function () {
                Route::post('/', 'store')->middleware('throttle:15,1')->name('store');
                Route::post('/{dispute}/messages', 'storeMessage')->whereNumber('dispute')->middleware('throttle:30,1')->name('messages.store');
                Route::post('/{dispute}/escalate', 'escalate')->whereNumber('dispute')->name('escalate');
                Route::post('/{dispute}/assign', 'assign')->whereNumber('dispute')->name('assign');
                Route::post('/{dispute}/resolve', 'resolve')->whereNumber('dispute')->name('resolve');
                Route::post('/{dispute}/reopen', 'reopen')->whereNumber('dispute')->name('reopen');
            });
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
