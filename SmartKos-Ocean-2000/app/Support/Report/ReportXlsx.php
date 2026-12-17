<?php

namespace App\Support\Report;

use Carbon\Carbon;

/**
 * Menyusun laporan keuangan bulanan menjadi berkas Excel dengan beberapa lembar kerja.
 */
class ReportXlsx
{
    /**
     * @param  array<string, mixed>  $r  hasil FinanceReport::build()
     */
    public function render(array $r): string
    {
        $xlsx = new SimpleXlsx;

        $busiest = $r['busiest_day'];
        $summary = [
            [['v' => 'Laporan Keuangan SmartKos', 's' => 'title']],
            ['Periode', $r['period_label']],
            ['Pengguna', $r['user_name']],
            ['Dibuat', $r['generated_at']->translatedFormat('d M Y H:i')],
            [],
            [['v' => 'Ringkasan', 's' => 'header'], ['v' => '', 's' => 'header']],
            ['Anggaran bulan ini', ['v' => $r['budget_total'], 's' => 'money']],
            ['Total pengeluaran', ['v' => $r['total_spent'], 's' => 'money_bold']],
            ['Sisa anggaran', ['v' => $r['remaining'], 's' => 'money']],
            ['Persen terpakai', ['v' => $r['percent_used'] === null ? null : (float) $r['percent_used'], 's' => 'percent']],
            ['Target tabungan', ['v' => $r['saving_target'], 's' => 'money']],
            ['Jumlah transaksi', $r['transaction_count']],
            ['Rata-rata per hari', ['v' => $r['daily_average'], 's' => 'money']],
            ['Hari terboros', $busiest ? $busiest['date']->translatedFormat('d M Y').' ('.number_format($busiest['amount'], 0, ',', '.').')' : '-'],
            ['Pengeluaran bulan lalu', ['v' => $r['previous_total'], 's' => 'money']],
            ['Perubahan dari bulan lalu', ['v' => $r['change_percent'], 's' => 'percent']],
            ['Tagihan belum lunas', ['v' => $r['bills_unpaid_total'], 's' => 'money']],
        ];
        $xlsx->addSheet('Ringkasan', $summary, [28, 30]);

        $categoryRows = [$this->header(['Kategori', 'Jumlah', 'Persen', 'Transaksi'])];
        foreach ($r['categories'] as $category) {
            $categoryRows[] = [$category['name'], ['v' => $category['amount'], 's' => 'money'], ['v' => $category['percent'], 's' => 'percent'], $category['count']];
        }
        $categoryRows[] = [['v' => 'Total', 's' => 'bold'], ['v' => $r['total_spent'], 's' => 'money_bold'], ['v' => $r['categories'] === [] ? null : 100.0, 's' => 'percent'], ['v' => $r['transaction_count'], 's' => 'bold']];
        $xlsx->addSheet('Per Kategori', $categoryRows, [26, 18, 12, 12], true);

        $expenseRows = [$this->header(['Tanggal', 'Kategori', 'Keterangan', 'Jumlah'])];
        foreach ($r['expenses'] as $expense) {
            $expenseRows[] = [['v' => $expense['date'], 's' => 'date'], $expense['category'], $expense['description'], ['v' => $expense['amount'], 's' => 'money']];
        }
        $expenseRows[] = [['v' => 'Total', 's' => 'bold'], '', '', ['v' => $r['total_spent'], 's' => 'money_bold']];
        $xlsx->addSheet('Pengeluaran', $expenseRows, [14, 20, 44, 18], true);

        $dailyRows = [$this->header(['Tanggal', 'Jumlah'])];
        foreach ($r['daily'] as $day) {
            $dailyRows[] = [['v' => Carbon::create($r['year'], $r['month'], (int) $day['label']), 's' => 'date'], ['v' => $day['value'], 's' => 'money']];
        }
        $xlsx->addSheet('Harian', $dailyRows, [14, 18], true);

        $billRows = [$this->header(['Tagihan', 'Kategori', 'Jatuh tempo', 'Jumlah', 'Status'])];
        foreach ($r['bills'] as $bill) {
            $billRows[] = [$bill['title'], $bill['category'], ['v' => $bill['due_date'], 's' => 'date'], ['v' => $bill['amount'], 's' => 'money'], $bill['status']];
        }
        $xlsx->addSheet('Tagihan', $billRows, [28, 18, 14, 18, 14], true);

        return $xlsx->output();
    }

    /**
     * @param  array<int, string>  $labels
     * @return array<int, array{v: string, s: string}>
     */
    private function header(array $labels): array
    {
        return array_map(fn (string $label): array => ['v' => $label, 's' => 'header'], $labels);
    }
}
