<?php

namespace App\Filament\Resources\Budgets\Tables;

use App\Filament\Resources\Budgets\Schemas\BudgetsForm;
use App\Models\Budget;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BudgetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('month')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state, Budget $record): string => (BudgetsForm::MONTHS[(int) $state] ?? $state).' '.$record->year)
                    ->sortable(),
                TextColumn::make('total_budget')
                    ->label('Total anggaran')
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('saving_target')
                    ->label('Target tabungan')
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->toggleable(),
                TextColumn::make('expenses_count')
                    ->counts('expenses')
                    ->label('Pengeluaran')
                    ->sortable(),
            ])
            ->defaultSort('year', 'desc')
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Pengguna')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('month')
                    ->label('Bulan')
                    ->options(BudgetsForm::MONTHS),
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
