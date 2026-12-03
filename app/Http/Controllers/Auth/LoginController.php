<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AnalyticKey;
use App\Http\Controllers\Controller;
use App\Services\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, Analytics $analytics): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // 5 intentos fallidos por email e IP.
        $key = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados intentos. Prueba de nuevo en '.RateLimiter::availableIn($key).' segundos.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => 'Email o contraseña incorrectos.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $analytics->track(AnalyticKey::UserLogin);

        return redirect()->intended(route('products.index'));
    }

    public function destroy(Request $request, Analytics $analytics): RedirectResponse
    {
        $analytics->track(AnalyticKey::UserLogout);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('products.index');
    }
}
