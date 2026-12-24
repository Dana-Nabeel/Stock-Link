<?php

use App\Http\ApiResponse;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetRequestLanguage;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

// ADR-0003: every environment file (.env, .env.testing) lives outside the repository, in the folder named by
// STOCKLINK_ENV_PATH. Without that folder the application stops instead of guessing a path.
$environmentPath = $_SERVER['STOCKLINK_ENV_PATH'] ?? $_ENV['STOCKLINK_ENV_PATH'] ?? getenv('STOCKLINK_ENV_PATH');

if (! is_string($environmentPath) || $environmentPath === '' || ! is_dir($environmentPath)) {
    throw new RuntimeException(
        'STOCKLINK_ENV_PATH must name an existing folder that holds the .env file (ADR-0003, docs/standards/runbook.md).'
    );
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The SPA signs in with Sanctum's cookie session, so API requests from it carry a CSRF token (ADR-0001).
        $middleware->statefulApi();
        $middleware->prepend(SetRequestLanguage::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->alias(['account.active' => EnsureAccountIsActive::class, 'role' => EnsureRole::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Laravel turns a CSRF failure into an HTTP 419 exception before render callbacks run, so match on what it wraps.
        $exceptions->render(fn (HttpException $exception, Request $request) => $request->is('api/*')
            && $exception->getPrevious() instanceof TokenMismatchException
            ? ApiResponse::error('CsrfTokenMismatch', 419)
            : null);
        $exceptions->render(fn (AuthenticationException $exception, Request $request) => $request->is('api/*')
            ? ApiResponse::error('Unauthenticated', 401)
            : null);
    })->create()
    ->useEnvironmentPath($environmentPath);
