<?php

namespace App\Filament\Resources\Budgets\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BudgetsForm
{
    public const MONTHS = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Anggaran bulanan')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Pengguna')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('month')
                            ->label('Bulan')
                            ->options(self::MONTHS)
                            ->default((int) now()->month)
                            ->required()
                            ->native(false),
                        TextInput::make('year')
                            ->label('Tahun')
                            ->numeric()
                            ->minValue(2000)
                            ->maxValue(2100)
                            ->default((int) now()->year)
                            ->required(),
                        TextInput::make('total_budget')
                            ->label('Total anggaran')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->required(),
                        TextInput::make('saving_target')
                            ->label('Target tabungan')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->required()
                            ->default(0),
                    ]),
            ]);
    }
}
