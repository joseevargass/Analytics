@extends('layouts.app')

@section('title', 'Mis pedidos')

@section('content')
<h1>Mis pedidos</h1>

@if ($orders->isEmpty())
    <p>Todavía no has hecho ningún pedido.</p>
@else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Pedido</th><th>Fecha</th><th>Productos</th><th>Total</th><th>Estado de envío</th></tr></thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td><a href="{{ route('orders.show', $order) }}">#{{ $order->id }}</a></td>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $order->items_count }}</td>
                        <td>{{ Number::currency($order->total_cents / 100, 'EUR', 'es') }}</td>
                        <td><span class="status">{{ $order->status->getLabel() }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <nav class="pager">
        @if ($orders->previousPageUrl()) <a href="{{ $orders->previousPageUrl() }}">← Anterior</a> @endif
        @if ($orders->nextPageUrl()) <a href="{{ $orders->nextPageUrl() }}">Siguiente →</a> @endif
    </nav>
@endif
@endsection
