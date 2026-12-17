<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use App\Services\BillService;
use App\Support\IndonesianText;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class BillList extends Component
{
    #[Url(as: 'tampil', except: 'belum')]
    public string $filter = 'belum';

    public ?string $notice = null;

    #[On('bill-saved')]
    public function refreshBills(): void {}

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['belum', 'lunas', 'semua'], true) ? $filter : 'belum';
    }

    public function openCreate(): void
    {
        $this->dispatch('bill-form-open');
    }

    public function openEdit(int $billId): void
    {
        $this->ownedBills()->findOrFail($billId);
        $this->dispatch('bill-form-open', billId: $billId);
    }

    public function togglePaid(int $billId, BillService $service): void
    {
        $bill = $this->ownedBills()->findOrFail($billId);

        if ($bill->isPaid()) {
            $service->markUnpaid($bill);
            $this->notice = 'Tagihan "'.$bill->title.'" dikembalikan ke belum lunas.';

            return;
        }

        $result = $service->markPaid($bill);
        $parts = ['Tagihan "'.$bill->title.'" ditandai lunas.'];

        if ($result['expense']) {
            $parts[] = 'Dicatat sebagai pengeluaran '.IndonesianText::formatRupiah($result['expense']->amount).'.';
        }

        if ($result['next']) {
            $parts[] = 'Tagihan bulan depan dibuat otomatis (jatuh tempo '.$result['next']->due_date->translatedFormat('d M Y').').';
        }

        $this->notice = implode(' ', $parts);
    }

    public function delete(int $billId): void
    {
        $this->ownedBills()->findOrFail($billId)->delete();
        $this->notice = null;
    }

    public function render(): View
    {
        $all = auth()->check() ? $this->ownedBills()->get() : collect();

        $unpaid = $all->where('status', 'unpaid');

        $bills = match ($this->filter) {
            'lunas' => $all->where('status', 'paid')->sortByDesc('paid_at'),
            'semua' => $all->sortBy([['status', 'desc'], ['due_date', 'asc']]),
            default => $unpaid->sortBy('due_date'),
        };

        return view('livewire.bills.bill-list', [
            'bills' => $bills->values(),
            'unpaidTotal' => (int) $unpaid->sum('amount'),
            'unpaidCount' => $unpaid->count(),
            'overdueCount' => $unpaid->filter(fn (Bill $bill): bool => $bill->isOverdue())->count(),
            'dueSoonCount' => $unpaid->filter(fn (Bill $bill): bool => ! $bill->isOverdue() && $bill->daysUntilDue() <= 7)->count(),
            'paidThisMonth' => (int) $all->where('status', 'paid')
                ->filter(fn (Bill $bill): bool => $bill->paid_at && $bill->paid_at->isSameMonth(now()))
                ->sum('amount'),
        ]);
    }

    private function ownedBills(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Bill::query()->where('user_id', auth()->id());
    }
}
