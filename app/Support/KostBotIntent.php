<?php

namespace App\Support;

/** Rules for clear read-only questions; unknown requests are left to the model or clarification. */
final class KostBotIntent
{
    public static function isDateFollowup(string $question): bool
    {
        return (bool) preg_match('/^(?:kalau|kalo|untuk|dan)?\s*(?:besok|lusa|hari ini)\s*[?!.]*$/iu', trim($question));
    }

    public static function previousTopic(array $previousQuestions): ?string
    {
        foreach ($previousQuestions as $question) {
            if (! self::isDateFollowup($question)) return $question;
        }
        return null;
    }

    public static function detect(string $question, ?string $previous = null): string
    {
        $q = strtolower(trim($question));
        $has = static fn (string $pattern): bool => (bool) preg_match('/(?:^|[^\pL\pN])(?:'.$pattern.')(?:$|[^\pL\pN])/iu', $q);
        if ($has('apa maksudnya|jelaskan lagi|kenapa begitu|gimana caranya|minggu depan|minggu lalu|bulan depan|bulan lalu|kemarin|tanggal\s+\d+|tgl\s+\d+')) return 'unknown';
        if ($has('terima kasih|makasih|thanks') && str_word_count($q) <= 5) return 'thanks';
        if ($has('rencana hari ini|prioritas hari ini|fokus hari ini|rencana harianku')) return 'plan';
        if ($has('analisis|evaluasi|insight|laporan|saran') && $has('keuangan\pL*|anggaran\pL*|pengeluaran\pL*|uang\pL*|budget\pL*') && !$has('resep|masak|makanan|makan|lapar|sarapan|tugas|jadwal|pengingat')) return 'finance';
        if ($has('resep|masak|makanan|makan|lapar|sarapan') && $has('ide|rekomendasi|saran|apa enaknya')) return 'recipe';
        if ($has('pengingat|reminder|ingatkan')) return 'reminder';
        if ($has('tugas|todo|deadline|tenggat')) return 'task';
        if ($has('menu mingguan|menu minggu ini|menu hari ini|menu besok|menu lusa|rencana makan')) return 'meal';
        if ($has('jadwal|agenda|kuliah')) return 'schedule';
        if ($has('sewa|hunian|bayar kos|tagihan kos|invoice kos|pembayaran kos')) return 'rental';
        if ($has('tagihan|jatuh tempo|invoice')) return 'bill';
        if ($has('daftar belanja|barang belum dibeli|belanja apa|belanjaanku') && ! $has('pengeluaran|anggaran|budget|uang')) return 'shopping';
        if ($has('anggaran\pL*|budget\pL*|saldo\pL*|pengeluaran\pL*|duit\pL*|uang\pL*|keuangan\pL*|boros')) return 'budget';
        if ($has('stok|persediaan|inventori|bahan habis')) return 'stock';
        if ($has('resep|masak|makanan|makan|lapar|sarapan')) return 'recipe';
        if ($has('hemat|irit')) return 'tips';
        if ($previous !== null && self::isDateFollowup($q)) {
            return in_array(self::detect($previous), ['schedule', 'meal'], true) ? self::detect($previous) : 'unknown';
        }
        if (preg_match('/^(?:halo(?: kostbot)?|hai(?: kostbot)?|hi|hello|selamat (?:pagi|siang|sore|malam)|bantu|help)[\s!.?]*$/iu', $q)) return 'greeting';
        return 'unknown';
    }
}
