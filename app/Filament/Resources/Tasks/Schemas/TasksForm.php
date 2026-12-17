<?php

namespace App\Filament\Resources\Tasks\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TasksForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail tugas')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Pengguna')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(150),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('category')
                            ->label('Kategori')
                            ->maxLength(50)
                            ->datalist(['Kuliah', 'Pekerjaan', 'Pribadi', 'Kos', 'Umum']),
                        DateTimePicker::make('due_date')
                            ->label('Tenggat')
                            ->required(fn (Get $get): bool => (bool) $get('is_recurring'))
                            ->seconds(false)
                            ->native(false),
                        Select::make('priority')
                            ->label('Prioritas')
                            ->options(['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi'])
                            ->default('medium')
                            ->required()
                            ->native(false),
                        Select::make('status')
                            ->label('Status')
                            ->options(['pending' => 'Menunggu', 'in_progress' => 'Dikerjakan', 'completed' => 'Selesai'])
                            ->default('pending')
                            ->required()
                            ->native(false),
                        Toggle::make('is_recurring')
                            ->label('Berulang')
                            ->live(),
                        Select::make('recurrence_type')
                            ->label('Pengulangan')
                            ->options(['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan'])
                            ->visible(fn (Get $get): bool => (bool) $get('is_recurring'))
                            ->required(fn (Get $get): bool => (bool) $get('is_recurring'))
                            ->native(false),
                    ]),
            ]);
    }
}
