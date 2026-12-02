<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentServerBoot
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isLocal()) {
            $sessionBootId = $request->session()->get('server_boot_id');
            $currentBootId = app('server.boot_id');

            if ($sessionBootId !== null && $sessionBootId !== $currentBootId) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/login')->withErrors([
                    'email' => 'You were logged out because the server restarted.',
                ]);
            }
        }

        return $next($request);
    }
}
