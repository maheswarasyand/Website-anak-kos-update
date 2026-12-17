<?php

namespace App\Filament\Resources\Ingredients\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class IngredientsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nama')
                ->required()
                ->maxLength(100)
                ->unique(ignoreRecord: true),
            TextInput::make('unit')
                ->label('Satuan')
                ->required()
                ->maxLength(30),
        ]);
    }
}
