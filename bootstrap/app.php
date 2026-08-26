<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // This is an API-only app: there is no 'login' route to redirect
        // guests to. Without this, Laravel's default guest-redirect callback
        // calls route('login'), which doesn't exist and throws a
        // RouteNotFoundException (crashing with a 500) any time an
        // unauthenticated request hits a protected route without an
        // explicit "Accept: application/json" header.
        $middleware->redirectGuestsTo(fn () => null);

        // routes/api.php uses 'role:...' and 'permission:...'. Laravel 11+ no
        // longer auto-registers middleware aliases, so without this the
        // route throws "Target class [role] does not exist."
        //
        // 'role' uses the app's own App\Http\Middleware\RoleMiddleware, which
        // checks the simple `users.role` column (e.g. role:Super Admin) — the
        // same check every controller already uses via $user->isSuperAdmin().
        // 'permission' uses spatie/laravel-permission for fine-grained
        // capability checks (e.g. permission:expenses.approve) seeded by
        // RoleSeeder/PermissionSeeder.
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always render API exceptions as JSON, even when the client didn't
        // send "Accept: application/json" (e.g. plain curl, some HTTP
        // clients, mobile apps).
        $exceptions->shouldRenderJsonWhen(function ($request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
