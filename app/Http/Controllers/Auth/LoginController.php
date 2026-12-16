<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300;

    public function home(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        return $user->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('client.dashboard');
    }

    public function showLoginForm(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            return $user->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('client.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $ip = $request->ip() ?: 'unknown';

        $ipKey = 'login:ip:'.sha1($ip);
        $attemptKey = 'login:attempt:'.sha1($email.'|'.$ip);
        $maxIpAttempts = self::MAX_ATTEMPTS * 5;

        if (RateLimiter::tooManyAttempts($ipKey, $maxIpAttempts)) {
            $retryAfter = RateLimiter::availableIn($ipKey);

            return $this->lockoutResponse($request, $retryAfter);
        }

        if (RateLimiter::tooManyAttempts($attemptKey, self::MAX_ATTEMPTS)) {
            $retryAfter = RateLimiter::availableIn($attemptKey);

            return $this->lockoutResponse($request, $retryAfter);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']])) {
            RateLimiter::hit($ipKey, self::LOCKOUT_SECONDS);
            RateLimiter::hit($attemptKey, self::LOCKOUT_SECONDS);

            if (RateLimiter::tooManyAttempts($attemptKey, self::MAX_ATTEMPTS)) {
                return $this->lockoutResponse($request, RateLimiter::availableIn($attemptKey));
            }

            if (RateLimiter::tooManyAttempts($ipKey, $maxIpAttempts)) {
                return $this->lockoutResponse($request, RateLimiter::availableIn($ipKey));
            }

            $remaining = max(0, self::MAX_ATTEMPTS - RateLimiter::attempts($attemptKey));

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid email or password'])
                ->with('remaining_attempts', $remaining);
        }

        RateLimiter::clear($attemptKey);

        $request->session()->regenerate();

        $user = $request->user();
        $defaultRoute = $user->isAdmin()
            ? route('admin.dashboard')
            : route('client.dashboard');

        return redirect()->intended($defaultRoute);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function lockoutResponse(Request $request, int $retryAfter): RedirectResponse
    {
        $mins = intdiv($retryAfter, 60);
        $secs = str_pad((string) ($retryAfter % 60), 2, '0', STR_PAD_LEFT);

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => "Too many failed attempts. Please try again in {$mins}:{$secs}."])
            ->with('lockout_seconds', $retryAfter);
    }
}
