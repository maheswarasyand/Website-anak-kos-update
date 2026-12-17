<?php

namespace App\Filament\Resources\MealPlans\Schemas;

use App\Models\MealPlan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class MealPlansForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Menu makan')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('Pengguna')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        DatePicker::make('plan_date')
                            ->label('Tanggal')
                            ->native(false)
                            ->required(),
                        Select::make('slot')
                            ->label('Waktu makan')
                            ->options(MealPlan::SLOTS)
                            ->required()
                            ->native(false)
                            ->unique(
                                table: 'meal_plans',
                                column: 'slot',
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                                    ->where('user_id', $get('user_id'))
                                    ->where(fn ($query) => $query->whereDate('plan_date', $get('plan_date'))),
                            )
                            ->validationMessages(['unique' => 'Pengguna ini sudah punya menu untuk waktu makan itu di tanggal tersebut.']),
                        Select::make('recipe_id')
                            ->label('Resep')
                            ->relationship('recipe', 'title')
                            ->searchable()
                            ->preload()
                            ->required(),
                    ]),
            ]);
    }
}
