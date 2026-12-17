<?php

namespace App\Filament\Widgets;

use App\Models\Bill;
use App\Models\Expense;
use App\Models\Kos;
use App\Models\Room;
use App\Models\Task;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class KosStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Ringkasan SmartKos';

    protected function getStats(): array
    {
        $totalRooms = Room::query()->count();
        $availableRooms = Room::query()->where('status', 'tersedia')->count();
        $spentThisMonth = (float) Expense::query()
            ->whereMonth('expense_date', now()->month)
            ->whereYear('expense_date', now()->year)
            ->sum('amount');

        return [
            Stat::make('Pengguna', User::query()->count())
                ->description(User::query()->where('is_admin', true)->count().' admin')
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('primary'),
            Stat::make('Kos aktif', Kos::query()->where('is_active', true)->count())
                ->description(Kos::query()->distinct()->count('area').' daerah')
                ->descriptionIcon(Heroicon::OutlinedMapPin)
                ->color('info'),
            Stat::make('Kamar tersedia', $availableRooms.' / '.$totalRooms)
                ->description($totalRooms > 0 ? round(($availableRooms / $totalRooms) * 100).'% masih kosong' : 'Belum ada kamar')
                ->descriptionIcon(Heroicon::OutlinedCube)
                ->color('success'),
            Stat::make('Tugas belum selesai', Task::query()->where('status', '!=', 'completed')->count())
                ->description('Dari semua pengguna')
                ->descriptionIcon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color('warning'),
            Stat::make('Tagihan belum lunas', Bill::query()->unpaid()->count())
                ->description('Rp '.number_format((float) Bill::query()->unpaid()->sum('amount'), 0, ',', '.').' ('.Bill::query()->unpaid()->where('due_date', '<', now()->toDateString())->count().' terlambat)')
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color('danger'),
            Stat::make('Pengeluaran bulan ini', 'Rp '.number_format($spentThisMonth, 0, ',', '.'))
                ->description('Total dari semua pengguna')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('primary'),
        ];
    }
}
