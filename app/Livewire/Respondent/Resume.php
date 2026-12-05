<?php

namespace App\Livewire\Respondent;

use App\Models\Respondent;
use App\Support\RespondentSession;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::public')]
#[Title('Lanjutkan')]
class Resume extends Component
{
    private const MAX_ATTEMPTS = 10;

    public string $code = '';

    public string $initials = '';

    protected function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:10'],
            'initials' => ['required', 'string', 'max:10'],
        ];
    }

    protected function messages(): array
    {
        return [
            'code.required' => 'Isi kode respondenmu.',
            'initials.required' => 'Isi inisial yang kamu pakai saat mengisi kuesioner.',
        ];
    }

    public function open()
    {
        $this->validate();

        $throttleKey = 'respondent-resume:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.',
            ]);
        }

        $respondent = Respondent::where('code', Str::upper(trim($this->code)))->first();

        if (! $respondent || Str::upper($respondent->initials) !== Str::upper(trim($this->initials))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages(['code' => 'Kode atau inisial tidak cocok. Cek lagi, ya.']);
        }

        RateLimiter::clear($throttleKey);
        RespondentSession::forgetDraft();
        RespondentSession::enter($respondent);

        return $respondent->satisfactionAnswers()->exists()
            ? $this->redirectRoute('respondent.thanks')
            : $this->redirectRoute('respondent.result');
    }

    public function render()
    {
        return view('livewire.respondent.resume');
    }
}
