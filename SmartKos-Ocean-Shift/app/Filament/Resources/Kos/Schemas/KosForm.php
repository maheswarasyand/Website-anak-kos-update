<?php

namespace App\Filament\Resources\Kos\Schemas;

use App\Models\Kos;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class KosForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi kos')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama kos')
                            ->required()
                            ->maxLength(150)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Slug (tautan)')
                            ->required()
                            ->maxLength(170)
                            ->unique(ignoreRecord: true),
                        TextInput::make('area')
                            ->label('Daerah / kelurahan')
                            ->required()
                            ->maxLength(100)
                            ->datalist(fn (): array => Kos::query()->distinct()->orderBy('area')->pluck('area')->all()),
                        TextInput::make('city')
                            ->label('Kota')
                            ->required()
                            ->maxLength(100)
                            ->default('Jakarta Barat'),
                        Select::make('gender_type')
                            ->label('Tipe kos')
                            ->options(Kos::GENDER_LABELS)
                            ->default('campur')
                            ->required()
                            ->native(false),
                        TextInput::make('contact_phone')
                            ->label('Nomor WhatsApp pemilik')
                            ->tel()
                            ->maxLength(30)
                            ->helperText('Contoh: 081234567890. Dipakai untuk tombol "Hubungi via WhatsApp".'),
                        Textarea::make('address')
                            ->label('Alamat')
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Lokasi di peta')
                    ->description('Dipakai untuk menghitung jarak ke kampus dan tombol "Lihat di peta".')
                    ->columns(2)
                    ->schema([
                        TextInput::make('latitude')
                            ->label('Latitude')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->placeholder('-6.2102'),
                        TextInput::make('longitude')
                            ->label('Longitude')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180)
                            ->placeholder('106.7391'),
                    ]),
                Section::make('Status')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Tampilkan di pencarian kos')
                            ->default(true),
                    ]),
            ]);
    }
}
