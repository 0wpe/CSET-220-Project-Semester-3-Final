<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Show the login view
    public function showLogin()
    {
        // If already logged in, redirect them to their respective dashboard
        if (Auth::check()) {
            return $this->authenticatedRedirect(Auth::user());
        }

        return view('login');
    }

    // Process the login form submission
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        try {
            $authenticated = Auth::attempt($credentials, $remember);
        } catch (QueryException $exception) {
            // The users table has no remember_token column yet. Log in for
            // this browser session only instead of failing the whole login.
            report($exception);
            $remember = false;
            $authenticated = Auth::attempt($credentials, false);
        }

        if ($authenticated) {
            $request->session()->regenerate();
            $request->session()->put('server_boot_id', app('server.boot_id'));

            // Without "Remember me" the browser is asked to end the login once
            // every tab of the app is closed (see layouts/app.blade.php).
            $request->session()->put('remembered', $remember);
            $request->session()->flash('fresh_login', true);

            return $this->authenticatedRedirect(Auth::user());
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    // Handle logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    // Update the user's appearance preference
    public function updateAppearance(Request $request)
    {
        $validated = $request->validate([
            'theme_preference' => ['required', 'in:light,dark,auto'],
        ]);

        $request->user()->update([
            'theme_preference' => $validated['theme_preference'],
        ]);

        return back()->with('success', 'Appearance preference updated.');
    }

    // Helper method for role-based redirects
    protected function authenticatedRedirect($user)
    {
        if ($user->role === 'Admin') {
            return redirect()->intended('/admin/dashboard');
        }

        return redirect()->intended('/employee/dashboard');
    }
}
