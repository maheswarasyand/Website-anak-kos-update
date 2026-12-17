<?php

namespace App\Support\Report;

use App\Support\IndonesianText;

/**
 * Menggambar laporan keuangan bulanan menjadi PDF A4.
 */
class ReportPdf
{
    private const NAVY = [11, 58, 130];

    private const BLUE = [21, 83, 184];

    private const CYAN = [10, 159, 220];

    private const GREEN = [31, 169, 113];

    private const ORANGE = [245, 158, 11];

    private const ROSE = [225, 29, 72];

    private const INK = [15, 23, 42];

    private const MUTED = [71, 85, 105];

    private const FAINT = [148, 163, 184];

    private const LINE = [226, 232, 240];

    private const SOFT = [245, 248, 253];

    private const WHITE = [255, 255, 255];

    private const PALETTE = [self::BLUE, self::CYAN, self::GREEN, self::ORANGE, [244, 63, 94], [15, 118, 110], [100, 116, 139], [139, 92, 246]];

    private const LEFT = 40.0;

    private const RIGHT = 555.0;

    private const BOTTOM = 790.0;

    private SimplePdf $pdf;

    private float $y = 0;

    /**
     * @param  array<string, mixed>  $r  hasil FinanceReport::build()
     */
    public function render(array $r): string
    {
        $this->pdf = new SimplePdf;
        $this->pdf->setTitle('Laporan Keuangan '.$r['period_label']);
        $this->pdf->setFooter(function (SimplePdf $pdf, int $page, int $total) use ($r): void {
            $pdf->line(self::LEFT, 806, self::RIGHT, 806, self::LINE);
            $pdf->text(self::LEFT, 822, 'Dibuat dengan SmartKos - '.$r['generated_at']->translatedFormat('d M Y H:i'), 8, false, self::FAINT);
            $pdf->text(self::RIGHT, 822, "Halaman {$page} dari {$total}", 8, false, self::FAINT, 'right');
        });

        $this->pdf->addPage();
        $this->header($r);
        $this->summaryBoxes($r);
        $this->facts($r);
        $this->categories($r);
        $this->dailyChart($r);
        $this->bills($r);
        $this->expenseTable($r);

        return $this->pdf->output();
    }

    /** @param array<string, mixed> $r */
    private function header(array $r): void
    {
        $this->pdf->rect(0, 0, SimplePdf::WIDTH, 92, self::NAVY);
        $third = SimplePdf::WIDTH / 3;
        $this->pdf->rect(0, 92, $third, 4, self::CYAN);
        $this->pdf->rect($third, 92, $third, 4, self::BLUE);
        $this->pdf->rect($third * 2, 92, $third, 4, self::GREEN);

        $this->pdf->text(self::LEFT, 46, 'Laporan Keuangan', 24, true, self::WHITE);
        $this->pdf->text(self::LEFT, 68, 'Periode '.$r['period_label'].'  -  '.$r['user_name'], 11, false, [203, 225, 255]);
        $this->pdf->text(self::RIGHT, 46, 'SmartKos', 14, true, self::WHITE, 'right');
        $this->pdf->text(self::RIGHT, 63, 'Teman anak kos', 9, false, [186, 213, 255], 'right');

        $this->y = 122;
    }

    /** @param array<string, mixed> $r */
    private function summaryBoxes(array $r): void
    {
        $remaining = $r['remaining'];
        $boxes = [
            ['Anggaran', $r['has_budget'] ? $this->rp($r['budget_total']) : 'Belum diatur', self::BLUE],
            ['Pengeluaran', $this->rp($r['total_spent']), self::NAVY],
            ['Sisa anggaran', $remaining === null ? '-' : $this->rp($remaining), $remaining !== null && $remaining < 0 ? self::ROSE : self::GREEN],
            ['Terpakai', $r['percent_used'] === null ? '-' : $r['percent_used'].'%', self::CYAN],
        ];

        $gap = 10.0;
        $width = (self::RIGHT - self::LEFT - $gap * 3) / 4;

        foreach ($boxes as $i => [$label, $value, $accent]) {
            $x = self::LEFT + $i * ($width + $gap);
            $this->pdf->rect($x, $this->y, $width, 64, self::SOFT);
            $this->pdf->rect($x, $this->y, $width, 3.5, $accent);
            $this->pdf->text($x + 10, $this->y + 23, $label, 8.5, false, self::MUTED);
            $this->pdf->text($x + 10, $this->y + 46, $this->pdf->fit($value, 13, $width - 20, true), 13, true, self::INK);
        }

        $this->y += 64 + 26;
    }

