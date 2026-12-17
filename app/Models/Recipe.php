<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Recipe extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'difficulty',
        'cooking_time',
        'estimated_cost',
        'instructions',
        'image_url',
    ];

    protected $casts = ['estimated_cost' => 'decimal:2'];

    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'recipe_ingredients')
            ->withPivot('quantity');
    }

    public function getImageDisplayUrlAttribute(): ?string
    {
        if (! $this->image_url) {
            return null;
        }

        $image = trim((string) $this->image_url);
        $extension = strtolower(pathinfo(parse_url($image, PHP_URL_PATH) ?: $image, PATHINFO_EXTENSION));

        if (! in_array($extension, ['avif', 'gif', 'jpeg', 'jpg', 'png', 'webp'], true)) {
            return null;
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return filter_var($image, FILTER_VALIDATE_URL) ? $image : null;
        }

        $image = preg_replace('#^(?:/)?storage/#', '', $image) ?? $image;
        $image = ltrim($image, '/');

        return Storage::disk('public')->url($image);
    }
}
