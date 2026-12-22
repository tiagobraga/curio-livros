<?php

namespace App\Http\Middleware;

use App\Models\PersonalApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Authorization', '');
        $plainToken = '';

        if (str_starts_with($header, 'Bearer ')) {
            $plainToken = trim(substr($header, 7));
        }

        $tokenRecord = $plainToken !== '' ? PersonalApiToken::findByPlainToken($plainToken) : null;

        if (!$tokenRecord || !$tokenRecord->user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $tokenRecord->forceFill(['last_used_at' => now()])->save();

        Auth::setUser($tokenRecord->user);
        $request->attributes->set('api_token', $tokenRecord);

        return $next($request);
    }
}
