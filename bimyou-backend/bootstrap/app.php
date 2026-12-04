<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetLocale;
use App\Services\OtpDeliveryException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

// PHP 8.5 reports a deprecation for PDO::MYSQL_ATTR_SSL_CA inside Laravel 11's own
// vendor/laravel/framework/config/database.php. It fires while the configuration
// loads, before Laravel's error handler exists, so PHP prints it on every page
// when display_errors is on. The project's config/database.php already uses the
// new constant; this only silences the framework's copy. Remove it once
// laravel/framework ships the fix (composer update laravel/framework).
if (PHP_VERSION_ID >= 80500) {
    error_reporting(E_ALL & ~E_DEPRECATED);
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['middleware' => ['auth:sanctum'], 'prefix' => 'api/v1'],
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Do not call $middleware->statefulApi(). The Flutter API is stateless
        // Sanctum token auth; web/admin keep the default session stack.
        // Behind a TLS-terminating proxy/load balancer set TRUSTED_PROXIES to its
        // address(es), comma separated, or '*' when the proxy is not reachable
        // from the internet. Without it the app sees the proxy IP (breaking per-IP
        // rate limits) and generates http:// URLs.
        $trusted = env('TRUSTED_PROXIES');

        if (is_string($trusted) && $trusted !== '') {
            $middleware->trustProxies(at: $trusted === '*' ? '*' : array_map('trim', explode(',', $trusted)));
        }

        // Language selection for both surfaces (API: Accept-Language, web: ?lang /
        // cookie, default Arabic). Runs before the controllers, form requests and
        // exception handlers that build translated messages. The
        // locale cookie holds no secret, so it is readable without decryption
        // whether Laravel or the browser wrote it.
        // Global (prepended), not a group append: route middleware such as
        // auth:sanctum is sorted ahead of group middleware, so a group-level
        // SetLocale would run after a 401 had already been rendered.
        $middleware->prepend(SetLocale::class);
        $middleware->encryptCookies(except: [SetLocale::COOKIE, SetLocale::ADMIN_COOKIE]);

        // Guests who open the back office land on its own sign-in page, never on
        // the client / professional one.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('admin', 'admin/*')
                ? route('admin.login')
                : route('login'),
        );

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The mobile apps always want JSON from /api, even if a client forgets
        // the Accept header (otherwise guests get redirected to the HTML login).
        $exceptions->render(function (OtpDeliveryException $e, Request $request) {
            report($e);
            $message = __('api.otp_delivery_failed');

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $message], 503);
            }

            return back()->withInput()->withErrors(['code' => $message]);
        });

        // The framework's English defaults for 401 / 403 on the JSON API; the
        // apps display these messages, so they follow the request language.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => __('api.unauthenticated')], 401);
            }

            return null;
        });

        // Policy / gate denials reach the renderers as AccessDeniedHttpException.
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if (($request->is('api/*') || $request->expectsJson()) && $e->getMessage() === 'This action is unauthorized.') {
                return response()->json(['message' => __('api.unauthorized')], 403);
            }

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
