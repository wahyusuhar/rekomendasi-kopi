<?php

namespace App\Livewire\Respondent;

use App\Models\QuestionnaireItem;
use App\Support\RespondentSession;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::public')]
#[Title('Kuesioner kepuasan')]
class Satisfaction extends Component
{
    /** @var array<int, int|string> skor per id butir */
    public array $answers = [];

    public function mount()
    {
        $respondent = RespondentSession::respondent();

        if (! $respondent) {
            return $this->redirectRoute('respondent.resume');
        }

        if ($respondent->satisfactionAnswers()->exists()) {
            return $this->redirectRoute('respondent.thanks');
        }
    }

    protected function rules(): array
    {
        $rules = [];

        foreach ($this->items() as $item) {
            $rules["answers.{$item->id}"] = ['required', 'integer', 'between:1,5'];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'answers.*.required' => 'Pilih salah satu jawaban.',
        ];
    }

    public function submit()
    {
        $respondent = RespondentSession::respondent();

        if (! $respondent) {
            return $this->redirectRoute('respondent.resume');
        }

        $validated = $this->validate();

        $lock = RespondentSession::lock('satisfaction');
        if (! $lock->get()) {
            return null;
        }

        try {
            DB::transaction(function () use ($respondent, $validated) {
                if ($respondent->satisfactionAnswers()->lockForUpdate()->exists()) {
                    return;
                }

                foreach ($validated['answers'] as $itemId => $score) {
                    $respondent->satisfactionAnswers()->create(['questionnaire_item_id' => $itemId, 'score' => $score]);
                }
            });
        } finally {
            $lock->release();
        }

        return $this->redirectRoute('respondent.thanks');
    }

    /**
     * @return Collection<int, QuestionnaireItem>
     */
    private function items(): Collection
    {
        return QuestionnaireItem::where('is_active', true)->orderBy('order')->get();
    }

    public function render()
    {
        return view('livewire.respondent.satisfaction', [
            'items' => $this->items(),
            'scale' => config('coffee.satisfaction_scale'),
        ]);
    }
}
