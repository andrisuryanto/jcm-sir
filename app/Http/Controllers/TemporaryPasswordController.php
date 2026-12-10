<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TemporaryPasswordController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $temporaryPassword = $request->session()->get('temporary_password');
        $redirectTo = $request->session()->get('temporary_password_redirect');

        if (! is_string($temporaryPassword) || $temporaryPassword === '') {
            return redirect()->route('home');
        }

        $request->session()->forget(['temporary_password', 'temporary_password_redirect']);

        return Inertia::render('auth/temporary-password', [
            'temporary_password' => $temporaryPassword,
            'redirect_to' => is_string($redirectTo) && str_starts_with($redirectTo, url('/'))
                ? $redirectTo
                : route('home'),
        ]);
    }
}
