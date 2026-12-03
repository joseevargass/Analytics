@extends('layouts.app')

@section('title', 'Productos')

@section('content')
<div class="catalog">
    <form class="card" method="get" action="{{ route('products.index') }}">
        <label>Buscar
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Nombre, marca…">
        </label>
        <label>Categoría
            <select name="category">
                <option value="">Todas</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Marca
            <select name="brand">
                <option value="">Todas</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand }}" @selected(($filters['brand'] ?? '') === $brand)>{{ $brand }}</option>
                @endforeach
            </select>
        </label>
        <label>Precio mínimo (€)
            <input type="number" name="min_price" min="0" step="0.01" value="{{ $filters['min_price'] ?? '' }}">
        </label>
        <label>Precio máximo (€)
            <input type="number" name="max_price" min="0" step="0.01" value="{{ $filters['max_price'] ?? '' }}">
        </label>
        <label class="check">
            <input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock'] ?? false)> Solo con stock
        </label>
        <label>Ordenar por
            <select name="sort">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sort'] ?? 'recent') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button>Aplicar</button>
        <a href="{{ route('products.index') }}">Limpiar</a>
    </form>

    <section>
        <h1>Productos</h1>
        <p class="muted">{{ $products->total() }} resultado(s)</p>

        <div class="grid">
            @foreach ($products as $product)
                @include('products.card', ['product' => $product])
            @endforeach
        </div>

        @if ($products->isEmpty())
            <p>No hay productos que coincidan con la búsqueda.</p>
        @endif

        @if ($products->hasPages())
            <nav class="pager" aria-label="Paginación">
                @if ($products->previousPageUrl())
                    <a href="{{ $products->previousPageUrl() }}">← Anterior</a>
                @endif
                <span>Página {{ $products->currentPage() }} de {{ $products->lastPage() }}</span>
                @if ($products->nextPageUrl())
                    <a href="{{ $products->nextPageUrl() }}">Siguiente →</a>
                @endif
            </nav>
        @endif
    </section>
</div>
@endsection
