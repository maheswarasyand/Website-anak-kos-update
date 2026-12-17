<?php

namespace App\Filament\Resources\Recipes;

use App\Filament\Resources\Recipes\Pages\CreateRecipes;
use App\Filament\Resources\Recipes\Pages\EditRecipes;
use App\Filament\Resources\Recipes\Pages\ListRecipes;
use App\Filament\Resources\Recipes\Schemas\RecipesForm;
use App\Filament\Resources\Recipes\Tables\RecipesTable;
use App\Models\Recipe;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RecipesResource extends Resource
{
    protected static ?string $model = Recipe::class;

    protected static ?string $navigationLabel = 'Resep';

    protected static ?string $modelLabel = 'resep';

    protected static ?string $pluralModelLabel = 'resep';

    protected static UnitEnum|string|null $navigationGroup = 'Resep';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return RecipesForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RecipesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecipes::route('/'),
            'create' => CreateRecipes::route('/create'),
            'edit' => EditRecipes::route('/{record}/edit'),
        ];
    }
}
