@extends('layouts.app')

@section('title', 'Tramitar pedido')

@section('content')
<form class="card narrow" method="post" action="{{ route('orders.store') }}">
    @csrf
    <h1>Tramitar pedido</h1>
    <ul>
        @foreach ($cart->items as $item)
            <li>{{ $item->quantity }} × {{ $item->product->name }} — {{ Number::currency($item->subtotalCents() / 100, 'EUR', 'es') }}</li>
        @endforeach
    </ul>
    <p class="price">Total: {{ Number::currency($cart->totalCents() / 100, 'EUR', 'es') }}</p>

    <label>Destinatario <input type="text" name="shipping_name" value="{{ old('shipping_name', $user->name) }}" required></label>
    <label>Dirección <input type="text" name="address" value="{{ old('address', $user->address) }}" required></label>
    <label>Ciudad <input type="text" name="city" value="{{ old('city', $user->city) }}" required></label>
    <label>Código postal <input type="text" name="postal_code" value="{{ old('postal_code', $user->postal_code) }}" required></label>
    <label>País <input type="text" name="country" value="{{ old('country', $user->country) }}" required></label>
    <p class="muted">Tienda de demostración: no se realiza ningún cobro.</p>
    <button>Confirmar pedido</button>
</form>
@endsection
