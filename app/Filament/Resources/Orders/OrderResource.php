<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?string $modelLabel = 'pedido';

    protected static ?string $pluralModelLabel = 'pedidos';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('Nº')->sortable(),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('user.email')->label('Cliente')->placeholder('Cuenta borrada')->searchable(),
                TextColumn::make('total_cents')->label('Total')->money('EUR', divideBy: 100, locale: 'es')->sortable(),
                TextColumn::make('status')->label('Estado')->badge(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([SelectFilter::make('status')->label('Estado')->options(OrderStatus::class)])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make(self::statusActions())->label('Cambiar estado')->button(),
            ]);
    }

    /** Una acción por estado; solo se muestran las transiciones permitidas. */
    private static function statusActions(): array
    {
        return array_map(
            fn (OrderStatus $status) => Action::make("to_{$status->value}")
                ->label($status->getLabel())
                ->visible(fn (Order $record) => in_array($status, $record->status->allowedTransitions(), true))
                ->requiresConfirmation()
                ->action(function (Order $record) use ($status) {
                    try {
                        $record->transitionTo($status);
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();

                        return;
                    }

                    Notification::make()->title('Estado actualizado')->success()->send();
                }),
            [OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Cancelled],
        );
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('status')->label('Estado')->badge(),
            TextEntry::make('total_cents')->label('Total')->money('EUR', divideBy: 100, locale: 'es'),
            TextEntry::make('shipping_name')->label('Destinatario'),
            TextEntry::make('address')->label('Dirección'),
            TextEntry::make('city')->label('Ciudad'),
            TextEntry::make('postal_code')->label('Código postal'),
            TextEntry::make('country')->label('País'),
            TextEntry::make('shipped_at')->label('Enviado')->dateTime('d/m/Y H:i')->placeholder('—'),
            RepeatableEntry::make('items')
                ->label('Productos')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('product_name')->label('Producto'),
                    TextEntry::make('quantity')->label('Cantidad'),
                    TextEntry::make('unit_price_cents')->label('Precio unidad')->money('EUR', divideBy: 100, locale: 'es'),
                ]),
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
        return ['index' => Pages\ListOrders::route('/')];
    }
}
