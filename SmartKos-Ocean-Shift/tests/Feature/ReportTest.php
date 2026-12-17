<?php

namespace Tests\Feature;

use App\Livewire\Reports\ReportView;
use App\Models\Bill;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\User;
use App\Services\FinanceReport;
use App\Support\Report\ReportPdf;
use App\Support\Report\ReportXlsx;
use Carbon\Carbon;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function expense(User $user, Budget $budget, string $category, float $amount, string $date, string $description = ''): void
    {
        $expense = new Expense;
        $expense->forceFill([
            'user_id' => $user->id, 'budget_id' => $budget->id, 'category' => $category,
            'description' => $description, 'amount' => $amount, 'expense_date' => $date,
        ])->save();
    }

    private function seedMonth(User $user): Budget
    {
        Carbon::setTestNow('2026-10-20 12:00:00');
        $budget = Budget::query()->create(['user_id' => $user->id, 'month' => 10, 'year' => 2026, 'total_budget' => 2000000, 'saving_target' => 300000]);

        $this->expense($user, $budget, 'Makan', 30000, '2026-10-02', 'Makan siang');
        $this->expense($user, $budget, 'Makan', 20000, '2026-10-02', 'Sarapan');
        $this->expense($user, $budget, 'Kos', 1000000, '2026-10-05', 'Sewa kos');
        $this->expense($user, $budget, 'Transportasi', 50000, '2026-10-10', 'Ojek (kampus)');
        $this->expense($user, $budget, 'Makan', 100000, '2026-09-15', 'Bulan lalu');
        $other = User::factory()->create();
        $otherBudget = Budget::query()->create(['user_id' => $other->id, 'month' => 10, 'year' => 2026, 'total_budget' => 1000000, 'saving_target' => 0]);
        $this->expense($other, $otherBudget, 'Makan', 999999, '2026-10-03', 'Milik orang lain');

        Bill::query()->create(['user_id' => $user->id, 'title' => 'Wifi', 'category' => 'Internet', 'amount' => 250000, 'due_date' => '2026-10-25', 'status' => 'unpaid']);

        return $budget;
    }

    public function test_report_numbers_are_correct_and_private_to_the_user(): void
    {
        $user = User::factory()->create();
        $this->seedMonth($user);

        $report = app(FinanceReport::class)->build($user, 10, 2026);

        $this->assertSame(1100000.0, $report['total_spent']);
        $this->assertSame(4, $report['transaction_count']);
        $this->assertSame(900000.0, $report['remaining']);
        $this->assertSame(55, $report['percent_used']);
        $this->assertSame('Kos', $report['categories'][0]['name']);
        $this->assertSame(90.9, $report['categories'][0]['percent']);
        $this->assertCount(31, $report['daily']);
        $this->assertSame(1000000.0, $report['daily'][4]['value']);
        $this->assertSame('2026-10-05', $report['busiest_day']['date']->toDateString());
        $this->assertSame(100000.0, $report['previous_total']);
        $this->assertSame(1000.0, $report['change_percent']);
        $this->assertSame(250000.0, $report['bills_unpaid_total']);
        $this->assertSame(55000.0, round($report['daily_average']));
        $this->assertNotContains('Milik orang lain', array_column($report['expenses'], 'description'));
    }

    public function test_report_works_for_an_empty_month_without_a_budget(): void
    {
        $user = User::factory()->create();

        $report = app(FinanceReport::class)->build($user, 1, 2026);

        $this->assertFalse($report['has_budget']);
        $this->assertSame(0.0, $report['total_spent']);
        $this->assertNull($report['remaining']);
        $this->assertSame([], $report['categories']);

        $this->assertStringStartsWith('%PDF-1.4', (new ReportPdf)->render($report));
        $this->assertStringStartsWith('PK', (new ReportXlsx)->render($report));
    }

    public function test_pdf_is_structurally_valid_and_paginates_long_reports(): void
    {
        $user = User::factory()->create();
        $budget = $this->seedMonth($user);

        for ($i = 0; $i < 90; $i++) {
            $this->expense($user, $budget, 'Makan', 10000 + $i, '2026-10-'.str_pad((string) (($i % 28) + 1), 2, '0', STR_PAD_LEFT), 'Jajan nomor '.$i.' dengan keterangan yang cukup panjang untuk dipotong otomatis supaya tidak keluar dari kolom');
        }

        $pdf = (new ReportPdf)->render(app(FinanceReport::class)->build($user, 10, 2026));

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith('%%EOF', $pdf);
        preg_match('/startxref\n(\d+)\n%%EOF$/', $pdf, $match);
        $this->assertSame('xref', substr($pdf, (int) $match[1], 4), 'Offset xref harus menunjuk tabel xref.');
        preg_match('/\/Count (\d+)/', $pdf, $count);
        $this->assertGreaterThanOrEqual(3, (int) $count[1]);

        // Setiap objek harus berada tepat di offset yang tercatat.
        preg_match_all('/(\d{10}) 00000 n /', $pdf, $offsets);
        foreach ($offsets[1] as $i => $offset) {
            $this->assertStringStartsWith(($i + 1).' 0 obj', substr($pdf, (int) $offset, 12));
        }
    }

    public function test_xlsx_is_a_valid_workbook_with_all_sheets(): void
    {
        $user = User::factory()->create();
        $this->seedMonth($user);

        $bytes = (new ReportXlsx)->render(app(FinanceReport::class)->build($user, 10, 2026));
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, $bytes);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));

        foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/styles.xml', 'xl/worksheets/sheet1.xml', 'xl/worksheets/sheet5.xml'] as $part) {
            $xml = $zip->getFromName($part);
            $this->assertNotFalse($xml, "Bagian {$part} tidak ada.");

            $dom = new DOMDocument;
            $this->assertTrue($dom->loadXML($xml), "Bagian {$part} bukan XML yang valid.");
        }

        $workbook = $zip->getFromName('xl/workbook.xml');
        foreach (['Ringkasan', 'Per Kategori', 'Pengeluaran', 'Harian', 'Tagihan'] as $sheet) {
            $this->assertStringContainsString('name="'.$sheet.'"', $workbook);
        }

        $expenses = $zip->getFromName('xl/worksheets/sheet3.xml');
        $this->assertStringContainsString('Ojek (kampus)', $expenses);
        $this->assertStringNotContainsString('Milik orang lain', $expenses);
        $zip->close();
        @unlink($path);
    }

    public function test_download_endpoints_return_files_for_the_signed_in_user_only(): void
    {
        $user = User::factory()->create();
        $this->seedMonth($user);

        $this->get(route('reports.download', ['format' => 'pdf']))->assertRedirect(route('login'));

        $this->actingAs($user);

        $pdf = $this->get(route('reports.download', ['format' => 'pdf', 'bulan' => 10, 'tahun' => 2026]));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('laporan-keuangan-2026-10.pdf', $pdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $xlsx = $this->get(route('reports.download', ['format' => 'xlsx', 'bulan' => 10, 'tahun' => 2026]));
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', $xlsx->headers->get('Content-Type'));
        $this->assertStringStartsWith('PK', $xlsx->getContent());

        // Bulan dan tahun yang ngawur dipaksa ke rentang aman, bukan error.
        $this->get(route('reports.download', ['format' => 'pdf', 'bulan' => 99, 'tahun' => 1]))->assertOk();
        $this->get('/laporan/unduh/docx')->assertNotFound();
    }

    public function test_report_page_shows_summary_categories_and_navigates_between_months(): void
    {
        $user = User::factory()->create();
        $this->seedMonth($user);
        $this->actingAs($user);

        $this->get(route('reports.index', ['bulan' => 10, 'tahun' => 2026]))->assertOk()->assertSee('Laporan keuangan');

        Livewire::withQueryParams(['bulan' => 10, 'tahun' => 2026])
            ->test(ReportView::class)
            ->assertSee('Oktober 2026')
            ->assertSee('Rp 1.100.000')
            ->assertSee('Per kategori')
            ->assertSee('Sewa kos')
            ->assertSee('Unduh PDF')
            ->assertSee('Unduh Excel')
            ->call('previousMonth')
            ->assertSet('month', 9)
            ->assertSee('September 2026')
            ->assertSee('Bulan lalu')
            ->call('nextMonth')
            ->assertSet('month', 10)
            ->call('nextMonth')
            ->assertSet('month', 10);
    }
}
