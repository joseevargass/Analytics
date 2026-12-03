<?php

namespace App\Models;

use App\Enums\AnalyticKey;
use App\Enums\OrderStatus;
use App\Services\Analytics;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

#[Fillable(['user_id', 'status', 'total_cents', 'shipping_name', 'address', 'city', 'postal_code', 'country'])]
class Order extends Model
{
    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total_cents' => 'integer',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Único punto para cambiar el estado de envío. Al cancelar se repone el stock.
     */
    public function transitionTo(OrderStatus $status): void
    {
        $from = $this->status;

        if (! in_array($status, $from->allowedTransitions(), true)) {
            throw new InvalidArgumentException("Transición de pedido no permitida: {$from->value} → {$status->value}");
        }

        DB::transaction(function () use ($from, $status) {
            $dates = match ($status) {
                OrderStatus::Shipped => ['shipped_at' => now()],
                OrderStatus::Delivered => ['delivered_at' => now()],
                default => [],
            };

            // Actualización condicionada: si otra petición cambió el estado, no se hace nada dos veces.
            $updated = static::whereKey($this->getKey())
                ->where('status', $from->value)
                ->update(['status' => $status->value, ...$dates]);

            if ($updated === 0) {
                throw new InvalidArgumentException('El pedido ha cambiado de estado mientras se editaba.');
            }

            if ($status === OrderStatus::Cancelled) {
                foreach ($this->items as $item) {
                    Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }
        });

        $this->refresh();

        // El evento pertenece al comprador, no al administrador que cambia el estado.
        app(Analytics::class)->track(
            AnalyticKey::OrderStatusChanged,
            order: $this,
            properties: ['from' => $from->value, 'to' => $status->value],
            userId: $this->user_id,
            anonymous: true,
        );
    }
}
