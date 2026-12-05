<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'aspect', 'statement', 'order', 'is_active'])]
class QuestionnaireItem extends Model
{
    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function satisfactionAnswers(): HasMany
    {
        return $this->hasMany(SatisfactionAnswer::class);
    }
}
