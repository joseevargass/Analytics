@extends('layouts.app')

@section('title', 'Entrar')

@section('content')
<form class="card narrow" method="post" action="{{ route('login') }}">
    @csrf
    <h1>Entrar</h1>
    <label>Email <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
    <label>Contraseña <input type="password" name="password" required autocomplete="current-password"></label>
    <label class="check"><input type="checkbox" name="remember" value="1"> Recordarme</label>
    <button>Entrar</button>
    <p>¿No tienes cuenta? <a href="{{ route('register') }}">Créala</a></p>
</form>
@endsection
