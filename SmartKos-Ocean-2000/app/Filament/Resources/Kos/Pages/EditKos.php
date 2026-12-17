<?php

namespace App\Filament\Resources\Kos\Pages;

use App\Filament\Resources\Kos\KosResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKos extends EditRecord
{
    protected static string $resource = KosResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
