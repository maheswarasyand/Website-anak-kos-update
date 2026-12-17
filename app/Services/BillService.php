<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aturan pelunasan tagihan: mencatat pengeluaran dan membuat tagihan bulan depan untuk tagihan rutin.
 */
class BillService
{
    private const EXPENSE_CATEGORY = [
        'Sewa kos' => 'Kos',
        'Listrik' => 'Tagihan',
        'Air' => 'Tagihan',
        'Internet' => 'Tagihan',
        'Galon / Gas' => 'Belanja',
    ];

    /**
     * @return array{bill: Bill, next: Bill|null, expense: Expense|null}
     */
    public function markPaid(Bill $bill, bool $recordExpense = true): array
    {
        return DB::transaction(function () use ($bill, $recordExpense): array {
            $bill = Bill::query()->lockForUpdate()->findOrFail($bill->id);
            if ($bill->isPaid()) {
                return ['bill' => $bill, 'next' => null, 'expense' => null];
            }
            $bill->forceFill(['status' => 'paid', 'paid_at' => now()])->save();

            $expense = $recordExpense ? $this->recordExpense($bill) : null;
            $next = $bill->is_recurring ? $this->createNextBill($bill) : null;

            return ['bill' => $bill->fresh(), 'next' => $next, 'expense' => $expense];
        });
    }

    public function markUnpaid(Bill $bill): Bill
    {
        $bill->forceFill(['status' => 'unpaid', 'paid_at' => null])->save();

        return $bill->fresh();
    }

    /**
     * Tagihan rutin berikutnya (bulan depan), tanpa duplikat.
     */
    public function createNextBill(Bill $bill): ?Bill
    {
        $day = $bill->due_day ?: $bill->due_date->day;
        $due = $bill->due_date->copy()->addMonthNoOverflow();
        $due->day = min($day, $due->daysInMonth);

        $exists = Bill::query()
            ->where('user_id', $bill->user_id)
            ->where('title', $bill->title)
            ->whereDate('due_date', $due->toDateString())
            ->exists();

        if ($exists) {
            return null;
        }

        return Bill::query()->create([
            'user_id' => $bill->user_id,
            'title' => $bill->title,
            'category' => $bill->category,
            'amount' => $bill->amount,
            'due_date' => $due,
            'due_day' => $day,
            'status' => 'unpaid',
            'is_recurring' => true,
            'notes' => $bill->notes,
        ]);
    }

    /**
     * Mencatat pembayaran sebagai pengeluaran pada anggaran bulan ini (sekali saja per tagihan).
     */
    public function recordExpense(Bill $bill): ?Expense
    {
        if ($bill->expense_id && Expense::query()->where('user_id', $bill->user_id)->whereKey($bill->expense_id)->exists()) {
            return null;
        }

        if ($bill->amount > 9999999999) {
            return null; // Legacy bill amounts can exceed the expense column capacity.
        }

        $budget = Budget::query()
            ->where('user_id', $bill->user_id)
            ->where('month', now()->month)
            ->where('year', now()->year)
            ->first();

        if (! $budget) {
            return null;
        }

        $expense = new Expense;
        $expense->forceFill([
            'user_id' => $bill->user_id,
            'budget_id' => $budget->id,
            'category' => self::EXPENSE_CATEGORY[$bill->category] ?? 'Lainnya',
            'description' => $bill->title,
            'amount' => $bill->amount,
            'expense_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ])->save();

        $bill->forceFill(['expense_id' => $expense->id])->save();

        return $expense;
    }

    /**
     * Tagihan belum lunas yang jatuh tempo dalam $days hari ke depan atau sudah terlambat.
     *
     * @return Collection<int, Bill>
     */
    public function dueSoon(User $user, int $days = 3): Collection
    {
        return Bill::query()
            ->where('user_id', $user->id)
            ->unpaid()
            ->dueWithin($days)
            ->orderBy('due_date')
            ->get();
    }
}
