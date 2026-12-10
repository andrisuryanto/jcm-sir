<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('auth/login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $nrp = (string) $request->validated('nrp');
        $throttleKey = Str::lower($nrp).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'nrp' => 'Terlalu banyak percobaan. Coba lagi beberapa saat lagi.',
            ]);
        }

        $authenticated = RateLimiter::attempt($throttleKey, 5, function () use ($request, $nrp): bool {
            if (! Auth::validate([
                'nrp' => $nrp,
                'password' => (string) $request->validated('password'),
            ])) {
                return false;
            }

            /** @var User|null $user */
            $user = User::query()->where('nrp', $nrp)->first();

            if ($user === null || ! $user->is_active) {
                return false;
            }

            Auth::login($user, $request->boolean('remember'));
            $user->forceFill(['last_login_at' => now()])->save();

            return true;
        }, 60);

        if ($authenticated !== true) {
            throw ValidationException::withMessages([
                'nrp' => 'NRP, password, atau status akun tidak valid.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        return redirect()->intended(route($user->isSystemAdmin() ? 'admin.dashboard' : 'home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
