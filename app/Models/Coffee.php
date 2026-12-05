<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'bean_origin', 'brew_method', 'notes', 'description', 'price', 'photo_path'])]
class Coffee extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
    }

    public function sensoryRatings(): HasMany
    {
        return $this->hasMany(SensoryRating::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }
}
