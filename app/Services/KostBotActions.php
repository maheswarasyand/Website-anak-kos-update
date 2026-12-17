<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use App\Support\IndonesianText;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Perintah yang bisa dijalankan KostBot lewat chat, misalnya:
 *  - "catat pengeluaran makan siang 25rb"
 *  - "tambah tugas kumpulkan laporan besok jam 8 malam"
 *  - "ingatkan aku bayar kos tgl 5"
 * Mengembalikan balasan teks, atau null jika pesan bukan perintah.
 */
class KostBotActions
{
    public const HELP = 'Aku juga bisa mencatat langsung dari chat. Coba: "catat pengeluaran makan siang 25rb", "tambah tugas kumpulkan laporan besok", "ingatkan aku bayar kos tgl 5", "catat tagihan listrik 150rb tgl 20 rutin", atau "buat menu mingguan 300rb".';

    private const CATEGORIES = [
        'Makan' => ['makan', 'sarapan', 'minum', 'kopi', 'bakso', 'nasi', 'ayam', 'mie', 'jajan', 'warteg', 'gofood', 'galon', 'snack'],
        'Transportasi' => ['ojek', 'grab', 'gojek', 'bensin', 'parkir', 'angkot', 'bus', 'krl', 'tol', 'transjakarta', 'busway'],
        'Kos' => ['kos', 'sewa', 'kontrakan'],
        'Tagihan' => ['listrik', 'pulsa', 'wifi', 'internet', 'token', 'tagihan', 'paket data'],
        'Hiburan' => ['nonton', 'bioskop', 'game', 'netflix', 'spotify', 'karaoke'],
        'Kesehatan' => ['obat', 'dokter', 'vitamin', 'klinik', 'apotek'],
        'Belanja' => ['belanja', 'beli', 'baju', 'sabun', 'shampo', 'skincare'],
    ];

    public function handle(User $user, string $text): ?string
    {
        $text = trim($text);
        // Questions and quoted examples must not trigger writes.
        if (str_ends_with($text, '?')) return null;
        $lead = '(?:tolong\s+)?';
        if (preg_match('/^'.$lead.'(?:buat|susun|isi|lunasi|bayar|catat|tambah(?:kan)?|input|masukkan|ingatkan|ingetin)\b/iu', $text)) {
            if (preg_match('/\b(?:tgl|tanggal)\.?\s*(\d+)\b/iu', $text, $date) && ((int) $date[1] < 1 || (int) $date[1] > 31)) return 'Tanggal tidak valid. Gunakan tanggal 1–31.';
            if (preg_match('/\b(?:jam|pukul)\s*(\d+)(?:[.:](\d+))?/iu', $text, $time) && ((int) $time[1] > 23 || (int) ($time[2] ?? 0) > 59)) return 'Jam tidak valid. Gunakan format seperti 08:30 atau 20:00.';
        }

        if (preg_match('/^'.$lead.'(?:buat|susun|isi)(?:kan)?\s+menu\s+(?:mingguan|minggu ini)(?:\s+(.+))?$/iu', $text, $match)) {
            return $this->planWeek($user, $match[1] ?? '');
        }

        if (preg_match('/^'.$lead.'(?:lunasi|tandai lunas)\s+tagihan\s+(.+)$/iu', $text, $match)
            || preg_match('/^tagihan\s+(.+?)\s+(?:sudah\s+)?(?:lunas|dibayar)$/iu', $text, $match)) {
            return $this->payBill($user, $match[1]);
        }

        if (preg_match('/^'.$lead.'(?:catat|tambah(?:kan)?|input|masukkan|buat)\s+tagihan\s+(.+)$/iu', $text, $match)) {
            return $this->addBill($user, $match[1]);
        }

        if (preg_match('/^'.$lead.'(?:catat|tambah(?:kan)?|input|masukkan|buat)\s+pengeluaran\s+(.+)$/iu', $text, $match)) {
            return $this->addExpense($user, $match[1]);
        }

        if (preg_match('/^'.$lead.'(?:catat|tambah(?:kan)?|input|masukkan|buat)\s+tugas\s+(.+)$/iu', $text, $match)) {
            return $this->addTask($user, $match[1]);
        }

        if (preg_match('/^'.$lead.'(?:ingatkan|ingetin)\s+(?:aku|saya|gue|gw)?\s*(.+)$/iu', $text, $match)
            || preg_match('/^'.$lead.'(?:catat|tambah(?:kan)?|buat|input)\s+pengingat\s+(.+)$/iu', $text, $match)) {
            return $this->addReminder($user, $match[1]);
        }

        return null;
    }

