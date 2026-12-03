@extends('layouts.app')

@section('title', $product->name)

@section('content')
<p><a href="{{ route('products.index', ['category' => $product->category->slug]) }}">← {{ $product->category->name }}</a></p>

<div class="detail">
    @include('products.image', ['product' => $product])

    <div>
        <h1>{{ $product->name }}</h1>
        <p class="muted">{{ $product->brand }}</p>
        <p class="price">{{ $product->formatted_price }}</p>
        <p>{{ $product->description }}</p>
        <p class="muted">{{ $product->stock > 0 ? "{$product->stock} en stock" : 'Agotado' }}</p>

        @auth
            <form class="inline" method="post" action="{{ route('cart.store', $product) }}">
                @csrf
                <label>Cantidad
                    <input type="number" name="quantity" value="1" min="1" max="{{ max(1, min($product->stock, 99)) }}" required>
                </label>
                <label><button @disabled($product->stock === 0)>Añadir al carrito</button></label>
            </form>
        @else
            <p><a class="button" href="{{ route('login') }}">Inicia sesión para comprar</a></p>
        @endauth
    </div>
</div>

@if ($related->isNotEmpty())
    <h2>Relacionados</h2>
    <div class="grid">
        @foreach ($related as $item)
            @include('products.card', ['product' => $item])
        @endforeach
    </div>
@endif
@endsection
