<?php

namespace App\Filament\Resources\Rooms\Schemas;

use App\Models\Room;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class RoomsForm
{
    public static function configure(Schema $schema, bool $withKos = true): Schema
    {
        return $schema
            ->components([
                Section::make('Detail kamar')
                    ->columns(2)
                    ->schema([
                        ...($withKos ? [
                            Select::make('kos_id')
                                ->label('Kos')
                                ->relationship('kos', 'name')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->live()
                                ->columnSpanFull(),
                        ] : []),
                        TextInput::make('name')
                            ->label('Nama kamar')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('size')
                            ->label('Ukuran')
                            ->maxLength(30)
                            ->placeholder('3 x 4 m'),
                        Select::make('floor')
                            ->label('Lantai')
                            ->options([1 => 'Lantai 1', 2 => 'Lantai 2', 3 => 'Lantai 3'])
                            ->default(1)
                            ->required()
                            ->live()
                            ->native(false),
                        Select::make('slot')
                            ->label('Posisi di lantai (tampilan 3D)')
                            ->options(Room::SLOT_LABELS)
                            ->default(0)
                            ->required()
                            ->native(false)
                            ->unique(
                                table: 'rooms',
                                column: 'slot',
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get, $livewire): Unique => $rule
                                    ->where('kos_id', $get('kos_id') ?? (method_exists($livewire, 'getOwnerRecord') ? $livewire->getOwnerRecord()->getKey() : null))
                                    ->where('floor', $get('floor')),
                            )
                            ->validationMessages(['unique' => 'Posisi ini sudah dipakai kamar lain di lantai yang sama.']),
                        TextInput::make('price')
                            ->label('Harga per bulan')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options(['tersedia' => 'Tersedia', 'terisi' => 'Terisi'])
                            ->default('tersedia')
                            ->required()
                            ->native(false),
                        ColorPicker::make('color')
                            ->label('Warna dinding (3D)')
                            ->default('#E6EEFB')
                            ->regex('/^#[0-9A-Fa-f]{6}$/'),
                        CheckboxList::make('facilities')
                            ->label('Fasilitas')
                            ->options(Room::FACILITY_LABELS)
                            ->columns(3)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
