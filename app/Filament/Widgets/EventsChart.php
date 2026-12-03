<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesPeriodFilter;
use App\Models\Analytic;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class EventsChart extends ChartWidget
{
    use UsesPeriodFilter;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Eventos por día';

    protected function getData(): array
    {
        // Sin filtro de periodo se muestran los últimos 30 días.
        $since = ($this->since() ?? now()->subDays(30))->copy()->addDay()->startOfDay();

        $counts = Analytic::query()
            ->toBase()
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->where('created_at', '>=', $since)
            ->groupBy('day')
            ->pluck('total', 'day');

        $days = collect(range(0, (int) $since->diffInDays(now()->startOfDay())))
            ->map(fn (int $i) => $since->copy()->addDays($i));

        return [
            'datasets' => [[
                'label' => 'Eventos',
                'data' => $days->map(fn (Carbon $day) => (int) ($counts[$day->toDateString()] ?? 0))->all(),
            ]],
            'labels' => $days->map(fn (Carbon $day) => $day->format('d/m'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
