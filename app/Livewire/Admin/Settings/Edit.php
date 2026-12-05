<?php

namespace App\Livewire\Admin\Settings;

use App\Models\Respondent;
use App\Models\Setting;
use App\Services\CoffeeProfileService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Pengaturan')]
class Edit extends Component
{
    public string $research_title = '';

    public $top_n = '';

    public bool $precision_at_k = false;

    public function mount(): void
    {
        $this->research_title = (string) Setting::valueOf('research_title', '');
        $this->top_n = Setting::valueOf('top_n', 3);
        $this->precision_at_k = (bool) Setting::valueOf('precision_at_k', false);
    }

    protected function rules(): array
    {
        return [
            'research_title' => ['nullable', 'string', 'max:255'],
            'top_n' => ['required', 'integer', 'min:1', 'max:'.$this->profiledCoffeeCount()],
            'precision_at_k' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'top_n.max' => 'Jumlah rekomendasi maksimal :max, sesuai jumlah kopi yang sudah punya nilai sensori.',
        ];
    }

    public function save(): void
    {
        $validated = $this->validate();
        $validated['research_title'] = trim($validated['research_title']) ?: null;
        $validated['top_n'] = (int) $validated['top_n'];

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        $this->dispatch('notify', message: 'Pengaturan disimpan.');
    }

    private function profiledCoffeeCount(): int
    {
        return app(CoffeeProfileService::class)->profiledCoffees()->count();
    }

    public function render()
    {
        return view('livewire.admin.settings.edit', [
            'profiledCoffeeCount' => $this->profiledCoffeeCount(),
            'respondentCount' => Respondent::count(),
            'appName' => config('app.name'),
        ]);
    }
}
