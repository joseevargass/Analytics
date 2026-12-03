<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AnalyticKey;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, Analytics $analytics): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        $analytics->track(AnalyticKey::UserRegistered);

        return redirect()->intended(route('products.index'))->with('status', 'Cuenta creada. ¡Bienvenido!');
    }
}
