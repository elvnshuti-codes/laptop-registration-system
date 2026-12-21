<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectToHome();
        }

        return view('auth.login');
    }

    // The web address "/": sign-in page for guests, their own home for signed-in users.
    public function home()
    {
        return Auth::check() ? $this->redirectToHome() : redirect()->route('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Wrong passwords are counted per email and computer (5 in 5 minutes) and per email alone
        // (10 in 15 minutes), so guessing is slow whichever way it is tried. The email need not exist,
        // so the page never reveals which emails are registered.
        $email = Str::lower($credentials['email']);
        $limits = [
            "login:{$email}|{$request->ip()}" => [5, 300],
            "login-email:{$email}" => [10, 900],
        ];

        foreach ($limits as $key => [$max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $wait = RateLimiter::availableIn($key);

                // One line per lock-out, not one per blocked try.
                if (Cache::add("login-lock-logged:{$key}", 1, $wait)) {
                    AuditLog::record('login_locked', "Sign-in blocked for {$email}: too many wrong passwords.", ['email' => $email]);
                }

                return back()->withErrors([
                    'email' => 'Too many wrong attempts. Try again in ' . max(1, (int) ceil($wait / 60)) . ' minute(s), or ask an administrator.',
                ])->onlyInput('email');
            }
        }

        if (Auth::attempt($credentials)) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::clear($key);
            }

            $request->session()->regenerate();
            AuditLog::record('login_success', 'Signed in.');

            return $this->redirectToHome();
        }

        foreach ($limits as $key => [$max, $seconds]) {
            RateLimiter::hit($key, $seconds);
        }
        AuditLog::record('login_failed', "Wrong password or email for {$email}.", ['email' => $email]);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showChangePasswordForm()
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = auth()->user();

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        AuditLog::record('password_changed', 'Changed their own password.');

        // Receptionists set up their own profile right after their first password change.
        if (! $user->hasRole('Administrator') && $user->can('manage visitor reception')) {
            return redirect()->route('profile.edit')
                ->with('success', 'Password changed. Please confirm your name below.');
        }

        return $this->redirectToHome()->with('success', 'Password changed successfully.');
    }

    /**
     * Decide where a user lands after login / password change.
     * Administrators pass every permission check, so they are handled first.
     * A security guard lands on the checkpoint they are deployed at today;
     * everyone else lands on the first page they are allowed to open.
     */
    private function redirectToHome()
    {
        $user = Auth::user();

        if ($user->hasRole('Administrator')) {
            return redirect()->route('onsite.index');
        }

        // A security guard lands on the checkpoint they are deployed at today.
        if (\App\Support\GuardAccess::restricted($user)) {
            return redirect()->to(\App\Support\GuardAccess::landingUrl($user, \App\Support\GuardAccess::kiosk(request())));
        }

        // Screens that belong to a station, in the order they are checked.
        $landing = [
            'manage gate visitors' => 'gate.home',
            'manage visitor devices' => 'entry.index',
            'manage visitor reception' => 'reception.index',
            'manage sample reception' => 'sample.index',
            'view reports' => 'reports.index',
            'view visitor records' => 'records.index',
            'manage staff devices' => 'staff.employees.index',
            'manage guard desk' => 'guarddesk.index',
        ];

        foreach ($landing as $permission => $route) {
            if ($user->can($permission)) {
                return redirect()->route($route);
            }
        }

        abort(403, 'No pages are assigned to your account yet. Please contact the administrator.');
    }
}