<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckAccountStatus
{
    public function handle($request, Closure $next)
    {
        if ($request->user() && !$request->user()->isActive()) {
            $message = $request->user()->isBanned()
                ? 'Your account has been banned.'
                : 'Your account is suspended.';

            $token = $request->user()->currentAccessToken();
            if ($token instanceof \Laravel\Sanctum\PersonalAccessToken) {
                $token->delete();
            }
            return response()->json(['message' => $message], 403)->withoutCookie('eb360_token');
        }
        return $next($request);
    }
}