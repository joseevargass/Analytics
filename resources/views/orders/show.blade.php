@extends('layouts.app')

@section('title', "Pedido #{$order->id}")

@section('content')
<p><a href="{{ route('orders.index') }}">← Mis pedidos</a></p>
<h1>Pedido #{{ $order->id }}</h1>

@if ($order->status === \App\Enums\OrderStatus::Cancelled)
    <p class="notice error">Pedido cancelado.</p>
@else
    @php($steps = [\App\Enums\OrderStatus::Pending, \App\Enums\OrderStatus::Processing, \App\Enums\OrderStatus::Shipped, \App\Enums\OrderStatus::Delivered])
    @php($current = array_search($order->status, $steps, true))
    <ol class="steps" aria-label="Estado de envío">
        @foreach ($steps as $i => $step)
            <li @class(['done' => $i <= $current])>{{ $step->getLabel() }}</li>
        @endforeach
    </ol>
@endif

<div class="table-wrap">
    <table>
        <thead><tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        @if ($item->product?->is_active)
                            <a href="{{ route('products.show', $item->product) }}">{{ $item->product_name }}</a>
                        @else
                            {{ $item->product_name }}
                        @endif
                    </td>
                    <td>{{ Number::currency($item->unit_price_cents / 100, 'EUR', 'es') }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ Number::currency($item->subtotalCents() / 100, 'EUR', 'es') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="price">Total: {{ Number::currency($order->total_cents / 100, 'EUR', 'es') }}</p>

<h2>Envío</h2>
<p>{{ $order->shipping_name }}<br>{{ $order->address }}<br>{{ $order->postal_code }} {{ $order->city }}, {{ $order->country }}</p>
@if ($order->shipped_at)
    <p class="muted">Enviado el {{ $order->shipped_at->format('d/m/Y H:i') }}</p>
@endif
@if ($order->delivered_at)
    <p class="muted">Entregado el {{ $order->delivered_at->format('d/m/Y H:i') }}</p>
@endif
@endsection
