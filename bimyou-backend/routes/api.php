<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AgentController;
use App\Http\Controllers\Api\V1\AgentProfileController;
use App\Http\Controllers\Api\V1\FavoritesController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AvatarController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\ServiceListingController;
use App\Http\Controllers\Api\V1\TradespersonPortfolioController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\BookingDisputeController;
use App\Http\Controllers\Api\V1\BookingMessageController;
use App\Http\Controllers\Api\V1\BookingPaymentController;
use App\Http\Controllers\Api\V1\BookingReviewController;
use App\Http\Controllers\Api\V1\ClientProfileController;
use App\Http\Controllers\Api\V1\ClientPropertyInquiryController;
use App\Http\Controllers\Api\V1\CouponController;
use App\Http\Controllers\Api\V1\DocumentFileController;
use App\Http\Controllers\Api\V1\MarketingController;
use App\Http\Controllers\Api\V1\MessageAttachmentController;
use App\Http\Controllers\Api\V1\AgentReviewController;
use App\Http\Controllers\Api\V1\ChatMessageController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PeopleController;
use App\Http\Controllers\Api\V1\PushController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\ServiceCategoryController;
use App\Http\Controllers\Api\V1\StripeWebhookController;
use App\Http\Controllers\Api\V1\TradespersonController;
use App\Http\Controllers\Api\V1\PricingController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\StatsController;
use App\Http\Controllers\Api\V1\TradespersonDocumentController;
use App\Http\Controllers\Api\V1\TradespersonEarningsController;
use App\Http\Controllers\Api\V1\TradespersonProfileController;
use App\Http\Controllers\Api\V1\TradespersonPropertyController;
use App\Http\Controllers\Api\V1\TradespersonPropertyInquiryController;
use App\Http\Controllers\Api\V1\TradespersonReviewController;
use App\Http\Controllers\Api\V1\TradespersonServiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->middleware('throttle:auth')->group(function (): void {
        Route::post('register/client', [AuthController::class, 'registerClient']);
        Route::post('register/tradesperson', [AuthController::class, 'registerTradesperson']);
        Route::post('register/agent', [AuthController::class, 'registerAgent']);
        Route::post('otp/verify', [AuthController::class, 'verifyOtp']);
        Route::post('otp/resend', [AuthController::class, 'resendOtp']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('password/forgot', [AuthController::class, 'forgotPassword']);
        Route::post('password/verify', [AuthController::class, 'verifyResetCode']);
        Route::post('password/reset', [AuthController::class, 'resetPassword']);

        Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
        Route::get('me', [AuthController::class, 'me'])->middleware(['auth:sanctum', 'active']);
    });

    Route::post('webhooks/stripe', [StripeWebhookController::class, 'handle'])->middleware('throttle:120,1');

    Route::get('services/categories', [ServiceCategoryController::class, 'index']);
    Route::get('services/tradespeople', [TradespersonController::class, 'index']);
    Route::get('services/listings', [ServiceListingController::class, 'index']);
    Route::get('services/listings/{service}', [ServiceListingController::class, 'show'])->whereNumber('service');
    Route::get('tradespeople/{user}', [TradespersonController::class, 'show']);
    Route::get('tradespeople/{user}/reviews', [TradespersonReviewController::class, 'index']);

    // Real estate: public catalogue (published listings only).
    Route::get('properties/options', [PropertyController::class, 'options']);
    Route::get('properties', [PropertyController::class, 'index']);
    Route::get('properties/{property}', [PropertyController::class, 'show'])->whereNumber('property');
    Route::post('properties/{property}/inquiries', [PropertyController::class, 'inquire'])
        ->whereNumber('property')
        ->middleware('throttle:property-inquiries');

    Route::get('agents', [AgentController::class, 'index']);
    Route::get('agents/{user}', [AgentController::class, 'show'])->whereNumber('user');
    Route::get('agents/{user}/reviews', [AgentReviewController::class, 'index'])->whereNumber('user');
    Route::get('pricing', [PricingController::class, 'show']);
    Route::get('marketing/sliders', [MarketingController::class, 'sliders']);
    Route::get('marketing/offers', [MarketingController::class, 'offers']);
    Route::post('coupons/validate', [CouponController::class, 'validate']);

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::put('account/password', [AccountController::class, 'updatePassword']);
        Route::delete('account', [AccountController::class, 'destroy']);
        Route::post('account/avatar', [AvatarController::class, 'store']);
        Route::delete('account/avatar', [AvatarController::class, 'destroy']);

        Route::get('client/dashboard', [DashboardController::class, 'client']);
        Route::get('tradesperson/dashboard', [DashboardController::class, 'tradesperson']);
        Route::get('tradesperson/stats', [StatsController::class, 'tradesperson']);
        Route::get('agent/stats', [StatsController::class, 'agent']);

        Route::get('favorites', [FavoritesController::class, 'index']);
        Route::get('favorites/ids', [FavoritesController::class, 'ids']);
        Route::post('favorites/toggle', [FavoritesController::class, 'toggle']);
        Route::get('client/property-inquiries', [ClientPropertyInquiryController::class, 'index']);
        Route::get('client/favorites', [FavoriteController::class, 'index']);
        Route::post('client/favorites/{user}', [FavoriteController::class, 'toggle'])->whereNumber('user');

        Route::get('tradesperson/portfolio', [TradespersonPortfolioController::class, 'index']);
        Route::post('tradesperson/portfolio', [TradespersonPortfolioController::class, 'store']);
        Route::match(['put', 'post'], 'tradesperson/portfolio/{image}', [TradespersonPortfolioController::class, 'update'])->whereNumber('image');
        Route::delete('tradesperson/portfolio/{image}', [TradespersonPortfolioController::class, 'destroy'])->whereNumber('image');

        Route::post('bookings', [BookingController::class, 'store']);
        Route::get('client/bookings', [BookingController::class, 'clientIndex']);
        Route::get('tradesperson/jobs', [BookingController::class, 'tradespersonIndex']);
        Route::get('tradesperson/earnings', [TradespersonEarningsController::class, 'index']);
        Route::get('bookings/{booking}', [BookingController::class, 'show']);
        Route::put('bookings/{booking}/status', [BookingController::class, 'updateStatus']);
        Route::post('bookings/{booking}/pay', [BookingPaymentController::class, 'store'])->middleware('throttle:payments');
        Route::post('bookings/{booking}/review', [BookingReviewController::class, 'store']);
        Route::post('bookings/{booking}/dispute', [BookingDisputeController::class, 'store']);
        Route::get('bookings/{booking}/messages', [BookingMessageController::class, 'index']);
        Route::post('bookings/{booking}/messages', [BookingMessageController::class, 'store']);
        Route::get('bookings/{booking}/messages/{message}/attachment', [MessageAttachmentController::class, 'show'])
            ->name('api.messages.attachment');
        Route::post('payments/{payment}/refund', [PaymentController::class, 'refund']);

        Route::post('agents/{user}/reviews', [AgentReviewController::class, 'store'])->whereNumber('user');

        Route::get('chat/conversations', [ConversationController::class, 'index']);
        Route::post('chat/conversations', [ConversationController::class, 'store'])->middleware('throttle:chat');
        Route::get('chat/conversations/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation');
        Route::get('chat/unread-count', [ConversationController::class, 'unreadCount']);
        Route::get('chat/people', [PeopleController::class, 'search']);
        Route::get('chat/conversations/{conversation}/messages', [ChatMessageController::class, 'index'])->whereNumber('conversation');
        Route::post('chat/conversations/{conversation}/messages', [ChatMessageController::class, 'store'])->whereNumber('conversation')->middleware('throttle:chat');
        Route::post('chat/conversations/{conversation}/read', [ChatMessageController::class, 'read'])->whereNumber('conversation');
        Route::get('chat/conversations/{conversation}/messages/{message}/attachment', [ChatMessageController::class, 'attachment'])
            ->whereNumber(['conversation', 'message'])->name('api.chat.attachment');

        Route::get('notifications/preferences', [PushController::class, 'preferences']);
        Route::put('notifications/preferences', [PushController::class, 'updatePreferences']);
        Route::post('devices', [PushController::class, 'registerDevice']);
        Route::delete('devices', [PushController::class, 'unregisterDevice']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead']);

        Route::get('client/profile', [ClientProfileController::class, 'show']);
        Route::put('client/profile', [ClientProfileController::class, 'update']);

        Route::get('tradesperson/profile', [TradespersonProfileController::class, 'show']);
        Route::put('tradesperson/profile', [TradespersonProfileController::class, 'update']);
        Route::post('tradesperson/documents', [TradespersonDocumentController::class, 'store']);
        Route::get('documents/{document}/file', [DocumentFileController::class, 'show'])->name('api.documents.file');

        Route::get('agent/profile', [AgentProfileController::class, 'show']);
        Route::match(['put', 'post'], 'agent/profile', [AgentProfileController::class, 'update']);

        // Spaces of the account: list, switch, add (client / professional / agent).
        Route::get('account/roles', [RoleController::class, 'index']);
        Route::post('account/roles/switch', [RoleController::class, 'switch']);
        Route::post('account/roles/{role}', [RoleController::class, 'enable']);

        // Real estate: listings managed by the professional or by the agent
        // (same controllers, same data, two URL prefixes).
        foreach (['tradesperson', 'agent'] as $space) {
            Route::get("{$space}/properties", [TradespersonPropertyController::class, 'index']);
            Route::post("{$space}/properties", [TradespersonPropertyController::class, 'store']);
            Route::get("{$space}/properties/{property}", [TradespersonPropertyController::class, 'show'])->whereNumber('property');
            Route::match(['put', 'post'], "{$space}/properties/{property}", [TradespersonPropertyController::class, 'update'])->whereNumber('property');
            Route::delete("{$space}/properties/{property}", [TradespersonPropertyController::class, 'destroy'])->whereNumber('property');
            Route::post("{$space}/properties/{property}/archive", [TradespersonPropertyController::class, 'archive'])->whereNumber('property');
            Route::post("{$space}/properties/{property}/close", [TradespersonPropertyController::class, 'close'])->whereNumber('property');
            Route::post("{$space}/properties/{property}/reopen", [TradespersonPropertyController::class, 'reopen'])->whereNumber('property');
            Route::get("{$space}/property-inquiries", [TradespersonPropertyInquiryController::class, 'index']);
            Route::post("{$space}/property-inquiries/{inquiry}/respond", [TradespersonPropertyInquiryController::class, 'respond'])->whereNumber('inquiry');
            Route::post("{$space}/property-inquiries/{inquiry}/read", [TradespersonPropertyInquiryController::class, 'markRead'])->whereNumber('inquiry');
        }

        Route::get('tradesperson/services', [TradespersonServiceController::class, 'index']);
        Route::post('tradesperson/services', [TradespersonServiceController::class, 'store']);
        Route::match(['put', 'post'], 'tradesperson/services/{service}', [TradespersonServiceController::class, 'update']);
        Route::delete('tradesperson/services/{service}', [TradespersonServiceController::class, 'destroy']);
        Route::put('tradesperson/services/{service}/status', [TradespersonServiceController::class, 'toggleStatus']);
    });
});
