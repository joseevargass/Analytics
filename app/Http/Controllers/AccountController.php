<?php

namespace App\Http\Controllers;

use App\Enums\AnalyticKey;
use App\Services\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, Analytics $analytics): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:255'],
            // Cambiar el email exige confirmar la contraseña.
            'current_password' => [Rule::requiredIf($request->input('email') !== $user->email), 'nullable', 'current_password'],
        ]);

        unset($data['current_password']);
        $user->fill($data);
        $changed = array_keys($user->getDirty());
        $user->save();

        if ($changed !== []) {
            // Solo los nombres de los campos, nunca sus valores.
            $analytics->track(AnalyticKey::UserUpdated, properties: ['fields' => $changed]);
        }

        return back()->with('status', 'Datos actualizados.');
    }

    public function updatePassword(Request $request, Analytics $analytics): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Las demás sesiones caducan solas (middleware authenticateSessions).
        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        $analytics->track(AnalyticKey::UserUpdated, properties: ['fields' => ['password']]);

        return back()->with('status', 'Contraseña cambiada.');
    }

    public function destroy(Request $request, Analytics $analytics): RedirectResponse
    {
        $request->validateWithBag('deletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $analytics->track(AnalyticKey::UserDeleted);

        return redirect()->route('products.index')->with('status', 'Tu cuenta se ha borrado.');
    }
}
