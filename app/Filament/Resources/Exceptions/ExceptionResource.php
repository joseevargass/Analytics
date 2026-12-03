<?php

namespace App\Filament\Resources\Exceptions;

use App\Models\Exception;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ExceptionResource extends Resource
{
    protected static ?string $model = Exception::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bug-ant';

    protected static ?string $modelLabel = 'error';

    protected static ?string $pluralModelLabel = 'errores';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('class')->label('Tipo')->formatStateUsing(fn (string $state) => class_basename($state))->searchable(),
                TextColumn::make('message')->label('Mensaje')->limit(70)->searchable(),
                TextColumn::make('url')->label('URL')->limit(40)->placeholder('—'),
                TextColumn::make('resolved_at')->label('Resuelto')->dateTime('d/m/Y H:i')->placeholder('Pendiente'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('resolved_at')->label('Resueltos')->nullable(),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('resolve')
                    ->label('Marcar resuelto')
                    ->icon('heroicon-o-check')
                    ->visible(fn (Exception $record) => $record->resolved_at === null)
                    ->action(fn (Exception $record) => $record->update(['resolved_at' => now()])),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('class')->label('Clase'),
            TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i:s'),
            TextEntry::make('message')->label('Mensaje')->columnSpanFull(),
            TextEntry::make('file')->label('Archivo'),
            TextEntry::make('line')->label('Línea'),
            TextEntry::make('method')->label('Método')->placeholder('—'),
            TextEntry::make('url')->label('URL')->placeholder('—'),
            TextEntry::make('user.email')->label('Usuario')->placeholder('Anónimo'),
            TextEntry::make('code')->label('Código'),
            TextEntry::make('trace')
                ->label('Traza')
                ->columnSpanFull()
                ->fontFamily('mono')
                ->extraAttributes(['style' => 'white-space: pre-wrap; word-break: break-all']),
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

    public static function getPages(): array
    {
        return ['index' => Pages\ListExceptions::route('/')];
    }
}
