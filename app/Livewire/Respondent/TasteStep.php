<?php

namespace App\Livewire\Respondent;

use App\Exceptions\RecommendationUnavailableException;
use App\Services\RecommendationService;
use App\Services\TasteEducationService;
use App\Support\AttributeVector;
use App\Support\RespondentSession;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::public')]
#[Title('Selera rasamu')]
class TasteStep extends Component
{
    public $acidity = null;

    public $bitterness = null;

    public $sweetness = null;

    public $body = null;

    public $aroma = null;

    public $aftertaste = null;

    public bool $unavailable = false;

    public function mount()
    {
        if (RespondentSession::draft('profile') === []) {
            return RespondentSession::respondent()
                ? $this->redirectRoute('respondent.result')
                : $this->redirectRoute('respondent.profile');
        }

        $this->fill(RespondentSession::draft('taste'));
    }

    public function updated(): void
    {
        RespondentSession::putDraft('taste', $this->only(AttributeVector::keys()));
    }

    protected function rules(): array
    {
        return array_fill_keys(AttributeVector::keys(), [
            'required', 'integer', 'between:'.config('coffee.scale.min').','.config('coffee.scale.max'),
        ]);
    }

    protected function messages(): array
    {
        return ['*.required' => 'Pilih salah satu angka.'];
    }

    public function submit(RecommendationService $recommendations)
    {
        $taste = $this->validate();

        $lock = RespondentSession::lock('submit');
        if (! $lock->get()) {
            return null;
        }

        try {
            $profile = RespondentSession::draft('profile');

            // Draf sudah terpakai: ini kiriman ulang, arahkan ke hasil yang sudah tersimpan.
            if ($profile === []) {
                return $this->redirectRoute('respondent.result');
            }

            try {
                $respondent = $recommendations->createForRespondent($profile + $taste);
            } catch (RecommendationUnavailableException $exception) {
                report($exception);
                $this->unavailable = true;

                return null;
            }

            RespondentSession::forgetDraft();
            RespondentSession::enter($respondent);

            return $this->redirectRoute('respondent.result');
        } finally {
            $lock->release();
        }
    }

    public function render()
    {
        $education = app(TasteEducationService::class);

        return view('livewire.respondent.taste-step', [
            'education' => collect(AttributeVector::keys())
                ->mapWithKeys(fn (string $attribute) => [$attribute => $education->for($attribute, $this->{$attribute})])
                ->all(),
            'educationNote' => $education->note(),
            'educationSource' => $education->source(),
            'questions' => [
                'acidity' => 'Seberapa kuat rasa asam segar, seperti buah, yang kamu suka?',
                'bitterness' => 'Seberapa pahit kopi yang kamu suka?',
                'sweetness' => 'Seberapa manis rasa kopi yang kamu suka?',
                'body' => 'Seberapa kental dan "berat" kopi di mulut yang kamu suka?',
                'aroma' => 'Seberapa kuat wangi kopi yang kamu suka?',
                'aftertaste' => 'Seberapa lama rasa kopi tertinggal setelah diminum yang kamu suka?',
            ],
        ]);
    }
}
