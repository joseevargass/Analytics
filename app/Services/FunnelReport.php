<?php

namespace App\Services;

use App\Enums\AnalyticKey;
use App\Models\Analytic;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Embudo de compra. Cada paso cuenta visitantes únicos, no eventos.
 */
class FunnelReport
{
    /** @return array<string, int> clave del paso => visitantes únicos */
    public function steps(?Carbon $since = null): array
    {
        $counts = Analytic::query()
            ->toBase()
            ->selectRaw('"key", count(distinct visitor_id) as visitors')
            ->whereIn('key', array_column(AnalyticKey::funnel(), 'value'))
            ->when($since, fn ($query) => $query->where('created_at', '>=', $since))
            ->groupBy('key')
            ->pluck('visitors', 'key');

        return collect(AnalyticKey::funnel())
            ->mapWithKeys(fn (AnalyticKey $key) => [$key->value => (int) ($counts[$key->value] ?? 0)])
            ->all();
    }

    /** Productos con una columna de visitantes únicos por cada paso del embudo. */
    public function products(?Carbon $since = null): Builder
    {
        $query = Product::query()->select('products.*');

        foreach (AnalyticKey::funnel() as $key) {
            $query->selectSub(
                Analytic::query()
                    ->selectRaw('count(distinct visitor_id)')
                    ->whereColumn('analytics.product_id', 'products.id')
                    ->where('key', $key->value)
                    ->when($since, fn (Builder $q) => $q->where('created_at', '>=', $since)),
                self::column($key),
            );
        }

        return $query;
    }

    public static function column(AnalyticKey $key): string
    {
        return str_replace('.', '_', $key->value).'_visitors';
    }
}