    private function planWeek(User $user, string $rest): string
    {
        $amount = IndonesianText::parseAmount($rest);
        if (trim($rest) !== '' && ($amount === null || $amount < 10000 || $amount > 1000000000)) return 'Sebutkan anggaran mingguan yang valid, misalnya 300rb.';
        $budget = $amount ?? 300000;
        $planner = app(MealPlanner::class);
        $start = $planner->weekStart();

        $result = $planner->autoFill($user, $start, $budget);

        if ($result['no_recipes']) {
            return 'Belum ada resep di aplikasi, jadi menu belum bisa disusun. Minta admin menambahkan resep dulu.';
        }

        if ($result['filled'] === 0) {
            return 'Menu minggu ini sudah terisi penuh. Buka menu Menu Mingguan untuk mengubahnya atau memilih "Susun ulang".';
        }

        return 'Menu minggu ini terisi '.$result['filled'].' slot, estimasi '.IndonesianText::formatRupiah($result['total']).' dari anggaran '.IndonesianText::formatRupiah($budget).'.'
            .($result['over_budget'] ? ' Sedikit melebihi anggaran karena resep yang ada cukup mahal.' : '')
            .' Buka menu Menu Mingguan untuk menyesuaikan dan membuat daftar belanjanya.';
    }

    private function addBill(User $user, string $rest): string
    {
        $amount = IndonesianText::parseAmount($rest);

        if ($amount === null || $amount <= 0) {
            return 'Nominal tagihannya belum terbaca. Contoh: "catat tagihan listrik 150rb tgl 20 rutin".';
        }

        if ($amount > 1000000000) {
            return 'Nominal tagihan maksimal Rp 1.000.000.000. Coba periksa jumlahnya.';
        }

        $recurring = (bool) preg_match('/\b(?:rutin|bulanan|tiap bulan|setiap bulan)\b/iu', $rest);
        $dueAt = IndonesianText::parseDateTime($rest, now(), 0);
        $assumed = $dueAt === null;
        $due = ($dueAt ?? now()->addDays(7))->startOfDay();

        $title = (string) preg_replace('/\b(?:rutin|bulanan|tiap bulan|setiap bulan|jatuh tempo)\b/iu', ' ', $rest);
        $title = IndonesianText::stripDateWords(IndonesianText::stripAmount($title));

        if ($title === '') {
            return 'Tagihan apa? Contoh: "catat tagihan listrik 150rb tgl 20 rutin".';
        }

        Bill::query()->create([
            'user_id' => $user->id,
            'title' => Str::limit(Str::ucfirst($title), 150, ''),
            'category' => $this->guessBillCategory($title),
            'amount' => $amount,
            'due_date' => $due,
            'due_day' => $due->day,
            'status' => 'unpaid',
            'is_recurring' => $recurring,
        ]);

        return 'Tagihan "'.Str::ucfirst($title).'" '.IndonesianText::formatRupiah($amount).' dicatat, jatuh tempo '.$due->translatedFormat('d M Y').'.'
            .($recurring ? ' Tagihan ini rutin tiap bulan.' : '')
            .($assumed ? ' (Tanggalnya tidak disebut, jadi aku pakai 7 hari dari sekarang.)' : '');
    }

    private function payBill(User $user, string $name): string
    {
        $name = IndonesianText::squish($name);

        if ($name === '' || str_contains($name, '%') || str_contains($name, '_')) return 'Sebutkan nama tagihan secara lengkap.';
        $matches = Bill::query()
            ->where('user_id', $user->id)
            ->unpaid()
            ->where('title', 'like', '%'.$name.'%')
            ->orderBy('due_date')
            ->limit(3)->get();
        $bill = $matches->first();
        if ($matches->count() > 1) return 'Ada beberapa tagihan yang cocok. Buka menu Tagihan untuk memilih yang benar; belum ada perubahan.';

        if (! $bill) {
            return 'Aku tidak menemukan tagihan belum lunas bernama "'.$name.'". Cek daftarnya di menu Tagihan.';
        }

        $result = app(BillService::class)->markPaid($bill);

        return 'Tagihan pribadi "'.$bill->title.'" sudah ditandai lunas. Tidak ada uang yang ditransfer oleh KostBot.'
            .($result['expense'] ? ' Dicatat sebagai pengeluaran '.IndonesianText::formatRupiah($result['expense']->amount).'.' : '')
            .($result['next'] ? ' Tagihan bulan depan dibuat otomatis (jatuh tempo '.$result['next']->due_date->translatedFormat('d M Y').').' : '');
    }

