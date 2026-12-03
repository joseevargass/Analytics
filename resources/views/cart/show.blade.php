@extends('layouts.app')

@section('title', 'Carrito')

@section('content')
<h1>Carrito</h1>

@if ($cart->items->isEmpty())
    <p>Tu carrito está vacío. <a href="{{ route('products.index') }}">Ver productos</a></p>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th></th></tr></thead>
            <tbody>
                @foreach ($cart->items as $item)
                    <tr>
                        <td>
                            <a href="{{ route('products.show', $item->product) }}">{{ $item->product->name }}</a>
                            @if (! $item->product->is_active || $item->product->stock < $item->quantity)
                                <div class="muted">Sin stock suficiente</div>
                            @endif
                        </td>
                        <td>{{ $item->product->formatted_price }}</td>
                        <td>
                            <form class="inline" method="post" action="{{ route('cart.update', $item) }}">
                                @csrf
                                @method('patch')
                                <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="99" aria-label="Cantidad">
                                <button>Actualizar</button>
                            </form>
                        </td>
                        <td>{{ Number::currency($item->subtotalCents() / 100, 'EUR', 'es') }}</td>
                        <td>
                            <form method="post" action="{{ route('cart.destroy', $item) }}">
                                @csrf
                                @method('delete')
                                <button class="link">Quitar</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="price">Total: {{ Number::currency($cart->totalCents() / 100, 'EUR', 'es') }}</p>
    <a class="button" href="{{ route('checkout') }}">Tramitar pedido</a>
@endif
@endsection