    /** @param array<string, mixed> $r */
    private function facts(array $r): void
    {
        $this->section('Ringkasan');

        $busiest = $r['busiest_day'];
        $change = $r['change_percent'];
        $changeText = $change === null
            ? 'Tidak ada data bulan lalu'
            : ($change >= 0 ? 'Naik ' : 'Turun ').number_format(abs($change), 1, ',', '.').'% dari bulan lalu';

        $rows = [
            ['Jumlah transaksi', (string) $r['transaction_count']],
            ['Rata-rata per hari', $this->rp($r['daily_average'])],
            ['Hari terboros', $busiest ? $busiest['date']->translatedFormat('d M').' ('.$this->rp($busiest['amount']).')' : '-'],
            ['Dibanding bulan lalu', $changeText],
            ['Target tabungan', $r['saving_target'] ? $this->rp($r['saving_target']) : '-'],
            ['Tagihan belum lunas', $this->rp($r['bills_unpaid_total'])],
        ];

        foreach (array_chunk($rows, 2) as $pair) {
            foreach ($pair as $col => [$label, $value]) {
                $x = $col === 0 ? self::LEFT : 310;
                $this->pdf->text($x, $this->y + 10, $label, 9, false, self::MUTED);
                $this->pdf->text($x + 112, $this->y + 10, $this->pdf->fit($value, 9, 140, true), 9, true, self::INK);
            }
            $this->y += 20;
        }

        $this->y += 12;
    }

    /** @param array<string, mixed> $r */
    private function categories(array $r): void
    {
        $categories = $r['categories'];
        $this->ensure(60);
        $this->section('Pengeluaran per kategori');

        if ($categories === []) {
            $this->pdf->text(self::LEFT, $this->y + 10, 'Belum ada pengeluaran pada bulan ini.', 9, false, self::MUTED);
            $this->y += 34;

            return;
        }

        $shown = array_slice($categories, 0, 8);
        $rest = array_slice($categories, 8);

        if ($rest !== []) {
            $amount = array_sum(array_column($rest, 'amount'));
            $shown[] = ['name' => 'Lainnya ('.count($rest).' kategori)', 'amount' => $amount, 'percent' => round(array_sum(array_column($rest, 'percent')), 1), 'count' => array_sum(array_column($rest, 'count'))];
        }

        $barWidth = self::RIGHT - self::LEFT;

        foreach ($shown as $i => $row) {
            $this->ensure(30);
            $color = self::PALETTE[$i % count(self::PALETTE)];
            $this->pdf->rect(self::LEFT, $this->y + 3, 7, 7, $color);
            $this->pdf->text(self::LEFT + 14, $this->y + 10, $this->pdf->fit($row['name'], 9.5, 250, true), 9.5, true, self::INK);
            $this->pdf->text(self::RIGHT, $this->y + 10, $this->rp($row['amount']).'  ('.number_format($row['percent'], 1, ',', '.').'%)', 9.5, false, self::MUTED, 'right');
            $this->pdf->rect(self::LEFT, $this->y + 16, $barWidth, 5, self::LINE);
            $this->pdf->rect(self::LEFT, $this->y + 16, max(2, $barWidth * min(100, $row['percent']) / 100), 5, $color);
            $this->y += 30;
        }

        $this->y += 8;
    }

    /** @param array<string, mixed> $r */
    private function dailyChart(array $r): void
    {
        $daily = $r['daily'];
        $max = max(1.0, ...array_column($daily, 'value'));

        $this->ensure(120);
        $this->section('Pengeluaran harian');

        $top = $this->y + 6;
        $height = 70.0;
        $count = count($daily);
        $slot = (self::RIGHT - self::LEFT) / $count;

        foreach ($daily as $i => $day) {
            $barHeight = $day['value'] > 0 ? max(2.0, $height * $day['value'] / $max) : 0.8;
            $isPeak = $day['value'] > 0 && $day['value'] === $max;
            $this->pdf->rect(self::LEFT + $i * $slot + 1, $top + $height - $barHeight, max(1, $slot - 2), $barHeight, $isPeak ? self::CYAN : ($day['value'] > 0 ? self::BLUE : self::LINE));

            if (($i + 1) === 1 || ($i + 1) % 5 === 0 || ($i + 1) === $count) {
                $this->pdf->text(self::LEFT + $i * $slot + $slot / 2, $top + $height + 11, $day['label'], 7, false, self::FAINT, 'center');
            }
        }

        $this->pdf->line(self::LEFT, $top + $height, self::RIGHT, $top + $height, self::LINE);
        $this->y = $top + $height + 30;
    }

