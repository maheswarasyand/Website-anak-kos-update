<?php

namespace App\Console\Commands;

use App\Models\Bill;
use App\Models\User;
use App\Notifications\BillsDueNotification;
use App\Services\BillService;
use Illuminate\Console\Command;

class SendBillReminders extends Command
{
    protected $signature = 'bills:remind {--days=3 : Ingatkan tagihan yang jatuh tempo dalam sekian hari}';

    protected $description = 'Kirim email pengingat tagihan yang segera jatuh tempo atau terlambat (maksimal sekali sehari per tagihan).';

    public function handle(BillService $service): int
    {
        $days = max(0, (int) $this->option('days'));
        $sent = 0;

        $userIds = Bill::query()->unpaid()->dueWithin($days)->distinct()->pluck('user_id');

        foreach (User::query()->whereIn('id', $userIds)->get() as $user) {
            $bills = $service->dueSoon($user, $days)->filter(
                fn (Bill $bill): bool => $bill->last_reminded_on === null || $bill->last_reminded_on->lt(today())
            );

            if ($bills->isEmpty()) {
                continue;
            }

            $user->notify(new BillsDueNotification($bills));
            Bill::query()->whereIn('id', $bills->pluck('id'))->update(['last_reminded_on' => today()->toDateString()]);
            $sent++;
        }

        $this->info("Pengingat tagihan terkirim ke {$sent} pengguna.");

        return self::SUCCESS;
    }
}
