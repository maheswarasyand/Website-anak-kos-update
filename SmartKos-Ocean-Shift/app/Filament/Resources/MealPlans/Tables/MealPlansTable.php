<?php

namespace App\Filament\Resources\MealPlans\Tables;

use App\Models\MealPlan;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MealPlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('plan_date')
                    ->label('Tanggal')
                    ->date('D, d M Y')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slot')
                    ->label('Waktu makan')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => MealPlan::SLOTS[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('recipe.title')
                    ->label('Resep')
                    ->searchable(),
                TextColumn::make('recipe.estimated_cost')
                    ->label('Estimasi biaya')
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((float) $state, 0, ',', '.')),
            ])
            ->defaultSort('plan_date', 'desc')
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Pengguna')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('slot')
                    ->label('Waktu makan')
                    ->options(MealPlan::SLOTS),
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
