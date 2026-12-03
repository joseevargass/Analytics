<?php

namespace App\Filament\Resources\Analytics;

use App\Enums\AnalyticKey;
use App\Models\Analytic;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AnalyticResource extends Resource
{
    protected static ?string $model = Analytic::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $modelLabel = 'evento';

    protected static ?string $pluralModelLabel = 'eventos';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['product', 'user']))
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('key')->label('Evento')->badge(),
                TextColumn::make('product.name')->label('Producto')->placeholder('—'),
                TextColumn::make('user.email')->label('Usuario')->placeholder('Anónimo'),
                TextColumn::make('visitor_id')->label('Visitante')->limit(8)->copyable()->placeholder('—'),
                TextColumn::make('order_id')->label('Pedido')->placeholder('—'),
                TextColumn::make('properties')
                    ->label('Detalle')
                    ->state(fn (Analytic $record) => $record->properties ? json_encode($record->properties, JSON_UNESCAPED_UNICODE) : null)
                    ->placeholder('—')
                    ->limit(60)
                    ->tooltip(fn (TextColumn $column) => $column->getState()),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('key')->label('Evento')->options(AnalyticKey::class)->multiple(),
                SelectFilter::make('product')->label('Producto')->relationship('product', 'name')->searchable()->preload(),
                // Seguir todo el recorrido de un visitante concreto.
                Filter::make('visitor')
                    ->schema([TextInput::make('visitor_id')->label('Identificador de visitante')])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['visitor_id'] ?? null,
                        fn (Builder $q, string $id) => $q->where('visitor_id', 'like', trim($id).'%'),
                    )),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAnalytics::route('/')];
    }
}
