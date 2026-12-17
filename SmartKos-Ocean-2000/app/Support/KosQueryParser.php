<?php

namespace App\Support;

/**
 * Mengubah kalimat bebas ("kos putri dekat kampus ada AC maksimal 1,5 juta")
 * menjadi filter pencarian kos. Berjalan lokal tanpa API.
 */
class KosQueryParser
{
    private const FACILITIES = [
        'ac' => ['label' => 'AC', 'pattern' => '/\b(?:ac|pendingin)\b/u'],
        'kamar_mandi_dalam' => ['label' => 'kamar mandi dalam', 'pattern' => '/kamar mandi dalam|\bkm dalam\b|\bkmd\b/u'],
        'wifi' => ['label' => 'Wi-Fi', 'pattern' => '/\b(?:wifi|wi-fi|internet)\b/u'],
        'meja' => ['label' => 'meja', 'pattern' => '/\bmeja\b/u'],
    ];

    /**
     * @param  array<int, string>  $areas  daftar daerah yang dikenal
     * @return array{filters: array{gender: string, maxPrice: int, facilities: array<int, string>, onlyAvailable: bool, area: string, sort: string|null}, summary: array<int, string>, understood: bool}
     */
    public static function parse(string $text, array $areas = []): array
    {
        $t = mb_strtolower(trim($text));
        $filters = ['gender' => '', 'maxPrice' => 0, 'facilities' => [], 'onlyAvailable' => false, 'area' => '', 'sort' => null];
        $summary = [];

        if (preg_match('/\b(?:putri|cewek|perempuan|wanita)\b/u', $t)) {
            $filters['gender'] = 'putri';
            $summary[] = 'kos putri';
        } elseif (preg_match('/\b(?:putra|cowok|laki-laki|laki|pria)\b/u', $t)) {
            $filters['gender'] = 'putra';
            $summary[] = 'kos putra';
        } elseif (preg_match('/\bcampur\b/u', $t)) {
            $filters['gender'] = 'campur';
            $summary[] = 'kos campur';
        }

        foreach (self::FACILITIES as $key => $facility) {
            if (preg_match($facility['pattern'], $t)) {
                $filters['facilities'][] = $key;
                $summary[] = $facility['label'];
            }
        }

        $amount = IndonesianText::parseAmount($t);

        if ($amount !== null && $amount >= 100000) {
            $filters['maxPrice'] = $amount;
            $summary[] = 'maksimal '.IndonesianText::formatRupiah($amount);
        }

        if (preg_match('/\b(?:tersedia|kosong|masih ada|available)\b/u', $t)) {
            $filters['onlyAvailable'] = true;
            $summary[] = 'yang tersedia';
        }

        $matched = '';

        foreach ($areas as $area) {
            $name = mb_strtolower($area);

            if ($name !== '' && str_contains($t, $name) && mb_strlen($name) > mb_strlen($matched)) {
                $matched = $name;
                $filters['area'] = $area;
            }
        }

        if ($filters['area'] !== '') {
            $summary[] = 'daerah '.$filters['area'];
        }

        if (preg_match('/\b(?:terdekat|dekat)\b/u', $t)) {
            $filters['sort'] = 'jarak';
            $summary[] = 'urut terdekat dari kampus';
        } elseif (preg_match('/\b(?:termurah|paling murah|murah|hemat)\b/u', $t)) {
            $filters['sort'] = 'termurah';
            $summary[] = 'urut termurah';
        }

        return ['filters' => $filters, 'summary' => $summary, 'understood' => $summary !== []];
    }
}
