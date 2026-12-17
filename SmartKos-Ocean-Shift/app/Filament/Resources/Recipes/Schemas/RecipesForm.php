<?php

namespace App\Filament\Resources\Recipes\Schemas;

use App\Models\Ingredient;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class RecipesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail resep')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(3)
                            ->columnSpanFull(),
                        Select::make('difficulty')
                            ->label('Tingkat kesulitan')
                            ->options([
                                'easy' => 'Mudah',
                                'medium' => 'Sedang',
                                'hard' => 'Sulit',
                            ])
                            ->required()
                            ->native(false),
                        TextInput::make('cooking_time')
                            ->label('Waktu memasak (menit)')
                            ->numeric()
                            ->minValue(1)
                            ->required(),
                        TextInput::make('estimated_cost')
                            ->label('Perkiraan biaya (Rp)')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->required(),
                        FileUpload::make('image_url')
                            ->label('Foto resep')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->afterStateHydrated(function (FileUpload $component): void {
                                if (Str::startsWith((string) $component->getState(), ['http://', 'https://'])) {
                                    $component->state(null);
                                }
                            })
                            ->disk('public')
                            ->directory('recipes')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->helperText('Unggah gambar JPG, PNG, atau WebP maksimal 2 MB.')
                            ->columnSpanFull(),
                        Textarea::make('instructions')
                            ->label('Cara memasak')
                            ->rows(8)
                            ->columnSpanFull(),
                    ]),
                Section::make('Bahan')
                    ->schema([
                        Repeater::make('recipeIngredients')
                            ->relationship()
                            ->label('Bahan resep')
                            ->columns(2)
                            ->schema([
                                Select::make('ingredient_id')
                                    ->label('Bahan')
                                    ->options(fn (): array => Ingredient::query()
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->searchable()
                                    ->required()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                                TextInput::make('quantity')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->required(),
                            ])
                            ->defaultItems(0)
                            ->addActionLabel('Tambah bahan')
                            ->reorderable(false),
                    ]),
            ]);
    }
}
