<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'set_locale' => \App\Http\Middleware\SetLocale::class,
            'permission.feedback' => \App\Http\Middleware\CheckPermissionWithFeedback::class,
            'api.token' => \App\Http\Middleware\ApiTokenAuth::class,
        ]);
        // dates are typed in Shamsi; everything behind the forms gets Gregorian
        $middleware->web(append: [\App\Http\Middleware\ConvertShamsiDates::class, \App\Http\Middleware\OncePerForm::class, \App\Http\Middleware\PreventDuplicateSubmits::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (HttpException $e, $request) {
            if ($e->getStatusCode() === 419 && ! $request->is('api/*')) {
                return redirect()->route('login');
            }
        });
    })
    ->create();


