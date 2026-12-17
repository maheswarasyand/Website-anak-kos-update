<?php

namespace App\Filament\Resources\Ingredients;

use App\Filament\Resources\Ingredients\Pages\CreateIngredients;
use App\Filament\Resources\Ingredients\Pages\EditIngredients;
use App\Filament\Resources\Ingredients\Pages\ListIngredients;
use App\Filament\Resources\Ingredients\Schemas\IngredientsForm;
use App\Filament\Resources\Ingredients\Tables\IngredientsTable;
use App\Models\Ingredient;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class IngredientsResource extends Resource
{
    protected static ?string $model = Ingredient::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static UnitEnum|string|null $navigationGroup = 'Resep';

    protected static ?string $navigationLabel = 'Bahan';

    protected static ?string $modelLabel = 'bahan';

    protected static ?string $pluralModelLabel = 'bahan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return IngredientsForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IngredientsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIngredients::route('/'),
            'create' => CreateIngredients::route('/create'),
            'edit' => EditIngredients::route('/{record}/edit'),
        ];
    }
}
