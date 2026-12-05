<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['respondent_id', 'coffee_id', 'rank', 'similarity', 'is_top', 'calculation_detail', 'is_match'])]
class Recommendation extends Model
{
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'similarity' => 'float',
            'is_top' => 'boolean',
            'calculation_detail' => 'array',
            'is_match' => 'boolean',
        ];
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(Respondent::class);
    }

    public function coffee(): BelongsTo
    {
        return $this->belongsTo(Coffee::class);
    }
}
