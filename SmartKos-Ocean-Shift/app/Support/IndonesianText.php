<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Pembaca kalimat bahasa Indonesia sehari-hari: nominal uang ("25rb", "1,5jt")
 * dan waktu ("besok jam 8 malam", "senin", "tgl 5"). Tanpa API, sehingga
 * hasilnya konsisten dan bisa dites.
 */
class IndonesianText
{
    private const AMOUNT_PATTERNS = [
        '/(\d+(?:[.,]\d+)?)\s*(?:jt|juta)\b/u' => 1000000,
        '/(\d+(?:[.,]\d+)?)\s*(?:rb|ribu|k)\b/u' => 1000,
    ];

    private const DAYS = [
        'senin' => Carbon::MONDAY,
        'selasa' => Carbon::TUESDAY,
        'rabu' => Carbon::WEDNESDAY,
        'kamis' => Carbon::THURSDAY,
        'jumat' => Carbon::FRIDAY,
        "jum'at" => Carbon::FRIDAY,
        'sabtu' => Carbon::SATURDAY,
        'minggu' => Carbon::SUNDAY,
    ];

    /**
     * Mengambil nominal rupiah pertama dari kalimat, atau null.
     */
    public static function parseAmount(string $text): ?int
    {
        $text = mb_strtolower($text);

        foreach (self::AMOUNT_PATTERNS as $pattern => $multiplier) {
            if (preg_match($pattern, $text, $match)) {
                return (int) round((float) str_replace(',', '.', $match[1]) * $multiplier);
            }
        }

        if (preg_match('/rp\.?\s*(\d{1,3}(?:[.,]\d{3})+|\d+)/u', $text, $match)) {
            return (int) preg_replace('/\D/', '', $match[1]);
        }

        if (preg_match('/\b(\d{1,3}(?:\.\d{3})+)\b/u', $text, $match)) {
            return (int) str_replace('.', '', $match[1]);
        }

        if (preg_match('/\b(\d{4,})\b/u', $text, $match)) {
            return (int) $match[1];
        }

        return null;
    }

    /**
     * Membuang bagian nominal dari kalimat (untuk membersihkan judul).
     */
    public static function stripAmount(string $text): string
    {
        $patterns = [
            '/\brp\.?\s*(?:\d{1,3}(?:[.,]\d{3})+|\d+)/iu',
            '/\d+(?:[.,]\d+)?\s*(?:jt|juta|rb|ribu|k)\b/iu',
            '/\b\d{1,3}(?:\.\d{3})+\b/u',
            '/\b\d{4,}\b/u',
        ];

        return self::squish((string) preg_replace($patterns, ' ', $text, 1));
    }

    /**
     * Membaca tanggal dan jam. Mengembalikan null jika tidak ada petunjuk waktu.
     */
    public static function parseDateTime(string $text, ?Carbon $now = null, int $defaultHour = 9): ?Carbon
    {
        $now = ($now ?? Carbon::now())->copy();
        $text = mb_strtolower($text);
        $date = null;

        if (preg_match('/\bhari ini\b/u', $text)) {
            $date = $now->copy()->startOfDay();
        } elseif (preg_match('/\blusa\b/u', $text)) {
            $date = $now->copy()->addDays(2)->startOfDay();
        } elseif (preg_match('/\bbesok\b/u', $text)) {
            $date = $now->copy()->addDay()->startOfDay();
        } elseif (preg_match('/\bminggu depan\b/u', $text)) {
            $date = $now->copy()->addWeek()->startOfDay();
        } elseif (preg_match('/\b(senin|selasa|rabu|kamis|jumat|jum\'at|sabtu|minggu)\b/u', $text, $match)) {
            $date = $now->copy()->startOfDay()->next(self::DAYS[$match[1]]);
        } elseif (preg_match('/\b(?:tgl|tanggal)\.?\s*(\d{1,2})\b/u', $text, $match)) {
            $day = min(max((int) $match[1], 1), 28);
            $date = $now->copy()->startOfMonth()->addDays($day - 1);

            if ($date->lt($now->copy()->startOfDay())) {
                $date = $now->copy()->startOfMonth()->addMonth()->addDays($day - 1);
            }
        }

        $hour = null;
        $minute = 0;

        if (preg_match('/\b(?:jam|pukul)\s*(\d{1,2})(?:[.:](\d{2}))?/u', $text, $match)) {
            $hour = min((int) $match[1], 23);
            $minute = isset($match[2]) ? min((int) $match[2], 59) : 0;

            if ($hour < 12 && preg_match('/\b(?:malam|sore)\b/u', $text)) {
                $hour += 12;
            } elseif ($hour < 11 && preg_match('/\bsiang\b/u', $text)) {
                $hour += 12;
            }
        }

        if ($date === null && $hour === null) {
            return null;
        }

        if ($date === null) {
            $date = $now->copy()->startOfDay();
            $candidate = $date->copy()->setTime($hour, $minute);

            if ($candidate->lte($now)) {
                $date->addDay();
            }
        }

        return $date->setTime($hour ?? $defaultHour, $minute);
    }

    /**
     * Membuang kata waktu dari kalimat (untuk membersihkan judul).
     */
    public static function stripDateWords(string $text): string
    {
        $patterns = [
            '/\b(?:hari ini|besok|lusa|minggu depan)\b/iu',
            '/\b(?:senin|selasa|rabu|kamis|jumat|jum\'at|sabtu)\b/iu',
            '/\b(?:tgl|tanggal)\.?\s*\d{1,2}\b/iu',
            '/\b(?:jam|pukul)\s*\d{1,2}(?:[.:]\d{2})?\s*(?:pagi|siang|sore|malam)?/iu',
        ];

        return self::squish((string) preg_replace($patterns, ' ', $text));
    }

    public static function formatRupiah(int|float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    public static function squish(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text), " \t\n\r\0\x0B,.;:-");
    }
}
