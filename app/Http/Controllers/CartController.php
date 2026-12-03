<?php

namespace App\Http\Controllers;

use App\Enums\AnalyticKey;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Analytics;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $carts) {}

    public function show(Request $request, Analytics $analytics): View
    {
        $cart = $this->carts->cartFor($request->user())->load('items.product');

        $analytics->track(AnalyticKey::CartViewed, properties: ['items' => $cart->items->count()]);

        return view('cart.show', ['cart' => $cart]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $this->carts->add($request->user(), $product, $this->quantity($request));

        return redirect()->route('cart.show')->with('status', "«{$product->name}» añadido al carrito.");
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);
        $this->carts->update($item, $this->quantity($request));

        return redirect()->route('cart.show')->with('status', 'Carrito actualizado.');
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);
        $this->carts->remove($item);

        return redirect()->route('cart.show')->with('status', 'Producto eliminado del carrito.');
    }

    private function quantity(Request $request): int
    {
        return (int) $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY],
        ])['quantity'];
    }

    private function authorizeItem(Request $request, CartItem $item): void
    {
        // 404 y no 403: no revelamos si la línea existe.
        abort_unless($item->cart->user_id === $request->user()->id, 404);
    }
}
