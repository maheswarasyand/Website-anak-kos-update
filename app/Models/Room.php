<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    protected $fillable = [
        'kos_id',
        'name',
        'floor',
        'slot',
        'size',
        'price',
        'status',
        'color',
        'facilities',
        'description',
    ];

    protected $casts = [
        'floor' => 'integer',
        'slot' => 'integer',
        'price' => 'integer',
        'facilities' => 'array',
    ];

    public const FACILITY_LABELS = [
        'ac' => 'AC',
        'kamar_mandi_dalam' => 'Kamar mandi dalam',
        'wifi' => 'Wi-Fi',
        'kasur' => 'Kasur',
        'lemari' => 'Lemari',
        'meja' => 'Meja & kursi',
        'jendela' => 'Jendela',
    ];

    public const SLOT_LABELS = [
        0 => 'Kiri',
        1 => 'Tengah',
        2 => 'Kanan',
    ];

    protected static function booted(): void
    {
        static::updating(function (Room $room): void {
            // Do not allow an admin edit to release an actively rented room.
            if (($room->isDirty('status') && $room->status === 'tersedia') || $room->isDirty('kos_id')) {
                if (Rental::where('room_id', $room->id)->where('status', 'active')->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Akhiri sewa aktif dari menu Kelola sewa terlebih dahulu.']);
                }
            }
        });
    }

    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    /**
     * Bentuk data yang dibaca penampil 3D.
     *
     * @return array<string, mixed>
     */
    public function toViewerArray(bool $matches = true): array
    {
        return [
            'id' => 'r'.$this->id,
            'name' => $this->name,
            'floor' => $this->floor,
            'slot' => $this->slot,
            'size' => $this->size ?? '-',
            'price' => $this->price,
            'status' => $this->status,
            'color' => $this->color,
            'facilities' => array_values($this->facilities ?? []),
            'description' => $this->description ?? '',
            'match' => $matches,
        ];
    }
}
