<?php

namespace App\Filament\Resources\Kos\RelationManagers;

use App\Filament\Resources\Rooms\Schemas\RoomsForm;
use App\Filament\Resources\Rooms\Tables\RoomsTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class RoomsRelationManager extends RelationManager
{
    protected static string $relationship = 'rooms';

    protected static ?string $title = 'Kamar';

    public function form(Schema $schema): Schema
    {
        return RoomsForm::configure($schema, false);
    }

    public function table(Table $table): Table
    {
        return RoomsTable::configure($table, false)
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
