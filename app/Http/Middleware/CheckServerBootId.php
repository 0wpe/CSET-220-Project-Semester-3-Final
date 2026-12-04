<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckServerBootId
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $savedBootId = $request->session()->get('server_boot_id');
            $currentBootId = app('server.boot_id');

            if ($savedBootId !== $currentBootId) {
                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/login')->with(
                    'error',
                    'Your session expired because the server restarted. Please log in again.'
                );
            }
        }

        return $next($request);
    }
}
