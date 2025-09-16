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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'data' => null,
                    'errors' => $e->errors(),
                    'meta' => [
                        'timestamp' => now()->toISOString(),
                        'version' => '1.0',
                    ],
                ], 422);
            }
        });

        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resource not found',
                    'data' => null,
                    'errors' => null,
                    'meta' => [
                        'timestamp' => now()->toISOString(),
                        'version' => '1.0',
                    ],
                ], 404);
            }
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resource not found',
                    'data' => null,
                    'errors' => null,
                    'meta' => [
                        'timestamp' => now()->toISOString(),
                        'version' => '1.0',
                    ],
                ], 404);
            }
        });

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                    'data' => null,
                    'errors' => null,
                    'meta' => [
                        'timestamp' => now()->toISOString(),
                        'version' => '1.0',
                    ],
                ], 401);
            }
        });

        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Too many requests. Please try again later.',
                    'data' => null,
                    'errors' => null,
                    'meta' => [
                        'timestamp' => now()->toISOString(),
                        'version' => '1.0',
                        'retry_after' => $e->getHeaders()['Retry-After'] ?? null,
                    ],
                ], 429);
            }
        });

        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*') && ! ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) && ! ($e instanceof \Illuminate\Validation\ValidationException) && ! ($e instanceof \Illuminate\Auth\AuthenticationException) && ! ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) && ! ($e instanceof \Illuminate\Http\Exceptions\ThrottleRequestsException)) {
                return response()->json([
                    'success' => false,
                    'message' => app()->isLocal() ? $e->getMessage() : 'Internal server error',
                    'data' => null,
                    'errors' => null,
                    'meta' => [
                        'timestamp' => now()->toISOString(),
                        'version' => '1.0',
                    ],
                ], 500);
            }
        });
    })->create();
