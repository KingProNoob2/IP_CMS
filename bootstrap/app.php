<?php

use App\Http\Middleware\EnsureValidJson;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\UnescapedUnicodeJson;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->trustHosts(at: function (): array {
            $patterns = [];

            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if (is_string($appHost) && $appHost !== '') {
                $patterns[] = '^'.preg_quote($appHost, '/').'$';
            }

            foreach ((array) config('app.trusted_hosts', []) as $host) {
                if (is_string($host) && $host !== '') {
                    $patterns[] = '^'.preg_quote($host, '/').'$';
                }
            }

            if (! app()->isProduction()) {
                $patterns[] = '^localhost$';
                $patterns[] = '^127\.0\.0\.1$';
                $patterns[] = '^::1$';
            }

            return array_values(array_unique($patterns));
        }, subdomains: false);

        $middleware->api(prepend: [
            EnsureValidJson::class,
        ]);

        $middleware->api(append: [
            UnescapedUnicodeJson::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // 422 Validation Error
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $details = [];
            foreach ($e->errors() as $field => $messages) {
                $details[$field] = $messages[0];
            }

            return response()->json([
                'error' => 'validation_failed',
                'details' => $details,
            ], 422, [], JSON_UNESCAPED_UNICODE);
        });

        // 401 Unauthenticated (Missing or invalid Sanctum Bearer token)
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => 'unauthorized',
                'message' => 'Missing or invalid Bearer token. Please pass "Authorization: Bearer <token>".',
            ], 401, [], JSON_UNESCAPED_UNICODE);
        });

        // 404 Not Found (Unknown route or missing Eloquent model)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => 'not_found',
                'message' => 'Resource or route not found.',
            ], 404, [], JSON_UNESCAPED_UNICODE);
        });

        // 405 Method Not Allowed
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => 'method_not_allowed',
                'message' => "Method {$request->method()} is not allowed for {$request->path()}.",
            ], 405, [], JSON_UNESCAPED_UNICODE);
        });

        // 429 Rate Limit Exceeded
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => 'too_many_requests',
                'message' => 'Too many requests. Please try again later.',
            ], 429, [], JSON_UNESCAPED_UNICODE);
        });

        // 500 Generic Internal Server Error (hides stack traces in production)
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $payload = [
                'error' => 'internal_error',
                'message' => 'An unexpected server error occurred.',
            ];

            if (config('app.debug')) {
                $payload['debug'] = [
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ];
            }

            return response()->json($payload, 500, [], JSON_UNESCAPED_UNICODE);
        });
    })->create();
