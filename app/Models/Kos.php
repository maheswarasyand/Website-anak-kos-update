<?php

namespace App\Models;

use Database\Factories\KosFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kos extends Model
{
    /** @use HasFactory<KosFactory> */
    use HasFactory;

    protected $table = 'kos';

    protected $fillable = [
        'name',
        'slug',
        'area',
        'city',
        'address',
        'latitude',
        'longitude',
        'gender_type',
        'contact_phone',
        'description',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_active' => 'boolean',
    ];

    public const GENDER_LABELS = [
        'putra' => 'Putra',
        'putri' => 'Putri',
        'campur' => 'Campur',
    ];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('floor')->orderBy('slot');
    }

    public function getGenderLabelAttribute(): string
    {
        return self::GENDER_LABELS[$this->gender_type] ?? 'Campur';
    }

    /**
     * Jarak garis lurus (km) dari titik acuan, memakai rumus haversine.
     */
    public function distanceTo(float $latitude, float $longitude): ?float
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        $earthRadius = 6371.0;
        $dLat = deg2rad($latitude - $this->latitude);
        $dLng = deg2rad($longitude - $this->longitude);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($this->latitude)) * cos(deg2rad($latitude)) * sin($dLng / 2) ** 2;

        // Floating point rounding can push antipodal points slightly outside [0,1].
        $a = max(0.0, min(1.0, $a));
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Nomor WhatsApp dalam format internasional tanpa tanda baca, atau null.
     */
    public function isSampleListing(): bool
    {
        return str_starts_with((string) $this->slug, 'kos-dummy-') || in_array($this->slug, [
            'kos-pelangi-meruya', 'kos-putri-mawar-joglo', 'kos-karang-tengah-asri',
            'kos-srengseng-residence', 'kos-kebon-jeruk-nyaman',
        ], true);
    }

    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->contact_phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
