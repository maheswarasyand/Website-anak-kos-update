<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Models\Budget;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ExpensesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Catatan pengeluaran')
                    ->columns(2)
                    ->schema([
                        Select::make('budget_id')
                            ->label('Anggaran')
                            ->relationship('budget', 'id')
                            ->getOptionLabelFromRecordUsing(fn (Budget $record): string => sprintf(
                                '%02d/%d, %s',
                                $record->month,
                                $record->year,
                                $record->user?->name ?? 'tanpa pengguna',
                            ))
                            ->searchable(false)
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('category')
                            ->label('Kategori')
                            ->required()
                            ->default('Lainnya')
                            ->maxLength(50)
                            ->datalist(['Makan', 'Transportasi', 'Kos', 'Belanja', 'Tagihan', 'Hiburan', 'Kesehatan', 'Lainnya']),
                        DatePicker::make('expense_date')
                            ->label('Tanggal')
                            ->default(now())
                            ->native(false)
                            ->required(),
                        TextInput::make('amount')
                            ->label('Jumlah')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->required(),
                        Textarea::make('description')
                            ->label('Keterangan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
