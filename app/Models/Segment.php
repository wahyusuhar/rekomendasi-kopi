<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'determinant_attributes', 'related_servings', 'priority'])]
class Segment extends Model
{
    protected function casts(): array
    {
        return [
            'determinant_attributes' => 'array',
            'related_servings' => 'array',
            'priority' => 'integer',
        ];
    }

    public function weightRatings(): HasMany
    {
        return $this->hasMany(WeightRating::class);
    }

    public function respondents(): HasMany
    {
        return $this->hasMany(Respondent::class);
    }
}
