<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpensesResource;
use App\Models\Budget;
use App\Models\Expense;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateExpenses extends CreateRecord
{
    protected static string $resource = ExpensesResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Pemilik pengeluaran mengikuti pemilik anggaran, supaya muncul di akun pengguna yang benar.
        $expense = new Expense;
        $expense->fill($data);
        $expense->user_id = Budget::query()->find($data['budget_id'] ?? null)?->user_id;
        $expense->created_at = now();
        $expense->updated_at = now();
        $expense->save();

        return $expense;
    }
}
