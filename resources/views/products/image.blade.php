@if ($product->image_url)
    <img class="thumb" src="{{ $product->image_url }}" alt="{{ $product->name }}">
@else
    <div class="thumb" aria-hidden="true">{{ mb_substr($product->name, 0, 1) }}</div>
@endif
