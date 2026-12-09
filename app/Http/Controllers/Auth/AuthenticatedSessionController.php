<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\AdminLoginVerification;
use App\Models\User;
use App\Services\StoreAvailability;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()?->is_admin ? 'admin.index' : 'home');
        }

        if ($request->session()->has('admin_2fa_user_id')) {
            return redirect()->route('login.verify');
        }

        return view('login');
    }

    public function store(Request $request, StoreAvailability $storeAvailability): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()?->is_admin ? 'admin.index' : 'home');
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $credentials = [
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
            'status' => 'active',
        ];

        $lockoutKey = 'login-lockout:'.$credentials['email'];
        if (RateLimiter::tooManyAttempts($lockoutKey, 10)) {
            return back()
                ->withErrors([
                    'email' => 'Too many failed sign-in attempts. Please wait before trying again.',
                ])
                ->onlyInput('email');
        }

        if (Auth::validate($credentials)) {
            $user = User::query()
                ->where('email', $credentials['email'])
                ->where('status', 'active')
                ->firstOrFail();

            if ($user->is_admin) {
                $code = (string) random_int(100000, 999999);
                $request->session()->put([
                    'admin_2fa_user_id' => $user->id,
                    'admin_2fa_code_hash' => Hash::make($code),
                    'admin_2fa_expires_at' => now()->addMinutes(10)->timestamp,
                    'admin_2fa_remember' => $request->boolean('remember'),
                ]);

                Mail::to($user->email)->send(new AdminLoginVerification($code));

                return redirect()->route('login.verify');
            }
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($lockoutKey);
            $request->session()->regenerate();

            if ($request->user()?->is_admin) {
                $storeAvailability->markAdminOnline();
            }

            return redirect()->intended(route('home'));
        }

        RateLimiter::hit($lockoutKey, 900);

        return back()
            ->withErrors(['email' => 'The provided credentials do not match our records.'])
            ->onlyInput('email');
    }

    public function destroy(Request $request, StoreAvailability $storeAvailability): RedirectResponse
    {
        $user = $request->user();
        $sessionId = $request->session()->getId();

        Auth::guard('web')->logout();

        if ($user?->is_admin) {
            $storeAvailability->synchronize($sessionId);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function verificationChallenge(Request $request): View|RedirectResponse
    {
        $userId = $request->session()->get('admin_2fa_user_id');
        if (! is_int($userId) && ! ctype_digit((string) $userId)) {
            return redirect()->route('login');
        }

        $expiresAt = (int) $request->session()->get('admin_2fa_expires_at', 0);
        if ($expiresAt < now()->timestamp) {
            $request->session()->forget([
                'admin_2fa_user_id',
                'admin_2fa_code_hash',
                'admin_2fa_expires_at',
                'admin_2fa_remember',
            ]);

            return redirect()->route('login')
                ->withErrors(['email' => 'The verification code expired. Please sign in again.']);
        }

        return view('admin-login-verification');
    }

    public function verify(Request $request, StoreAvailability $storeAvailability): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $userId = (int) $request->session()->get('admin_2fa_user_id', 0);
        $codeHash = $request->session()->get('admin_2fa_code_hash');
        $expiresAt = (int) $request->session()->get('admin_2fa_expires_at', 0);

        if (
            $userId < 1
            || ! is_string($codeHash)
            || $expiresAt < now()->timestamp
            || ! Hash::check($validated['code'], $codeHash)
        ) {
            return back()->withErrors([
                'code' => 'The verification code is invalid or has expired.',
            ]);
        }

        $user = User::query()
            ->whereKey($userId)
            ->where('status', 'active')
            ->where('is_admin', true)
            ->first();

        if ($user === null) {
            $request->session()->forget([
                'admin_2fa_user_id',
                'admin_2fa_code_hash',
                'admin_2fa_expires_at',
                'admin_2fa_remember',
            ]);

            return redirect()->route('login')
                ->withErrors(['email' => 'This account can no longer sign in.']);
        }

        $remember = (bool) $request->session()->get('admin_2fa_remember', false);
        $request->session()->forget([
            'admin_2fa_user_id',
            'admin_2fa_code_hash',
            'admin_2fa_expires_at',
            'admin_2fa_remember',
        ]);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $storeAvailability->markAdminOnline();

        return redirect()->route('admin.index');
    }
}
