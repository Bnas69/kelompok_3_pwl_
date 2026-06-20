<?php

use App\Http\Middleware\EnsureHrAuthenticated;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'hr.auth' => EnsureHrAuthenticated::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->expectsJson() || str_starts_with($request->path(), 'api/')) {
                if ($exception instanceof ValidationException) {
                    return response()->json([
                        'message' => 'Input belum sesuai.',
                        'errors' => $exception->errors(),
                    ], 422);
                }

                $status = method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;
                $message = config('app.debug')
                    ? str($exception->getMessage())->limit(500, '')->toString()
                    : 'Terjadi kesalahan server. Silakan hubungi admin.';

                return response()->json([
                    'message' => 'Request API gagal.',
                    'error' => $message,
                ], $status >= 400 ? $status : 500);
            }

            return null;
        });
    })
    ->create();
