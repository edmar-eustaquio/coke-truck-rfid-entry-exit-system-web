<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsNotExpired
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user) {
            if (!$user->password_changed_at) return redirect()->route('password.expired');
            if (Carbon::parse($user->password_changed_at)->addDays((int)env('PASSWORD_EXPIRATION_DAYS', '180'))->isPast()) {
                return redirect()->route('password.expired');
            }
        }

        return $next($request);
    }
}
