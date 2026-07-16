<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->bearerToken();

        if (! $header) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'Missing API key. Provide a Bearer token in the Authorization header.',
            ], 401);
        }

        $hash = hash('sha256', $header);

        $exists = ApiKey::where('key_hash', $hash)->exists();

        if (! $exists) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'Invalid API key.',
            ], 401);
        }

        return $next($request);
    }
}
