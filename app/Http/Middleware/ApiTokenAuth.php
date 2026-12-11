<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs in the user of a mobile-app token ("Authorization: Bearer ...") for this request only.
 * Like the admin panel, the API is for users with the admin role.
 */
class ApiTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = ApiToken::findByPlain($request->bearerToken());
        $user = $token?->user;

        if (! $user || ! $user->hasRole('admin')) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // write the last use at most once a minute
        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        Auth::setUser($user);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
