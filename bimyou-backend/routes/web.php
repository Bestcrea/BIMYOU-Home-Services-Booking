<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\ChatMessageController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\PeopleController;
use App\Http\Controllers\Web\Account\AgentController as AgentDashController;
use App\Http\Controllers\Web\Account\ChatController as ChatDashController;
use App\Http\Controllers\Web\Account\ClientController as ClientDashController;
use App\Http\Controllers\Web\Account\CommonController as CommonDashController;
use App\Http\Controllers\Web\Account\ProController as ProDashController;
use App\Http\Controllers\Web\Account\SpaceController;
use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\AdminFileController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ContactController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\PropertyController;
use App\Http\Controllers\Web\Provider\PropertyController as ProviderPropertyController;
use App\Http\Controllers\Web\ServiceController;
use App\Livewire\Admin\Announcements;
use App\Livewire\Admin\BookingDetail;
use App\Livewire\Admin\Bookings;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\ContactMessages;
use App\Livewire\Admin\Coupons;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Login;
use App\Livewire\Admin\Offers;
use App\Livewire\Admin\Payouts;
use App\Livewire\Admin\Plans;
use App\Livewire\Admin\Properties;
use App\Livewire\Admin\Reports;
use App\Livewire\Admin\Reviews;
use App\Livewire\Admin\Roles;
use App\Livewire\Admin\Sliders;
use App\Livewire\Admin\Users;
use App\Livewire\Admin\VerificationQueue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Route;

require __DIR__.'/web_content.php';

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{slug}', [ServiceController::class, 'show'])->name('services.show');
Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
Route::get('/properties/{property:slug}', [PropertyController::class, 'show'])->name('properties.show');
Route::post('/properties/{property:slug}/inquiries', [PropertyController::class, 'inquire'])
    ->middleware('throttle:property-inquiries')
    ->name('properties.inquiries.store');
Route::get('/become-a-pro', [PageController::class, 'becomeAPro'])->name('become-a-pro');
Route::get('/how-it-works', [PageController::class, 'howItWorks'])->name('how-it-works');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact-form')->name('contact.store');
Route::get('/privacy', [PageController::class, 'legal'])->defaults('page', 'privacy')->name('privacy');
Route::get('/terms', [PageController::class, 'legal'])->defaults('page', 'terms')->name('terms');
Route::get('/delete-account', [PageController::class, 'legal'])->defaults('page', 'delete-account')->name('delete-account');

