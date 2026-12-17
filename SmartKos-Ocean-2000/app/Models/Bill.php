<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bill extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'category',
        'amount',
        'due_date',
        'due_day',
        'status',
        'paid_at',
        'is_recurring',
        'notes',
        'last_reminded_on',
        'expense_id',
    ];

    protected $casts = [
        'amount' => 'integer',
        'due_date' => 'date:Y-m-d',
        'due_day' => 'integer',
        'paid_at' => 'datetime',
        'is_recurring' => 'boolean',
        'last_reminded_on' => 'date',
    ];

    public const CATEGORIES = [
        'Sewa kos',
        'Listrik',
        'Air',
        'Internet',
        'Galon / Gas',
        'Patungan',
        'Lainnya',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('status', 'unpaid');
    }

    public function scopeDueWithin(Builder $query, int $days): Builder
    {
        return $query->whereDate('due_date', '<=', now()->addDays($days)->toDateString());
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        return ! $this->isPaid() && $this->due_date->lt(now()->startOfDay());
    }

    /**
     * Selisih hari ke jatuh tempo: positif = masih ada waktu, negatif = terlambat.
     */
    public function daysUntilDue(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->due_date->copy()->startOfDay(), false);
    }

    public function getDueLabelAttribute(): string
    {
        if ($this->isPaid()) {
            return 'Lunas'.($this->paid_at ? ' · '.$this->paid_at->translatedFormat('d M') : '');
        }

        $days = $this->daysUntilDue();

        return match (true) {
            $days < 0 => 'Terlambat '.abs($days).' hari',
            $days === 0 => 'Jatuh tempo hari ini',
            $days === 1 => 'Jatuh tempo besok',
            default => 'Jatuh tempo '.$days.' hari lagi',
        };
    }
}
