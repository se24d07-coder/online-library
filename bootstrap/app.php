<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
        // Нэвтрээгүй хүнийг хаана нь чиглүүлэх: ажилтны хэсэг бол ажилтны нэвтрэлт рүү
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('staff*', 'manager*')
            ? route('staff.login')
            : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isStaff()
            ? route('staff.desk')
            : route('member.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
