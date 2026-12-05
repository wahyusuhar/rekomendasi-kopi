<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['coffee_id', 'rater_id', 'acidity', 'bitterness', 'sweetness', 'body', 'aroma', 'aftertaste'])]
class SensoryRating extends Model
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
        ];
    }

    public function coffee(): BelongsTo
    {
        return $this->belongsTo(Coffee::class);
    }

    public function rater(): BelongsTo
    {
        return $this->belongsTo(Rater::class);
    }
}
