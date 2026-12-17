<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UsersResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUsers extends CreateRecord
{
    protected static string $resource = UsersResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // is_admin sengaja tidak masuk $fillable, jadi diisi lewat forceFill.
        $user = new User;
        $user->forceFill($data)->save();

        return $user;
    }
}
