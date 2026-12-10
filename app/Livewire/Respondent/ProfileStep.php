<?php

namespace App\Livewire\Respondent;

use App\Models\Respondent;
use App\Support\RespondentSession;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::public')]
#[Title('Tentang kamu')]
class ProfileStep extends Component
{
    private const FIELDS = ['initials', 'age_range', 'gender', 'occupation', 'frequency', 'serving_preference', 'bean_preference'];

    public string $initials = '';

    public string $age_range = '';

    public string $gender = '';

    public string $occupation = '';

    public string $frequency = '';

    public string $serving_preference = '';

    public string $bean_preference = '';

    public ?Respondent $previous = null;

    public function mount(): void
    {
        $this->fill(RespondentSession::draft('profile'));
        $this->previous = RespondentSession::respondent();
    }

    public function updated(): void
    {
        RespondentSession::putDraft('profile', $this->only(self::FIELDS));
    }

    protected function rules(): array
    {
        $options = config('coffee.questionnaire_a');

        return [
            'initials' => ['required', 'string', 'max:10'],
            'age_range' => ['required', Rule::in($options['age'])],
            'gender' => ['required', Rule::in($options['gender'])],
            'occupation' => ['required', Rule::in($options['occupation'])],
            'frequency' => ['required', Rule::in($options['frequency'])],
            'serving_preference' => ['required', Rule::in(array_keys($options['serving_preference']))],
            'bean_preference' => ['required', Rule::in($options['bean_preference'])],
        ];
    }

    protected function messages(): array
    {
        return [
            'initials.required' => 'Isi inisialmu dulu, ya.',
            'initials.max' => 'Inisial maksimal 10 karakter.',
            '*.required' => 'Pilih salah satu jawaban.',
        ];
    }

    public function startOver()
    {
        RespondentSession::leave();
        RespondentSession::forgetDraft();
        $this->reset();

        // Muat ulang halaman agar navbar (di layout) ikut mengunci lagi menu Hasil dan Kepuasan.
        return $this->redirectRoute('respondent.profile');
    }

    public function next()
    {
        $this->initials = Str::upper(trim($this->initials));
        $validated = $this->validate();

        RespondentSession::putDraft('profile', $validated);

        return $this->redirectRoute('respondent.taste');
    }

    public function render()
    {
        return view('livewire.respondent.profile-step', ['options' => config('coffee.questionnaire_a')]);
    }
}