// Language switch: stores the choice in the `bimyon_locale` cookie (read by the SetLocale middleware).
Route::get('/lang/{locale}', function (\Illuminate\Http\Request $request, string $locale) {
    Cookie::queue(Cookie::make('bimyon_locale', $locale, 60 * 24 * 365, '/'));

    // Back to the page the visitor was on, without a ?lang= parameter (it
    // would win over the cookie and keep the old language), and never to
    // another site.
    $target = url()->previous(route('home'));
    $parts = parse_url($target);

    if (! is_array($parts) || ($parts['host'] ?? $request->getHost()) !== $request->getHost()) {
        return redirect()->route('home');
    }

    $query = [];
    parse_str($parts['query'] ?? '', $query);
    unset($query['lang']);

    $path = ($parts['path'] ?? '/') !== '' ? ($parts['path'] ?? '/') : '/';

    return redirect($path.($query === [] ? '' : '?'.http_build_query($query)));
})->whereIn('locale', ['ar', 'fr', 'en'])->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');
    Route::get('/register', [AuthController::class, 'showRegisterChoice'])->name('register');
    Route::get('/register/client', [AuthController::class, 'showRegisterClient'])->name('register.client');
    Route::post('/register/client', [AuthController::class, 'registerClient'])->middleware('throttle:auth');
    Route::get('/register/tradesperson', [AuthController::class, 'showRegisterTradesperson'])->name('register.tradesperson');
    Route::post('/register/tradesperson', [AuthController::class, 'registerTradesperson'])->middleware('throttle:auth');
    Route::get('/register/agent', [AuthController::class, 'showRegisterAgent'])->name('register.agent');
    Route::post('/register/agent', [AuthController::class, 'registerAgent'])->middleware('throttle:auth');
    Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('verify-otp.show');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:auth')->name('verify-otp');
    Route::post('/verify-otp/resend', [AuthController::class, 'resendOtp'])->middleware('throttle:auth')->name('verify-otp.resend');
    Route::get('/forgot-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendCode'])->middleware('throttle:auth')->name('password.email');
    Route::get('/reset-password', [PasswordResetController::class, 'showReset'])->name('password.reset.show');
    Route::post('/reset-password/verify', [PasswordResetController::class, 'verifyCode'])->middleware('throttle:auth')->name('password.verify');
    Route::get('/reset-password/new', [PasswordResetController::class, 'showNewPassword'])->name('password.new.show');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:auth')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:auth')->name('account.password');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // One account, several spaces (client / professional / agent).
    Route::get('/account/spaces', [SpaceController::class, 'show'])->name('account.spaces');
    Route::post('/account/spaces/switch', [SpaceController::class, 'switch'])->name('account.spaces.switch');
    Route::post('/account/spaces/{role}', [SpaceController::class, 'enable'])->name('account.spaces.enable');

    // Client and professional dashboards (role checks live in the controllers).
    Route::prefix('dashboard')->name('dash.')->group(function () {
        // Client
        Route::get('services', [ClientDashController::class, 'services'])->name('services');
        Route::get('bookings', [ClientDashController::class, 'bookings'])->name('bookings');
        Route::post('bookings/{booking}/cancel', [ClientDashController::class, 'cancelBooking'])->whereNumber('booking')->name('bookings.cancel');
        Route::get('favorites', [ClientDashController::class, 'favorites'])->name('favorites');
        Route::post('favorites/{user}', [ClientDashController::class, 'toggleFavorite'])->whereNumber('user')->name('favorites.toggle');
        Route::post('reviews/{booking}', [ClientDashController::class, 'storeReview'])->whereNumber('booking')->name('reviews.store');

        // Professional
        Route::get('requests', [ProDashController::class, 'requests'])->name('requests');
        Route::get('jobs', [ProDashController::class, 'jobs'])->name('jobs');
        Route::post('jobs/{booking}/status', [ProDashController::class, 'jobStatus'])->whereNumber('booking')->name('jobs.status');
        Route::get('profile', [ProDashController::class, 'profile'])->name('profile');
        Route::put('profile', [ProDashController::class, 'updateProfile'])->name('profile.update');
        Route::post('profile/avatar', [ProDashController::class, 'updateAvatar'])->name('profile.avatar');
        Route::delete('profile/avatar', [ProDashController::class, 'removeAvatar'])->name('profile.avatar.remove');
        Route::get('my-services', [ProDashController::class, 'myServices'])->name('my-services');
        Route::post('my-services', [ProDashController::class, 'storeService'])->name('my-services.store');
        Route::put('my-services/{service}', [ProDashController::class, 'updateService'])->whereNumber('service')->name('my-services.update');
        Route::post('my-services/{service}/toggle', [ProDashController::class, 'toggleService'])->whereNumber('service')->name('my-services.toggle');
        Route::delete('my-services/{service}', [ProDashController::class, 'destroyService'])->whereNumber('service')->name('my-services.destroy');
        Route::get('portfolio', [ProDashController::class, 'portfolio'])->name('portfolio');
        Route::post('portfolio', [ProDashController::class, 'storePortfolio'])->name('portfolio.store');
        Route::put('portfolio/{image}', [ProDashController::class, 'updatePortfolio'])->whereNumber('image')->name('portfolio.update');
        Route::delete('portfolio/{image}', [ProDashController::class, 'destroyPortfolio'])->whereNumber('image')->name('portfolio.destroy');

        // Shared
        // Real-estate agent space
        Route::get('agent/profile', [AgentDashController::class, 'profile'])->name('agent.profile');
        Route::put('agent/profile', [AgentDashController::class, 'updateProfile'])->name('agent.profile.update');
        Route::get('agent/reviews', [AgentDashController::class, 'reviews'])->name('agent.reviews');

        // Messages (Messenger style). The JSON endpoints are the same controllers as the mobile API.
        Route::get('messages', [ChatDashController::class, 'index'])->name('chat');
        Route::get('messages/start/{user}', [ChatDashController::class, 'start'])->whereNumber('user')->name('chat.start');
        Route::prefix('chat')->group(function () {
            Route::get('conversations', [ConversationController::class, 'index']);
            Route::post('conversations', [ConversationController::class, 'store'])->middleware('throttle:chat');
            Route::get('conversations/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation');
            Route::get('people', [PeopleController::class, 'search']);
            Route::get('conversations/{conversation}/messages', [ChatMessageController::class, 'index'])->whereNumber('conversation');
            Route::post('conversations/{conversation}/messages', [ChatMessageController::class, 'store'])->whereNumber('conversation')->middleware('throttle:chat');
            Route::post('conversations/{conversation}/read', [ChatMessageController::class, 'read'])->whereNumber('conversation');
            Route::get('conversations/{conversation}/messages/{message}/attachment', [ChatMessageController::class, 'attachment'])
                ->whereNumber(['conversation', 'message'])->name('chat.attachment');
        });

        Route::get('reviews', [CommonDashController::class, 'reviews'])->name('reviews');
        Route::get('notifications', [CommonDashController::class, 'notifications'])->name('notifications');
        Route::post('notifications/read-all', [CommonDashController::class, 'readAllNotifications'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [CommonDashController::class, 'readNotification'])->whereNumber('notification')->name('notifications.read');
        Route::delete('notifications/{notification}', [CommonDashController::class, 'deleteNotification'])->whereNumber('notification')->name('notifications.destroy');
        Route::get('support', [CommonDashController::class, 'support'])->name('support');
        Route::post('support', [CommonDashController::class, 'sendSupport'])->middleware('throttle:contact-form')->name('support.send');
        Route::get('help', [CommonDashController::class, 'help'])->name('help');
        Route::get('settings', [CommonDashController::class, 'settings'])->name('settings');
        Route::put('settings', [CommonDashController::class, 'updateSettings'])->name('settings.update');
        Route::put('settings/password', [CommonDashController::class, 'updatePassword'])->middleware('throttle:auth')->name('settings.password');
        Route::delete('settings', [CommonDashController::class, 'destroy'])->middleware('throttle:auth')->name('settings.destroy');
    });

    // Real estate: the professional's own listings and the inquiries they receive.
    Route::prefix('dashboard/properties')->name('provider.properties.')->group(function () {
        Route::get('/', [ProviderPropertyController::class, 'index'])->name('index');
        Route::get('create', [ProviderPropertyController::class, 'create'])->name('create');
        Route::post('/', [ProviderPropertyController::class, 'store'])->name('store');
        Route::get('inquiries', [ProviderPropertyController::class, 'inquiries'])->name('inquiries');
        Route::post('inquiries/{inquiry}/respond', [ProviderPropertyController::class, 'respondToInquiry'])->whereNumber('inquiry')->name('inquiries.respond');
        Route::post('inquiries/{inquiry}/read', [ProviderPropertyController::class, 'markInquiryRead'])->whereNumber('inquiry')->name('inquiries.read');
        Route::get('{property}/edit', [ProviderPropertyController::class, 'edit'])->whereNumber('property')->name('edit');
        Route::put('{property}', [ProviderPropertyController::class, 'update'])->whereNumber('property')->name('update');
        Route::delete('{property}', [ProviderPropertyController::class, 'destroy'])->whereNumber('property')->name('destroy');
        Route::post('{property}/archive', [ProviderPropertyController::class, 'archive'])->whereNumber('property')->name('archive');
        Route::post('{property}/reopen', [ProviderPropertyController::class, 'reopen'])->whereNumber('property')->name('reopen');
    });
});