    private function guessBillCategory(string $title): string
    {
        $text = mb_strtolower($title);

        foreach ([
            'Sewa kos' => ['kos', 'sewa', 'kontrakan'],
            'Listrik' => ['listrik', 'token', 'pln'],
            'Air' => ['air', 'pdam'],
            'Internet' => ['wifi', 'internet', 'indihome', 'paket data'],
            'Galon / Gas' => ['galon', 'gas', 'lpg'],
            'Patungan' => ['patungan', 'iuran', 'urunan'],
        ] as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    return $category;
                }
            }
        }

        return 'Lainnya';
    }

    private function addExpense(User $user, string $rest): string
    {
        $amount = IndonesianText::parseAmount($rest);

        if ($amount === null || $amount <= 0) {
            return 'Nominalnya belum terbaca. Tulis dengan jumlah, misalnya: "catat pengeluaran makan siang 25rb".';
        }

        if ($amount > 9999999999) {
            return 'Nominal pengeluaran terlalu besar. Coba periksa jumlahnya.';
        }

        $date = preg_match('/\bkemarin\b/iu', $rest) ? Carbon::yesterday() : Carbon::today();
        if (preg_match('/\b(?:besok|lusa|minggu depan|tgl|tanggal|senin|selasa|rabu|kamis|jumat|sabtu|minggu)\b/iu', $rest)) {
            return 'Untuk tanggal pengeluaran selain hari ini atau kemarin, gunakan formulir Pengeluaran agar periode dan tanggalnya tepat.';
        }
        $description = IndonesianText::stripDateWords(IndonesianText::stripAmount((string) preg_replace('/\bkemarin\b/iu', ' ', $rest)));
        $description = $description !== '' ? Str::ucfirst($description) : 'Pengeluaran';

        $budget = Budget::query()
            ->where('user_id', $user->id)
            ->where('month', $date->month)
            ->where('year', $date->year)
            ->first();

        if (! $budget) {
            return 'Belum ada anggaran untuk '.$date->translatedFormat('F Y').'. Buat dulu di menu Anggaran supaya pengeluaran bisa dicatat.';
        }

        $category = $this->guessCategory($description);

        $expense = new Expense;
        $expense->forceFill([
            'user_id' => $user->id,
            'budget_id' => $budget->id,
            'category' => $category,
            'description' => Str::limit($description, 255, ''),
            'amount' => $amount,
            'expense_date' => $date->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ])->save();

        $left = (float) $budget->total_budget - (float) $budget->expenses()->sum('amount');
        $tail = $left >= 0
            ? 'Sisa anggaran bulan ini '.IndonesianText::formatRupiah($left).'.'
            : 'Anggaran bulan ini terlampaui '.IndonesianText::formatRupiah(abs($left)).'.';

        return 'Sudah dicatat: '.$description.' '.IndonesianText::formatRupiah($amount).' (kategori '.$category.', '.$date->translatedFormat('d M').'). '.$tail;
    }

    private function addTask(User $user, string $rest): string
    {
        $due = IndonesianText::parseDateTime($rest, now(), 17);
        $title = IndonesianText::stripDateWords($rest);

        if ($title === '') {
            return 'Tugasnya apa? Contoh: "tambah tugas kumpulkan laporan besok".';
        }

        $priority = preg_match('/\b(?:penting|urgent|segera|darurat)\b/iu', $rest) ? 'high' : 'medium';

        Task::query()->create([
            'user_id' => $user->id,
            'title' => Str::limit(Str::ucfirst($title), 150, ''),
            'category' => 'Umum',
            'priority' => $priority,
            'status' => 'pending',
            'due_date' => $due,
            'is_recurring' => false,
        ]);

        return 'Tugas "'.Str::ucfirst($title).'" sudah ditambahkan'
            .($due ? ', tenggat '.$due->translatedFormat('d M Y H:i') : ' tanpa tenggat')
            .($priority === 'high' ? ', prioritas tinggi.' : '.');
    }

    private function addReminder(User $user, string $rest): string
    {
        $time = IndonesianText::parseDateTime($rest, now(), 9);
        $assumed = false;

        if ($time === null) {
            $time = now()->addDay()->setTime(9, 0);
            $assumed = true;
        }

        $title = IndonesianText::stripDateWords($rest);

        if ($title === '') {
            return 'Mau diingatkan soal apa? Contoh: "ingatkan aku bayar kos besok jam 8".';
        }

        Reminder::query()->create([
            'user_id' => $user->id,
            'title' => Str::limit(Str::ucfirst($title), 150, ''),
            'reminder_time' => $time,
            'is_completed' => false,
        ]);

        return 'Oke, aku catat pengingat "'.Str::ucfirst($title).'" untuk '.$time->translatedFormat('l, d M Y H:i').'.'
            .($assumed ? ' (Waktunya tidak disebut, jadi aku pakai besok pukul 09.00.)' : '');
    }

    private function guessCategory(string $description): string
    {
        $text = mb_strtolower($description);

        foreach (self::CATEGORIES as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    return $category;
                }
            }
        }

        return 'Lainnya';
    }
}
