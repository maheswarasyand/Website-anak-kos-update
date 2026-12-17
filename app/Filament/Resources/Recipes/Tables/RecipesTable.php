<?php

namespace App\Filament\Resources\Recipes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RecipesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_url')
                    ->label('Foto')
                    ->disk('public')
                    ->circular()
                    ->defaultImageUrl(asset('images/placeholder-recipe.svg'))
                    ->width(48)
                    ->height(48),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->limit(40),
                TextColumn::make('difficulty')
                    ->label('Kesulitan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'easy' => 'Mudah',
                        'hard' => 'Sulit',
                        default => 'Sedang',
                    })
                    ->sortable(),
                TextColumn::make('cooking_time')
                    ->label('Waktu memasak')
                    ->suffix(' menit')
                    ->sortable(),
                TextColumn::make('estimated_cost')
                    ->label('Perkiraan biaya')
                    ->formatStateUsing(fn (string $state): string => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('ingredients_count')
                    ->counts('ingredients')
                    ->label('Bahan')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('difficulty')
                    ->label('Tingkat kesulitan')
                    ->options(['easy' => 'Mudah', 'medium' => 'Sedang', 'hard' => 'Sulit']),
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
