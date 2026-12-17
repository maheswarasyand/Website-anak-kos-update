<?php

namespace App\Filament\Resources\Kos\Tables;

use App\Models\Kos;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class KosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama kos')
                    ->searchable()
                    ->sortable()
                    ->limit(40),
                TextColumn::make('area')
                    ->label('Daerah')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('city')
                    ->label('Kota')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('gender_type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Kos::GENDER_LABELS[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('rooms_count')
                    ->counts('rooms')
                    ->label('Kamar')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('area')
                    ->label('Daerah')
                    ->options(fn (): array => Kos::query()->distinct()->orderBy('area')->pluck('area', 'area')->all()),
                SelectFilter::make('gender_type')
                    ->label('Tipe kos')
                    ->options(Kos::GENDER_LABELS),
                TernaryFilter::make('is_active')
                    ->label('Aktif'),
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
