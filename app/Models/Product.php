<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;

#[Fillable(['category_id', 'name', 'slug', 'brand', 'description', 'price_cents', 'stock', 'image_url', 'is_active'])]
class Product extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function analytics(): HasMany
    {
        return $this->hasMany(Analytic::class);
    }

    public function getFormattedPriceAttribute(): string
    {
        return Number::currency($this->price_cents / 100, 'EUR', 'es');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Filtros del buscador. Recibe valores ya saneados.
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                // "!" como carácter de escape para que % y _ se busquen literalmente.
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

                $query->where(function (Builder $query) use ($like) {
                    foreach (['name', 'brand', 'description'] as $column) {
                        $query->orWhereRaw("{$column} like ? escape '!'", [$like]);
                    }
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $q, string $slug) => $q->whereRelation('category', 'slug', $slug))
            ->when($filters['brand'] ?? null, fn (Builder $q, string $brand) => $q->where('brand', $brand))
            ->when(isset($filters['min_price']), fn (Builder $q) => $q->where('price_cents', '>=', (int) round($filters['min_price'] * 100)))
            ->when(isset($filters['max_price']), fn (Builder $q) => $q->where('price_cents', '<=', (int) round($filters['max_price'] * 100)))
            ->when($filters['in_stock'] ?? false, fn (Builder $q) => $q->where('stock', '>', 0));

        match ($filters['sort'] ?? null) {
            'price_asc' => $query->orderBy('price_cents'),
            'price_desc' => $query->orderByDesc('price_cents'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('created_at'),
        };

        $query->orderByDesc('id');
    }
}
