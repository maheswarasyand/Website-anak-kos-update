<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\DailyDigestNotification;
use App\Services\InsightService;
use Illuminate\Console\Command;

class SendDailyDigest extends Command
{
    protected $signature = 'digest:send';

    protected $description = 'Kirim ringkasan pagi (agenda hari ini dan keuangan) ke pengguna yang mengaktifkannya.';

    public function handle(InsightService $insights): int
    {
        $sent = 0;

        User::query()->where('daily_digest', true)->each(function (User $user) use ($insights, &$sent): void {
            $plan = $insights->today($user);

            // Tidak ada agenda sama sekali: tidak perlu mengganggu.
            if ($plan['items'] === []) {
                return;
            }

            $user->notify(new DailyDigestNotification($plan, $insights->finance($user)));
            $sent++;
        });

        $this->info("Ringkasan pagi terkirim ke {$sent} pengguna.");

        return self::SUCCESS;
    }
}
