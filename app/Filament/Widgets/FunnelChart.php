<?php

namespace App\Filament\Widgets;

use App\Enums\AnalyticKey;
use App\Filament\Widgets\Concerns\UsesPeriodFilter;
use App\Services\FunnelReport;
use Filament\Widgets\ChartWidget;

class FunnelChart extends ChartWidget
{
    use UsesPeriodFilter;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Embudo de compra (visitantes únicos)';

    protected function getData(): array
    {
        $steps = app(FunnelReport::class)->steps($this->since());

        return [
            'datasets' => [['label' => 'Visitantes', 'data' => array_values($steps)]],
            'labels' => array_map(fn (AnalyticKey $key) => $key->getLabel(), AnalyticKey::funnel()),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
