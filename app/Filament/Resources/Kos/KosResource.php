<?php

namespace App\Filament\Resources\Kos;

use App\Filament\Resources\Kos\Pages\CreateKos;
use App\Filament\Resources\Kos\Pages\EditKos;
use App\Filament\Resources\Kos\Pages\ListKos;
use App\Filament\Resources\Kos\RelationManagers\RoomsRelationManager;
use App\Filament\Resources\Kos\Schemas\KosForm;
use App\Filament\Resources\Kos\Tables\KosTable;
use App\Models\Kos;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class KosResource extends Resource
{
    protected static ?string $model = Kos::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Kos';

    protected static ?string $modelLabel = 'kos';

    protected static ?string $pluralModelLabel = 'kos';

    protected static UnitEnum|string|null $navigationGroup = 'Kos';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    public static function form(Schema $schema): Schema
    {
        return KosForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RoomsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKos::route('/'),
            'create' => CreateKos::route('/create'),
            'edit' => EditKos::route('/{record}/edit'),
        ];
    }
}
