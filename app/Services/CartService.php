<?php

namespace App\Services;

use App\Enums\AnalyticKey;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CartService
{
    public const MAX_QUANTITY = 99;

    public function __construct(private Analytics $analytics) {}

    public function cartFor(User $user): Cart
    {
        return $user->cart()->firstOrCreate([]);
    }

    public function add(User $user, Product $product, int $quantity): void
    {
        $item = $this->cartFor($user)->items()->firstOrNew(['product_id' => $product->id]);
        $total = ($item->quantity ?? 0) + $quantity;

        $this->ensureAvailable($product, $total);

        $item->quantity = $total;
        $item->save();

        $this->analytics->track(AnalyticKey::CartAdded, $product, properties: ['quantity' => $quantity]);
    }

    public function update(CartItem $item, int $quantity): void
    {
        $this->ensureAvailable($item->product, $quantity);

        $previous = $item->quantity;

        if ($previous === $quantity) {
            return;
        }

        $item->update(['quantity' => $quantity]);

        $this->analytics->track(AnalyticKey::CartUpdated, $item->product, properties: ['from' => $previous, 'to' => $quantity]);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();

        $this->analytics->track(AnalyticKey::CartRemoved, $item->product, properties: ['quantity' => $item->quantity]);
    }

    private function ensureAvailable(Product $product, int $quantity): void
    {
        if (! $product->is_active) {
            throw ValidationException::withMessages(['quantity' => "«{$product->name}» ya no está a la venta."]);
        }

        $available = min($product->stock, self::MAX_QUANTITY);

        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Solo puedes llevar {$available} unidades de «{$product->name}».",
            ]);
        }
    }
}
