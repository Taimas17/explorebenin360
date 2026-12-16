<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Console\Commands\ValidateEnvCommand;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Rate limiting par défaut pour toutes les API
        $middleware->throttleApi();
        $middleware->redirectGuestsTo(fn ($request) => $request->is("api/*") ? null : "/login");
        $middleware->prependToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \App\Http\Middleware\SanctumCookieAuth::class,
        );
        
        // Aliases pour différents niveaux
        $middleware->alias([
            'throttle.strict' => \Illuminate\Routing\Middleware\ThrottleRequests::class.':10,1',
            'throttle.auth' => \Illuminate\Routing\Middleware\ThrottleRequests::class.':5,1',
            'throttle.upload' => \Illuminate\Routing\Middleware\ThrottleRequests::class.':20,1',
            'sanctum.cookie' => \App\Http\Middleware\SanctumCookieAuth::class,
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'account.active' => \App\Http\Middleware\CheckAccountStatus::class,
            'csrf' => \App\Http\Middleware\VerifyCsrfToken::class,
        ]);

        // Personnaliser les réponses 429
        $middleware->append(\App\Http\Middleware\CustomThrottleResponse::class);
        
        // Security headers for all responses
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn ($request, $exception) => $request->is('api/*') || $request->expectsJson()
        );
    })
    ->withCommands([
        ValidateEnvCommand::class,
    ])->create();
