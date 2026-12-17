<?php

namespace Tests\Unit;

use App\Support\IndonesianText;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class IndonesianTextTest extends TestCase
{
    public function test_it_reads_rupiah_amounts_in_common_forms(): void
    {
        $this->assertSame(25000, IndonesianText::parseAmount('makan siang 25rb'));
        $this->assertSame(25000, IndonesianText::parseAmount('makan siang 25 ribu'));
        $this->assertSame(25000, IndonesianText::parseAmount('bakso 25k'));
        $this->assertSame(1500000, IndonesianText::parseAmount('kos maksimal 1,5jt'));
        $this->assertSame(2000000, IndonesianText::parseAmount('budget 2 juta'));
        $this->assertSame(25000, IndonesianText::parseAmount('ojek Rp25.000'));
        $this->assertSame(1200000, IndonesianText::parseAmount('sewa 1.200.000'));
        $this->assertSame(50000, IndonesianText::parseAmount('pulsa 50000'));
        $this->assertNull(IndonesianText::parseAmount('jarak 5 km dari kampus'));
        $this->assertNull(IndonesianText::parseAmount('tugas besok'));
    }

    public function test_it_strips_the_amount_from_a_title(): void
    {
        $this->assertSame('makan siang', IndonesianText::stripAmount('makan siang 25rb'));
        $this->assertSame('ojek ke kampus', IndonesianText::stripAmount('ojek ke kampus Rp25.000'));
    }

    public function test_it_reads_dates_and_times(): void
    {
        $now = Carbon::parse('2026-10-31 10:00:00'); // Sabtu

        $this->assertSame('2026-11-01 09:00', IndonesianText::parseDateTime('besok', $now)->format('Y-m-d H:i'));
        $this->assertSame('2026-11-02 09:00', IndonesianText::parseDateTime('lusa', $now)->format('Y-m-d H:i'));
        $this->assertSame('2026-11-01 20:00', IndonesianText::parseDateTime('besok jam 8 malam', $now)->format('Y-m-d H:i'));
        $this->assertSame('2026-10-31 15:30', IndonesianText::parseDateTime('hari ini jam 15.30', $now)->format('Y-m-d H:i'));
        $this->assertSame('2026-11-02 09:00', IndonesianText::parseDateTime('senin', $now)->format('Y-m-d H:i'));
        $this->assertSame('2026-11-07 09:00', IndonesianText::parseDateTime('minggu depan', $now)->format('Y-m-d H:i'));
        $this->assertSame('2026-11-05 09:00', IndonesianText::parseDateTime('tgl 5', $now)->format('Y-m-d H:i'));
        $this->assertSame('2026-10-31 14:00', IndonesianText::parseDateTime('jam 2 siang', $now)->format('Y-m-d H:i'));
        $this->assertSame('2026-11-01 07:00', IndonesianText::parseDateTime('jam 7 pagi', $now)->format('Y-m-d H:i'));
        $this->assertNull(IndonesianText::parseDateTime('kerjakan laporan', $now));
    }

    public function test_it_strips_date_words_from_a_title(): void
    {
        $this->assertSame('bayar kos', IndonesianText::stripDateWords('bayar kos besok jam 8 malam'));
        $this->assertSame('kumpulkan laporan', IndonesianText::stripDateWords('kumpulkan laporan hari ini'));
    }

    public function test_it_formats_rupiah(): void
    {
        $this->assertSame('Rp 1.250.000', IndonesianText::formatRupiah(1250000));
    }
}
