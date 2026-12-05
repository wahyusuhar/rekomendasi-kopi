<?php

namespace App\Livewire\Admin\Respondents;

use App\Models\Respondent;
use App\Services\WeightedCosineService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detail Responden')]
class Show extends Component
{
    public Respondent $respondent;

    public bool $confirmingDelete = false;

    public function confirmDelete(): void
    {
        $this->confirmingDelete = true;
    }

    public function closeModal(): void
    {
        $this->confirmingDelete = false;
    }

    public function delete()
    {
        $code = $this->respondent->code;
        $this->respondent->delete();

        session()->flash('status', "Responden {$code} dihapus.");

        return $this->redirectRoute('admin.respondents.index');
    }

    public function render(WeightedCosineService $weightedCosine)
    {
        $this->respondent->load([
            'segment',
            'recommendations.coffee',
            'satisfactionAnswers' => fn ($query) => $query
                ->join('questionnaire_items', 'questionnaire_items.id', '=', 'satisfaction_answers.questionnaire_item_id')
                ->orderBy('questionnaire_items.order')
                ->select('satisfaction_answers.*')
                ->with('questionnaireItem'),
        ]);

        return view('livewire.admin.respondents.show', [
            'steps' => $this->respondent->recommendations->mapWithKeys(fn ($recommendation) => [
                $recommendation->id => $weightedCosine->steps($recommendation->calculation_detail),
            ]),
            'hasMatches' => $this->respondent->recommendations->contains(fn ($recommendation) => $recommendation->is_match !== null),
            'topN' => $this->respondent->recommendations->where('is_top', true)->count(),
        ])->title("Responden {$this->respondent->code}");
    }
}
