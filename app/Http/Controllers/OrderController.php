<?php

namespace App\Http\Controllers;

use App\Enums\AnalyticKey;
use App\Models\Order;
use App\Services\Analytics;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function create(Request $request, CartService $carts, Analytics $analytics): View|RedirectResponse
    {
        $cart = $carts->cartFor($request->user())->load('items.product');

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.show')->withErrors(['cart' => 'Tu carrito está vacío.']);
        }

        // Un evento por producto, para el embudo; no se repite al recargar tras un error de validación.
        if (! $request->session()->hasOldInput()) {
            foreach ($cart->items as $item) {
                $analytics->track(AnalyticKey::CheckoutStarted, $item->product, properties: ['quantity' => $item->quantity]);
            }
        }

        return view('orders.checkout', ['cart' => $cart, 'user' => $request->user()]);
    }

    public function store(Request $request, CheckoutService $checkout): RedirectResponse
    {
        $shipping = $request->validate([
            'shipping_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:255'],
        ]);

        $order = $checkout->place($request->user(), $shipping);

        return redirect()->route('orders.show', $order)->with('status', '¡Pedido realizado!');
    }

    public function index(Request $request): View
    {
        return view('orders.index', [
            'orders' => $request->user()->orders()->withCount('items')->latest()->latest('id')->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('orders.show', ['order' => $order->load('items.product')]);
    }
}
