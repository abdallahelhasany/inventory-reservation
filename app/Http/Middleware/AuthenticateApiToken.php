<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        $user = $token ? User::query()->where('api_token_hash', hash('sha256', $token))->first() : null;

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated: send a valid Bearer token.'], 401);
        }

        Auth::setUser($user);

        return $next($request);
    }
}