Route::prefix('admin')->name('admin.')->group(function () {
    // Back-office language menu: remembers the choice in its own cookie so the
    // public site's language is left alone.
    Route::get('language/{locale}', function (string $locale) {
        $previous = (string) url()->previous();
        $sameHost = parse_url($previous, PHP_URL_HOST) === request()->getHost();
        $target = $sameHost && str_contains((string) parse_url($previous, PHP_URL_PATH), '/admin')
            ? $previous
            : route('admin.dashboard');

        return redirect($target)->withCookie(cookie(
            \App\Http\Middleware\SetLocale::ADMIN_COOKIE,
            $locale,
            60 * 24 * 365,
            '/',
            null,
            request()->isSecure(),
            false,
            false,
            'lax',
        ));
    })->whereIn('locale', ['ar', 'fr', 'en'])->name('language');

    Route::middleware('guest')->group(function () {
        Route::get('login', Login::class)->name('login');
    });

    Route::post('logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('admin.login');
    })->middleware('auth')->name('logout');

    Route::middleware(['auth', 'role:admin|support|finance'])->group(function () {
        Route::get('/', Dashboard::class)->name('dashboard');
        Route::get('verification', VerificationQueue::class)->name('verification');
        Route::get('account', \App\Livewire\Admin\Account::class)->name('account');
        Route::get('users', Users::class)->name('users');
        Route::get('categories', Categories::class)->name('categories');
        Route::get('bookings', Bookings::class)->name('bookings');
        Route::get('bookings/{booking}', BookingDetail::class)->name('bookings.show');
        Route::get('reviews', Reviews::class)->name('reviews');
        Route::get('sliders', Sliders::class)->name('sliders');
        Route::get('offers', Offers::class)->name('offers');
        Route::get('coupons', Coupons::class)->name('coupons');
        Route::get('plans', Plans::class)->name('plans');
        Route::get('reports', Reports::class)->name('reports');
        Route::get('files/documents/{document}', [AdminFileController::class, 'document'])->name('documents.file');
        Route::get('files/messages/{message}', [AdminFileController::class, 'messageAttachment'])->name('messages.attachment');

        Route::middleware('role:admin|support')->group(function () {
            Route::get('properties', Properties::class)->name('properties');
            Route::get('messages', ContactMessages::class)->name('messages');
            Route::get('announcements', Announcements::class)->name('announcements');
        });

        Route::middleware('role:admin|finance')->group(function () {
            Route::get('payouts', Payouts::class)->name('payouts');
        });

        Route::middleware('role:admin')->group(function () {
            Route::get('roles', Roles::class)->name('roles');
        });
    });
});
