<?php

namespace App\Filament\Resources\Reminders\Pages;

use App\Filament\Resources\Reminders\RemindersResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReminders extends ListRecords
{
    protected static string $resource = RemindersResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
