<article class="card">
    <a href="{{ route('products.show', $product) }}">
        @include('products.image', ['product' => $product])
        <h2>{{ $product->name }}</h2>
    </a>
    <div class="muted">{{ $product->brand }}</div>
    <div class="price">{{ $product->formatted_price }}</div>
    @if ($product->stock === 0)
        <span class="status">Agotado</span>
    @endif
</article>
