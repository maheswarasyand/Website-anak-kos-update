<?php

namespace App\Filament\Resources\Kos\Pages;

use App\Filament\Resources\Kos\KosResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKos extends ListRecords
{
    protected static string $resource = KosResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
