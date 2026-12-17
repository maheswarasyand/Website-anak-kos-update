<?php

namespace App\Filament\Resources\Bills\Tables;

use App\Models\Bill;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BillsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Tagihan')
                    ->searchable()
                    ->sortable()
                    ->limit(40),
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Jumlah')
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Jatuh tempo')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state, Bill $record): string => $state === 'paid' ? 'success' : ($record->isOverdue() ? 'danger' : 'warning'))
                    ->formatStateUsing(fn (string $state, Bill $record): string => $state === 'paid' ? 'Lunas' : ($record->isOverdue() ? 'Terlambat' : 'Belum lunas'))
                    ->sortable(),
                IconColumn::make('is_recurring')
                    ->label('Rutin')
                    ->boolean()
                    ->toggleable(),
            ])
            ->defaultSort('due_date', 'asc')
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Pengguna')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(['unpaid' => 'Belum lunas', 'paid' => 'Lunas']),
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(array_combine(Bill::CATEGORIES, Bill::CATEGORIES)),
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
