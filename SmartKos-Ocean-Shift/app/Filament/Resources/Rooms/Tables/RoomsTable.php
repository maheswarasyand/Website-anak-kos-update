<?php

namespace App\Filament\Resources\Rooms\Tables;

use App\Models\Room;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RoomsTable
{
    public static function configure(Table $table, bool $withKos = true): Table
    {
        return $table
            ->columns([
                ...($withKos ? [
                    TextColumn::make('kos.name')
                        ->label('Kos')
                        ->searchable()
                        ->sortable(),
                ] : []),
                TextColumn::make('name')
                    ->label('Kamar')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('floor')
                    ->label('Lantai')
                    ->sortable(),
                TextColumn::make('slot')
                    ->label('Posisi')
                    ->formatStateUsing(fn ($state): string => Room::SLOT_LABELS[(int) $state] ?? (string) $state)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'terisi' ? 'danger' : 'success')
                    ->formatStateUsing(fn (string $state): string => $state === 'terisi' ? 'Terisi' : 'Tersedia')
                    ->sortable(),
                TextColumn::make('facilities')
                    ->label('Fasilitas')
                    ->badge()
                    ->getStateUsing(fn (Room $record): array => collect($record->facilities ?? [])
                        ->map(fn (string $facility): string => Room::FACILITY_LABELS[$facility] ?? $facility)
                        ->all())
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                ...($withKos ? [
                    SelectFilter::make('kos_id')
                        ->label('Kos')
                        ->relationship('kos', 'name')
                        ->searchable()
                        ->preload(),
                ] : []),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(['tersedia' => 'Tersedia', 'terisi' => 'Terisi']),
                SelectFilter::make('floor')
                    ->label('Lantai')
                    ->options([1 => 'Lantai 1', 2 => 'Lantai 2', 3 => 'Lantai 3']),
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
