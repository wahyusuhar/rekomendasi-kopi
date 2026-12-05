<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['respondent_id', 'questionnaire_item_id', 'score'])]
class SatisfactionAnswer extends Model
{
    protected function casts(): array
    {
        return [
            'score' => 'integer',
        ];
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(Respondent::class);
    }

    public function questionnaireItem(): BelongsTo
    {
        return $this->belongsTo(QuestionnaireItem::class);
    }
}
