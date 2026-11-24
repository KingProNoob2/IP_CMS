<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects malformed or non-object JSON payloads on API write requests with HTTP 400.
 */
class EnsureValidJson
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true) && $request->isJson()) {
            $raw = $request->getContent();

            if (trim($raw) !== '') {
                $decoded = json_decode($raw, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    return response()->json([
                        'error' => 'bad_request',
                        'message' => 'Malformed JSON: '.json_last_error_msg(),
                    ], 400, [], JSON_UNESCAPED_UNICODE);
                }

                // Reject scalars (string, int, bool, null) and non-empty JSON lists like [1, 2, 3].
                // Empty {} or [] pass through so empty-body endpoints (e.g. logout) and 422 validation work.
                if (! is_array($decoded) || ($decoded !== [] && array_is_list($decoded))) {
                    return response()->json([
                        'error' => 'bad_request',
                        'message' => 'JSON body must be an object.',
                    ], 400, [], JSON_UNESCAPED_UNICODE);
                }
            }
        }

        return $next($request);
    }
}
