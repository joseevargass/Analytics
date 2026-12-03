<?php

namespace App\Filament\Resources\Products;

use App\Models\Product;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    // La tienda usa el slug en la URL; el panel usa el id, porque el slug es editable.
    protected static ?string $recordRouteKeyName = 'id';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $modelLabel = 'producto';

    protected static ?string $pluralModelLabel = 'productos';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(255),
            TextInput::make('slug')->label('Slug (URL)')->required()->maxLength(255)->alphaDash()->unique(),
            Select::make('category_id')->label('Categoría')->relationship('category', 'name')->required(),
            TextInput::make('brand')->label('Marca')->maxLength(255),
            // Se edita en euros y se guarda en céntimos.
            TextInput::make('price_cents')
                ->label('Precio (€)')
                ->numeric()
                ->minValue(0)
                ->maxValue(1_000_000)
                ->required()
                ->formatStateUsing(fn (?int $state) => $state === null ? null : $state / 100)
                ->dehydrateStateUsing(fn ($state) => (int) round($state * 100)),
            TextInput::make('stock')->label('Stock')->integer()->minValue(0)->required(),
            TextInput::make('image_url')->label('URL de imagen')->url()->maxLength(255),
            Toggle::make('is_active')->label('A la venta')->default(true),
            Textarea::make('description')->label('Descripción')->rows(4)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Categoría'),
                TextColumn::make('price_cents')->label('Precio')->money('EUR', divideBy: 100, locale: 'es')->sortable(),
                TextColumn::make('stock')->label('Stock')->sortable(),
                IconColumn::make('is_active')->label('A la venta')->boolean(),
            ])
            ->filters([SelectFilter::make('category')->label('Categoría')->relationship('category', 'name')])
            ->recordActions([EditAction::make()]);
    }

    // No se borran productos (se perdería su historial de analíticas): se desactivan.
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
