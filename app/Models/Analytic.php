<?php

namespace App\Models;

use App\Enums\AnalyticKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['key', 'visitor_id', 'user_id', 'product_id', 'order_id', 'properties', 'path', 'created_at'])]
class Analytic extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'key' => AnalyticKey::class,
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
