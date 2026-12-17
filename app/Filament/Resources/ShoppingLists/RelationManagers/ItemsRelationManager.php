<?php

namespace App\Filament\Resources\ShoppingLists\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Barang belanja';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('item_name')
                    ->label('Nama barang')
                    ->required()
                    ->maxLength(150)
                    ->columnSpanFull(),
                Select::make('ingredient_id')
                    ->label('Bahan (opsional)')
                    ->relationship('ingredient', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('quantity')
                    ->label('Jumlah')
                    ->numeric()
                    ->minValue(0),
                TextInput::make('unit')
                    ->label('Satuan')
                    ->maxLength(30),
                TextInput::make('estimated_price')
                    ->label('Estimasi harga')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0),
                Toggle::make('is_purchased')
                    ->label('Sudah dibeli')
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('item_name')
                    ->label('Barang')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label('Jumlah')
                    ->suffix(fn ($record): string => ' '.($record->unit ?? '')),
                TextColumn::make('estimated_price')
                    ->label('Estimasi harga')
                    ->formatStateUsing(fn ($state): string => $state === null ? '-' : 'Rp '.number_format((float) $state, 0, ',', '.')),
                IconColumn::make('is_purchased')
                    ->label('Dibeli')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
