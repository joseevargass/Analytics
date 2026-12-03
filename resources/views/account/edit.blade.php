@extends('layouts.app')

@section('title', 'Mi cuenta')

@section('content')
<form class="card narrow" method="post" action="{{ route('account.update') }}">
    @csrf
    @method('put')
    <h1>Mis datos</h1>
    <label>Nombre <input type="text" name="name" value="{{ old('name', $user->name) }}" required></label>
    <label>Email <input type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
    <label>Dirección <input type="text" name="address" value="{{ old('address', $user->address) }}"></label>
    <label>Ciudad <input type="text" name="city" value="{{ old('city', $user->city) }}"></label>
    <label>Código postal <input type="text" name="postal_code" value="{{ old('postal_code', $user->postal_code) }}"></label>
    <label>País <input type="text" name="country" value="{{ old('country', $user->country) }}"></label>
    <label>Contraseña actual (solo si cambias el email) <input type="password" name="current_password" autocomplete="current-password"></label>
    <button>Guardar</button>
</form>

<form class="card narrow" method="post" action="{{ route('account.password') }}">
    @csrf
    @method('put')
    <h2>Cambiar contraseña</h2>
    <label>Contraseña actual <input type="password" name="current_password" required autocomplete="current-password"></label>
    <label>Nueva contraseña <input type="password" name="password" required autocomplete="new-password"></label>
    <label>Repite la nueva contraseña <input type="password" name="password_confirmation" required autocomplete="new-password"></label>
    <button>Cambiar contraseña</button>
</form>

<form class="card narrow" method="post" action="{{ route('account.destroy') }}"
      onsubmit="return confirm('¿Borrar tu cuenta? No se puede deshacer.')">
    @csrf
    @method('delete')
    <h2>Borrar cuenta</h2>
    <p class="muted">Se eliminan tu cuenta y tu carrito. Los pedidos se conservan sin vincularlos a ti.</p>
    <label>Contraseña <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="danger">Borrar mi cuenta</button>
</form>
@endsection
