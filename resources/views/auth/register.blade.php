@extends('layouts.app')

@section('title', 'Crear cuenta')

@section('content')
<form class="card narrow" method="post" action="{{ route('register') }}">
    @csrf
    <h1>Crear cuenta</h1>
    <label>Nombre <input type="text" name="name" value="{{ old('name') }}" required autocomplete="name"></label>
    <label>Email <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
    <label>Contraseña (mínimo 8 caracteres) <input type="password" name="password" required autocomplete="new-password"></label>
    <label>Repite la contraseña <input type="password" name="password_confirmation" required autocomplete="new-password"></label>
    <button>Crear cuenta</button>
</form>
@endsection
