<?php

namespace App\Filament\Widgets\Concerns;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

trait UsesPeriodFilter
{
    use InteractsWithPageFilters;

    protected function since(): ?Carbon
    {
        $days = (int) ($this->pageFilters['days'] ?? 0);

        return $days > 0 ? now()->subDays($days) : null;
    }
}
