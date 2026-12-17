<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailyDigestNotification extends Notification
{
    /**
     * @param  array{headline: string, items: array<int, array{type: string, title: string, detail: string, tone: string}>}  $plan
     * @param  array<int, array{tone: string, title: string, text: string}>  $finance
     */
    public function __construct(private array $plan, private array $finance) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Ringkasan pagi SmartKos, '.now()->translatedFormat('l, d F'))
            ->greeting('Selamat pagi, '.($notifiable->name ?? 'teman kos').'!')
            ->line($this->plan['headline']);

        foreach ($this->plan['items'] as $item) {
            $mail->line('- '.$item['type'].': '.$item['title'].' ('.$item['detail'].')');
        }

        if ($this->finance !== []) {
            $mail->line('Keuanganmu: '.$this->finance[0]['title'].'. '.$this->finance[0]['text']);
        }

        return $mail
            ->action('Buka SmartKos', route('dashboard'))
            ->line('Kamu menerima email ini karena mengaktifkan ringkasan pagi. Matikan kapan saja lewat kartu Insight KostBot di dashboard.');
    }
}
