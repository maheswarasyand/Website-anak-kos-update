<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealPlan extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'plan_date', 'slot', 'recipe_id'];

    protected $casts = [
        'plan_date' => 'date:Y-m-d',
        'recipe_id' => 'integer',
    ];

    public const SLOTS = [
        'sarapan' => 'Sarapan',
        'makan_siang' => 'Makan siang',
        'makan_malam' => 'Makan malam',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function getSlotLabelAttribute(): string
    {
        return self::SLOTS[$this->slot] ?? $this->slot;
    }
}
