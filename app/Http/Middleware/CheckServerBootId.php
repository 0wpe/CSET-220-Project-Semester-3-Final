<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckServerBootId
{
    /**
     * Log out authenticated users whose sessions belong to an older
     * application-server process.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $savedBootId = $request->session()->get('server_boot_id');
            $currentBootId = app('server.boot_id');

            // A "Remember me" login survives server restarts, whether the old
            // session is still around or was just rebuilt from the remember cookie.
            if (Auth::viaRemember() || $request->session()->get('remembered') === true) {
                $request->session()->put('server_boot_id', $currentBootId);
                $request->session()->put('remembered', true);

                return $next($request);
            }

            if (!is_string($savedBootId) || !hash_equals($currentBootId, $savedBootId)) {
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
