<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Widgets\Concerns\UsesPeriodFilter;
use App\Models\Analytic;
use App\Models\Exception;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class ShopStats extends StatsOverviewWidget
{
    use UsesPeriodFilter;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $since = $this->since();
        $period = fn ($query) => $query->when($since, fn ($q) => $q->where('created_at', '>=', $since));

        $orders = $period(Order::query())->where('status', '!=', OrderStatus::Cancelled->value);
        $visitors = $period(Analytic::query())->distinct()->count('visitor_id');
        $errors = Exception::query()->whereNull('resolved_at')->count();

        return [
            Stat::make('Visitantes únicos', $visitors),
            Stat::make('Pedidos', (clone $orders)->count())->description('Sin contar cancelados'),
            Stat::make('Ingresos', Number::currency((int) $orders->sum('total_cents') / 100, 'EUR', 'es')),
            Stat::make('Errores sin resolver', $errors)->color($errors > 0 ? 'danger' : 'success'),
        ];
    }
}
