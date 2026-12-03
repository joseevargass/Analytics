<?php

namespace App\Filament\Widgets;

use App\Enums\AnalyticKey;
use App\Filament\Resources\Analytics\AnalyticResource;
use App\Filament\Widgets\Concerns\UsesPeriodFilter;
use App\Models\Product;
use App\Services\FunnelReport;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ProductFunnel extends TableWidget
{
    use UsesPeriodFilter;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Embudo por producto (visitantes únicos)';

    public function table(Table $table): Table
    {
        $viewed = FunnelReport::column(AnalyticKey::ProductViewed);
        $purchased = FunnelReport::column(AnalyticKey::ProductPurchased);

        return $table
            ->query(fn () => app(FunnelReport::class)->products($this->since()))
            ->columns([
                TextColumn::make('name')->label('Producto')->searchable(),
                ...array_map(
                    fn (AnalyticKey $key) => TextColumn::make(FunnelReport::column($key))
                        ->label($key->getLabel())
                        ->numeric()
                        ->sortable()
                        ->wrapHeader(),
                    AnalyticKey::funnel(),
                ),
                TextColumn::make('conversion')
                    ->label('Conversión ficha → compra')
                    ->wrapHeader()
                    ->state(fn (Product $record) => $record->{$viewed} > 0
                        ? number_format(min(100, $record->{$purchased} / $record->{$viewed} * 100), 1, ',', '.').' %'
                        : '—'),
            ])
            ->defaultSort($viewed, 'desc')
            ->recordActions([
                Action::make('events')
                    ->label('Ver eventos')
                    ->url(fn (Product $record) => AnalyticResource::getUrl('index', [
                        'filters' => ['product' => ['value' => $record->id]],
                    ])),
            ]);
    }
}
