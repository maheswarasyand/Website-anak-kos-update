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

        $path = parse_url($this->image_url, PHP_URL_PATH);
        $extension = is_string($path) ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';

        if (! in_array($extension, ['avif', 'gif', 'jpeg', 'jpg', 'png', 'webp'], true)) {
            return null;
        }

        $scheme = parse_url($this->image_url, PHP_URL_SCHEME);

        if ($scheme !== null) {
            return in_array(strtolower($scheme), ['http', 'https'], true)
                && filter_var($this->image_url, FILTER_VALIDATE_URL)
                    ? $this->image_url
                    : null;
        }

        return Storage::disk('public')->url($this->image_url);
    }
}