    /** @param array<string, mixed> $r */
    private function bills(array $r): void
    {
        if ($r['bills'] === []) {
            return;
        }

        $this->ensure(80);
        $this->section('Tagihan bulan ini');

        foreach ($r['bills'] as $i => $bill) {
            $this->ensure(22);

            if ($i % 2 === 0) {
                $this->pdf->rect(self::LEFT, $this->y - 2, self::RIGHT - self::LEFT, 18, self::SOFT);
            }

            $color = match ($bill['status']) {
                'Lunas' => self::GREEN,
                'Terlambat' => self::ROSE,
                default => self::ORANGE,
            };

            $this->pdf->text(self::LEFT + 6, $this->y + 10, $this->pdf->fit($bill['title'], 9, 190), 9, false, self::INK);
            $this->pdf->text(240, $this->y + 10, $this->pdf->fit($bill['category'], 9, 90), 9, false, self::MUTED);
            $this->pdf->text(335, $this->y + 10, $bill['due_date']->translatedFormat('d M Y'), 9, false, self::MUTED);
            $this->pdf->text(470, $this->y + 10, $this->rp($bill['amount']), 9, true, self::INK, 'right');
            $this->pdf->text(self::RIGHT - 6, $this->y + 10, $bill['status'], 9, true, $color, 'right');
            $this->y += 18;
        }

        $this->y += 18;
    }

    /** @param array<string, mixed> $r */
    private function expenseTable(array $r): void
    {
        $this->ensure(70);
        $this->section('Rincian pengeluaran');

        if ($r['expenses'] === []) {
            $this->pdf->text(self::LEFT, $this->y + 10, 'Belum ada pengeluaran pada bulan ini.', 9, false, self::MUTED);

            return;
        }

        $this->tableHeader();

        foreach ($r['expenses'] as $i => $expense) {
            if ($this->y > self::BOTTOM - 20) {
                $this->pdf->addPage();
                $this->y = 50;
                $this->pdf->text(self::LEFT, $this->y, 'Rincian pengeluaran (lanjutan)', 11, true, self::NAVY);
                $this->y += 16;
                $this->tableHeader();
            }

            if ($i % 2 === 0) {
                $this->pdf->rect(self::LEFT, $this->y - 2, self::RIGHT - self::LEFT, 17, self::SOFT);
            }

            $this->pdf->text(self::LEFT + 6, $this->y + 9.5, $expense['date']->translatedFormat('d M Y'), 8.5, false, self::MUTED);
            $this->pdf->text(118, $this->y + 9.5, $this->pdf->fit($expense['category'], 8.5, 90), 8.5, false, self::MUTED);
            $this->pdf->text(212, $this->y + 9.5, $this->pdf->fit($expense['description'], 8.5, 250), 8.5, false, self::INK);
            $this->pdf->text(self::RIGHT - 6, $this->y + 9.5, $this->rp($expense['amount']), 8.5, true, self::INK, 'right');
            $this->y += 17;
        }

        $this->ensure(30);
        $this->pdf->line(self::LEFT, $this->y + 2, self::RIGHT, $this->y + 2, self::NAVY, 1);
        $this->pdf->text(212, $this->y + 18, 'Total pengeluaran', 10, true, self::NAVY);
        $this->pdf->text(self::RIGHT - 6, $this->y + 18, $this->rp($r['total_spent']), 10, true, self::NAVY, 'right');
        $this->y += 30;
    }

    private function tableHeader(): void
    {
        $this->pdf->rect(self::LEFT, $this->y - 2, self::RIGHT - self::LEFT, 18, self::NAVY);
        $this->pdf->text(self::LEFT + 6, $this->y + 10, 'Tanggal', 8.5, true, self::WHITE);
        $this->pdf->text(118, $this->y + 10, 'Kategori', 8.5, true, self::WHITE);
        $this->pdf->text(212, $this->y + 10, 'Keterangan', 8.5, true, self::WHITE);
        $this->pdf->text(self::RIGHT - 6, $this->y + 10, 'Jumlah', 8.5, true, self::WHITE, 'right');
        $this->y += 20;
    }

    private function section(string $title): void
    {
        $this->pdf->text(self::LEFT, $this->y + 10, $title, 12, true, self::NAVY);
        $this->pdf->line(self::LEFT, $this->y + 17, self::RIGHT, $this->y + 17, self::LINE, 0.8);
        $this->pdf->rect(self::LEFT, $this->y + 16, 36, 2, self::CYAN);
        $this->y += 30;
    }

    private function ensure(float $height): void
    {
        if ($this->y + $height > self::BOTTOM) {
            $this->pdf->addPage();
            $this->y = 50;
        }
    }

    private function rp(float|int|null $amount): string
    {
        return IndonesianText::formatRupiah($amount ?? 0);
    }
}
