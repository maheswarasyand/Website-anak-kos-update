<?php

namespace App\Filament\Resources\Inventories\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InventoriesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Stok bahan')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Pengguna')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('ingredient_id')
                            ->label('Bahan')
                            ->relationship('ingredient', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('quantity')
                            ->label('Jumlah')
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                        TextInput::make('minimum_stock')
                            ->label('Stok minimum')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        DatePicker::make('expiry_date')
                            ->label('Tanggal kedaluwarsa')
                            ->native(false),
                    ]),
            ]);
    }
}
