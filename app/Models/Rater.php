<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'shop', 'position', 'experience_years', 'certification', 'assessed_at'])]
class Rater extends Model
{
    protected function casts(): array
    {
        return [
            'experience_years' => 'integer',
            'assessed_at' => 'date',
        ];
    }

    public function sensoryRatings(): HasMany
    {
        return $this->hasMany(SensoryRating::class);
    }

    public function weightRatings(): HasMany
    {
        return $this->hasMany(WeightRating::class);
    }
}
