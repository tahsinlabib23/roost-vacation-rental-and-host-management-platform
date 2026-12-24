<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Cleaner;
use App\Models\CleaningTask;
use App\Models\Conversation;
use App\Models\Property;
use App\Models\Promotion;
use App\Policies\BookingPolicy;
use App\Policies\CleanerPolicy;
use App\Policies\CleaningTaskPolicy;
use App\Policies\ConversationPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\PropertyPolicy;
use App\Policies\PromotionPolicy;
use App\View\Composers\AppLayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::policy(Property::class, PropertyPolicy::class);
        Gate::policy(Promotion::class, PromotionPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(Cleaner::class, CleanerPolicy::class);
        Gate::policy(CleaningTask::class, CleaningTaskPolicy::class);
        Gate::policy(DatabaseNotification::class, NotificationPolicy::class);
        Gate::policy(\App\Models\Review::class, \App\Policies\ReviewPolicy::class);
        Gate::policy(\App\Models\IdentityVerification::class, \App\Policies\IdentityVerificationPolicy::class);
        Gate::define('manage-amenity-catalog', fn ($user): bool => $user->role === 'admin');

        RateLimiter::for('messaging-search', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->getAuthIdentifier() ?? $request->ip());
        });

        RateLimiter::for('messaging-send', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->getAuthIdentifier() ?? $request->ip());
        });

        View::composer('layouts.app', AppLayoutComposer::class);
        RateLimiter::for('phone-verification-send', fn (Request $request) => Limit::perMinute(6)->by($request->user()->id));
        RateLimiter::for('phone-verification-confirm', fn (Request $request) => Limit::perMinute(10)->by($request->user()->id));
        RateLimiter::for('identity-submissions', fn (Request $request) => Limit::perHour(10)->by($request->user()->id));
        RateLimiter::for('identity-reviews', fn (Request $request) => Limit::perMinute(30)->by($request->user()->id));
    }
}
