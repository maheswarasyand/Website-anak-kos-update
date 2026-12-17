<?php

namespace App\Notifications;

use App\Models\Bill;
use App\Support\IndonesianText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class BillsDueNotification extends Notification
{
    /**
     * @param  Collection<int, Bill>  $bills
     */
    public function __construct(private Collection $bills) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $overdue = $this->bills->filter(fn ($bill): bool => $bill->isOverdue())->count();

        $mail = (new MailMessage)
            ->subject($overdue > 0 ? 'Ada tagihan yang terlambat di SmartKos' : 'Pengingat tagihan di SmartKos')
            ->greeting('Halo, '.($notifiable->name ?? 'teman kos').'!')
            ->line('Ini tagihanmu yang perlu segera dibayar:');

        foreach ($this->bills as $bill) {
            $mail->line('- '.$bill->title.' '.IndonesianText::formatRupiah($bill->amount).' ('.mb_strtolower($bill->due_label).')');
        }

        return $mail
            ->action('Buka Tagihan', route('bills.index'))
            ->line('Setelah dibayar, tandai lunas di aplikasi supaya pengeluaranmu otomatis tercatat.');
    }
}
