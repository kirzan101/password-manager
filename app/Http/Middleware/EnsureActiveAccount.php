<?php

namespace App\Http\Middleware;

use App\Helpers\Helper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->status !== Helper::ACCOUNT_STATUS_ACTIVE ||
            !$request->session()->has('password_hash_'.Auth::getDefaultDriver()) ||
            !$request->session()->has('account_session_token') ||
            !hash_equals((string) $user->getRememberToken(), $request->session()->get('account_session_token')))) {
            Auth::guard()->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        return $next($request);
    }
}
