<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tienda') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/shop.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('products.index') }}">{{ config('app.name') }}</a>
        <nav>
            <a href="{{ route('products.index') }}">Productos</a>
            @auth
                <a href="{{ route('cart.show') }}">Carrito ({{ auth()->user()->cart?->items()->sum('quantity') ?? 0 }})</a>
                <a href="{{ route('orders.index') }}">Mis pedidos</a>
                <a href="{{ route('account.edit') }}">Mi cuenta</a>
                @if (auth()->user()->is_admin)
                    <a href="{{ url('/admin') }}">Administración</a>
                @endif
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="link">Salir</button>
                </form>
            @else
                <a href="{{ route('login') }}">Entrar</a>
                <a href="{{ route('register') }}">Crear cuenta</a>
            @endauth
        </nav>
    </header>

    <main>
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif

        @php($messages = collect($errors->getBags())->flatMap(fn ($bag) => $bag->all()))
        @if ($messages->isNotEmpty())
            <ul class="notice error" role="alert">
                @foreach ($messages as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif

        @yield('content')
    </main>
</body>
</html>
