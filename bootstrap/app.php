<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\CheckInstalled::class,
            \App\Http\Middleware\SetLocale::class,
        ]);
        $middleware->validateCsrfTokens(except: ['iclock/*']);
        $middleware->alias([
            'tenant' => \App\Http\Middleware\ResolveTenant::class,
            'tenant.auth' => \App\Http\Middleware\TenantAuth::class,
            'perm' => \App\Http\Middleware\CheckPermission::class,
            'role' => \App\Http\Middleware\RequireRole::class,
            'superadmin' => \App\Http\Middleware\SuperAdmin::class,
        ]);
        $middleware->redirectGuestsTo(function ($request) {
            $slug = $request->route('slug');
            return $slug ? url('/school/'.$slug.'/login') : url('/superadmin/login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
