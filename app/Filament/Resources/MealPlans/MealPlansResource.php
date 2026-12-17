<?php

namespace App\Filament\Resources\MealPlans;

use App\Filament\Resources\MealPlans\Pages\CreateMealPlans;
use App\Filament\Resources\MealPlans\Pages\EditMealPlans;
use App\Filament\Resources\MealPlans\Pages\ListMealPlans;
use App\Filament\Resources\MealPlans\Schemas\MealPlansForm;
use App\Filament\Resources\MealPlans\Tables\MealPlansTable;
use App\Models\MealPlan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MealPlansResource extends Resource
{
    protected static ?string $model = MealPlan::class;

    protected static ?string $navigationLabel = 'Menu mingguan';

    protected static ?string $modelLabel = 'menu';

    protected static ?string $pluralModelLabel = 'menu mingguan';

    protected static UnitEnum|string|null $navigationGroup = 'Gaya Hidup';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return MealPlansForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MealPlansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMealPlans::route('/'),
            'create' => CreateMealPlans::route('/create'),
            'edit' => EditMealPlans::route('/{record}/edit'),
        ];
    }
}
