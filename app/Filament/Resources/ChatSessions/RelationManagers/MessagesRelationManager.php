<?php

namespace App\Filament\Resources\ChatSessions\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'Pesan';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('sender')
                    ->label('Pengirim')
                    ->options(['user' => 'Pengguna', 'ai' => 'KostBot'])
                    ->default('user')
                    ->required()
                    ->native(false),
                Textarea::make('message')
                    ->label('Pesan')
                    ->required()
                    ->rows(4),
                Hidden::make('created_at')
                    ->default(fn () => now()),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sender')
                    ->label('Pengirim')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'ai' ? 'info' : 'gray')
                    ->formatStateUsing(fn (string $state): string => $state === 'ai' ? 'KostBot' : 'Pengguna'),
                TextColumn::make('message')
                    ->label('Pesan')
                    ->limit(80)
                    ->wrap(),
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i'),
            ])
            ->defaultSort('id')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
