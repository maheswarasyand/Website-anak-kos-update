<?php

namespace App\Filament\Resources\ShoppingLists\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShoppingListsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Daftar belanja')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Pengguna')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->label('Nama daftar')
                            ->required()
                            ->maxLength(150),
                        Select::make('status')
                            ->label('Status')
                            ->options(['active' => 'Aktif', 'completed' => 'Selesai'])
                            ->default('active')
                            ->required()
                            ->native(false),
                    ]),
            ]);
    }
}
