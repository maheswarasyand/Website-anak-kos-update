<?php

namespace App\Filament\Resources\Bills\Schemas;

use App\Models\Bill;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class BillsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail tagihan')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Pengguna')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('title')
                            ->label('Nama tagihan')
                            ->required()
                            ->maxLength(150),
                        Select::make('category')
                            ->label('Kategori')
                            ->options(array_combine(Bill::CATEGORIES, Bill::CATEGORIES))
                            ->default('Sewa kos')
                            ->required()
                            ->native(false),
                        TextInput::make('amount')
                            ->label('Jumlah')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(1)
                            ->required(),
                        DatePicker::make('due_date')
                            ->label('Jatuh tempo')
                            ->native(false)
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options(['unpaid' => 'Belum lunas', 'paid' => 'Lunas'])
                            ->default('unpaid')
                            ->required()
                            ->live()
                            ->native(false),
                        DateTimePicker::make('paid_at')
                            ->label('Dibayar pada')
                            ->seconds(false)
                            ->native(false)
                            ->visible(fn (Get $get): bool => $get('status') === 'paid'),
                        Toggle::make('is_recurring')
                            ->label('Tagihan rutin tiap bulan')
                            ->default(false),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
