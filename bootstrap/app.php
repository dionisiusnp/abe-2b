<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureFirstLoginComplete;
use App\Http\Middleware\EnsureNotInMaintenance;
use App\Http\Middleware\RequireConfirmation;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'confirmed' => RequireConfirmation::class,
        ]);

        $middleware->web(append: [
            SetLocale::class,
            EnsureNotInMaintenance::class,
            EnsureAccountIsActive::class,
            EnsureFirstLoginComplete::class,
        ], prepend: [
            // Header keamanan dipasang paling luar supaya respons redirect,
            // 403, dan halaman galat ikut terlindungi.
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
