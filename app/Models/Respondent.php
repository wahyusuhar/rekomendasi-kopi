<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'initials', 'age_range', 'gender', 'occupation', 'frequency', 'serving_preference', 'bean_preference',
    'acidity', 'bitterness', 'sweetness', 'body', 'aroma', 'aftertaste',
    'segment_id', 'segment_scores', 'segment_reason',
])]
class Respondent extends Model
{
    protected function casts(): array
    {
        return [
            'acidity' => 'integer',
            'bitterness' => 'integer',
            'sweetness' => 'integer',
            'body' => 'integer',
            'aroma' => 'integer',
            'aftertaste' => 'integer',
            'segment_scores' => 'array',
        ];
    }

    public function segment(): BelongsTo
    {
        return $this->belongsTo(Segment::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class)->orderBy('rank');
    }

    public function satisfactionAnswers(): HasMany
    {
        return $this->hasMany(SatisfactionAnswer::class);
    }
}
