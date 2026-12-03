<?php

namespace App\Services;

use App\Enums\AnalyticKey;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private Analytics $analytics) {}

    /**
     * Convierte el carrito en un pedido. No hay pasarela de pago: el pedido
     * queda en estado "pendiente".
     */
    public function place(User $user, array $shipping): Order
    {
        $order = DB::transaction(function () use ($user, $shipping) {
            $items = CartItem::query()
                ->whereRelation('cart', 'user_id', $user->id)
                ->with('product')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Tu carrito está vacío.']);
            }

            // Si otra petición ya consumió estas líneas (doble envío), se aborta.
            if (CartItem::whereKey($items->modelKeys())->delete() !== $items->count()) {
                throw ValidationException::withMessages(['cart' => 'El carrito ha cambiado. Revísalo e inténtalo de nuevo.']);
            }

            foreach ($items as $item) {
                // Descuento condicionado: nunca deja el stock en negativo.
                $reserved = Product::query()
                    ->whereKey($item->product_id)
                    ->active()
                    ->where('stock', '>=', $item->quantity)
                    ->decrement('stock', $item->quantity);

                if ($reserved === 0) {
                    throw ValidationException::withMessages([
                        'cart' => "No hay stock suficiente de «{$item->product->name}».",
                    ]);
                }
            }

            $order = $user->orders()->create([
                ...$shipping,
                'total_cents' => $items->sum(fn (CartItem $item) => $item->subtotalCents()),
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'unit_price_cents' => $item->product->price_cents,
                    'quantity' => $item->quantity,
                ]);
            }

            return $order;
        });

        // Fuera de la transacción: solo se registran compras que se han confirmado.
        $order->load('items.product');

        $this->analytics->track(AnalyticKey::OrderPlaced, order: $order, properties: ['total_cents' => $order->total_cents]);

        foreach ($order->items as $item) {
            $this->analytics->track(AnalyticKey::ProductPurchased, $item->product, $order, [
                'quantity' => $item->quantity,
                'unit_price_cents' => $item->unit_price_cents,
            ]);
        }

        return $order;
    }
}
