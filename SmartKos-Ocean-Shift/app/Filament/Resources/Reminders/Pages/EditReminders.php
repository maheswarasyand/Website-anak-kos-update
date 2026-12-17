<?php

namespace App\Filament\Resources\Reminders\Pages;

use App\Filament\Resources\Reminders\RemindersResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditReminders extends EditRecord
{
    protected static string $resource = RemindersResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
