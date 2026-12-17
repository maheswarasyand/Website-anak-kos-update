<?php

namespace App\Filament\Resources\ShoppingLists;

use App\Filament\Resources\ShoppingLists\Pages\CreateShoppingLists;
use App\Filament\Resources\ShoppingLists\Pages\EditShoppingLists;
use App\Filament\Resources\ShoppingLists\Pages\ListShoppingLists;
use App\Filament\Resources\ShoppingLists\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\ShoppingLists\Schemas\ShoppingListsForm;
use App\Filament\Resources\ShoppingLists\Tables\ShoppingListsTable;
use App\Models\ShoppingList;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShoppingListsResource extends Resource
{
    protected static ?string $model = ShoppingList::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Daftar belanja';

    protected static ?string $modelLabel = 'daftar belanja';

    protected static ?string $pluralModelLabel = 'daftar belanja';

    protected static UnitEnum|string|null $navigationGroup = 'Gaya Hidup';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    public static function form(Schema $schema): Schema
    {
        return ShoppingListsForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShoppingListsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShoppingLists::route('/'),
            'create' => CreateShoppingLists::route('/create'),
            'edit' => EditShoppingLists::route('/{record}/edit'),
        ];
    }
}
