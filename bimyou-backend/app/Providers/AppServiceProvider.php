<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Contracts\PushServiceInterface;
use App\Models\Booking;
use App\Models\Document;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\TradespersonProfile;
use App\Models\TradespersonService;
use App\Payments\StripePaymentGateway;
use App\Policies\BookingPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PropertyInquiryPolicy;
use App\Policies\PropertyPolicy;
use App\Policies\TradespersonProfilePolicy;
use App\Policies\TradespersonServicePolicy;
use App\Services\LogPushService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, StripePaymentGateway::class);
        $this->app->bind(PushServiceInterface::class, fn () => config('bimyou.push.driver') === 'fcm'
            ? $this->app->make(\App\Services\FcmPushService::class)
            : $this->app->make(LogPushService::class));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Extra JSON translations (lang/json/{locale}.json), e.g. the "(and 1 more
        // error)" suffix of validation summaries, kept apart from lang/{locale}.json.
        $this->app->make('translator')->addJsonPath(lang_path('json'));

        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(Notification::class, NotificationPolicy::class);
        Gate::policy(TradespersonProfile::class, TradespersonProfilePolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(TradespersonService::class, TradespersonServicePolicy::class);
        Gate::policy(Property::class, PropertyPolicy::class);
        Gate::policy(PropertyInquiry::class, PropertyInquiryPolicy::class);

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Public contact / visit requests on property listings (per visitor).
        RateLimiter::for('property-inquiries', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });

        // Public contact form (per visitor).
        RateLimiter::for('contact-form', function (Request $request) {
            return Limit::perMinute(3)->by($request->user()?->id ?: $request->ip());
        });

        // Chat: generous for a conversation, tight enough against flooding.
        RateLimiter::for('chat', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('payments', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
