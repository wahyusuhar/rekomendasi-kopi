<?php

namespace Tests\Unit\Services;

use App\Services\TasteEducationService;
use Tests\TestCase;

class TasteEducationServiceTest extends TestCase
{
    public function test_returns_education_for_an_attribute_value(): void
    {
        $education = (new TasteEducationService)->for('acidity', 5);

        $this->assertSame(['penjelasan', 'perhatian', 'saran'], array_keys($education));
        $this->assertSame('Keasaman sangat menonjol dan menjadi karakter utama yang terasa.', $education['penjelasan']);
    }

    public function test_value_from_a_form_string_gives_the_same_education(): void
    {
        $service = new TasteEducationService;

        $this->assertSame($service->for('acidity', 5), $service->for('acidity', '5'));
    }

    public function test_empty_value_returns_null(): void
    {
        $service = new TasteEducationService;

        $this->assertNull($service->for('acidity', null));
        $this->assertNull($service->for('acidity', ''));
    }

    public function test_unknown_attribute_or_value_returns_null(): void
    {
        $service = new TasteEducationService;

        $this->assertNull($service->for('tidak_ada', 3));
        $this->assertNull($service->for('acidity', 6));
    }

    public function test_every_attribute_has_education_for_every_scale_value(): void
    {
        $service = new TasteEducationService;

        foreach (array_keys(config('coffee.attributes')) as $attribute) {
            foreach (range(config('coffee.scale.min'), config('coffee.scale.max')) as $value) {
                $this->assertNotNull($service->for($attribute, $value), "{$attribute} nilai {$value}");
            }
        }
    }

    public function test_note_and_source_come_from_the_expert_file(): void
    {
        $service = new TasteEducationService;

        $this->assertStringStartsWith('Penilaian edukasi ini bersifat umum.', $service->note());
        $this->assertStringStartsWith('SCA Coffee Standards', $service->source());
    }

    public function test_missing_file_returns_null_without_error(): void
    {
        $service = new TasteEducationService(base_path('data/tidak-ada.json'));

        $this->assertNull($service->for('acidity', 5));
        $this->assertNull($service->note());
        $this->assertNull($service->source());
    }

    public function test_broken_json_returns_null_without_error(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'edukasi');
        file_put_contents($path, '{"catatan_pakar": "terpotong');

        try {
            $service = new TasteEducationService($path);

            $this->assertNull($service->for('acidity', 5));
            $this->assertNull($service->note());
            $this->assertNull($service->source());
        } finally {
            unlink($path);
        }
    }
}
