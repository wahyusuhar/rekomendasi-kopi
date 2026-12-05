<?php

namespace App\Livewire\Respondent;

use App\Models\QuestionnaireItem;
use App\Models\Respondent;
use App\Models\Setting;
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

    /** @var array<int, string> "1" cocok / "0" tidak cocok per id rekomendasi */
    public array $matches = [];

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

        if ($this->precisionEnabled()) {
            foreach ($this->topRecommendations(RespondentSession::respondent()) as $recommendation) {
                $rules["matches.{$recommendation->id}"] = ['required', 'in:0,1'];
            }
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'answers.*.required' => 'Pilih salah satu jawaban.',
            'matches.*.required' => 'Pilih Cocok atau Tidak cocok.',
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

                foreach ($validated['matches'] ?? [] as $recommendationId => $isMatch) {
                    $respondent->recommendations()->whereKey($recommendationId)->update(['is_match' => (string) $isMatch === '1']);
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

    private function precisionEnabled(): bool
    {
        return (bool) Setting::valueOf('precision_at_k', false);
    }

    private function topRecommendations(?Respondent $respondent): Collection
    {
        return $respondent ? $respondent->recommendations()->where('is_top', true)->with('coffee')->get() : new Collection;
    }

    public function render()
    {
        $precision = $this->precisionEnabled();

        return view('livewire.respondent.satisfaction', [
            'items' => $this->items(),
            'scale' => config('coffee.satisfaction_scale'),
            'precisionEnabled' => $precision,
            'recommendations' => $precision ? $this->topRecommendations(RespondentSession::respondent()) : new Collection,
        ]);
    }
}
