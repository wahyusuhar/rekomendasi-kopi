<?php

namespace Tests\Concerns;

use App\Models\Coffee;
use App\Models\QuestionnaireItem;
use App\Models\Rater;
use App\Models\Respondent;
use App\Models\Segment;
use App\Models\Setting;

trait CreatesCoffeeData
{
    protected function scores(int $value = 3): array
    {
        return array_fill_keys(array_keys(config('coffee.attributes')), $value);
    }

    protected function makeRater(string $name = 'Penilai Uji'): Rater
    {
        return Rater::create(['name' => $name]);
    }

    protected function makeCoffee(string $name = 'Kopi Uji', array $raters = []): Coffee
    {
        $coffee = Coffee::create(['name' => $name, 'bean_origin' => 'Arabika Uji', 'brew_method' => 'Tubruk']);

        foreach ($raters as $rater) {
            $coffee->sensoryRatings()->create(['rater_id' => $rater->id] + $this->scores());
        }

        return $coffee;
    }

    protected function makeSegment(string $name = 'Segmen Uji', int $priority = 1): Segment
    {
        return Segment::create([
            'name' => $name,
            'determinant_attributes' => ['bitterness'],
            'related_servings' => ['espresso'],
            'priority' => $priority,
        ]);
    }

    /**
     * Satu segmen berbobot, tiga kopi bernilai sensori, Top-N = 2, dua butir aktif dan satu nonaktif.
     */
    protected function seedRecommendationData(bool $precisionAtK = false): void
    {
        $rater = $this->makeRater();

        $this->makeSegment('Segmen Uji')->weightRatings()->create(['rater_id' => $rater->id] + $this->scores());

        foreach (['Kopi Satu', 'Kopi Dua', 'Kopi Tiga'] as $name) {
            $this->makeCoffee($name, [$rater]);
        }

        Setting::create(['key' => 'top_n', 'value' => 2]);
        Setting::create(['key' => 'precision_at_k', 'value' => $precisionAtK]);

        QuestionnaireItem::create(['code' => 'P1', 'aspect' => 'Aspek Uji', 'statement' => 'Pernyataan uji pertama', 'order' => 1, 'is_active' => true]);
        QuestionnaireItem::create(['code' => 'P2', 'aspect' => 'Aspek Uji', 'statement' => 'Pernyataan uji kedua', 'order' => 2, 'is_active' => true]);
        QuestionnaireItem::create(['code' => 'P3', 'aspect' => 'Aspek Uji', 'statement' => 'Pernyataan nonaktif', 'order' => 3, 'is_active' => false]);
    }

    protected function profileAnswers(array $overrides = []): array
    {
        return $overrides + [
            'initials' => 'UJ',
            'age_range' => '21–25',
            'gender' => 'Perempuan',
            'occupation' => 'Karyawan',
            'frequency' => 'Setiap hari',
            'serving_preference' => 'espresso',
            'bean_preference' => 'Arabika',
        ];
    }

    protected function makeRespondent(Segment $segment, string $code = 'R-001'): Respondent
    {
        return Respondent::create([
            'code' => $code,
            'initials' => 'UJ',
            'age_range' => '21–25',
            'gender' => 'Perempuan',
            'occupation' => 'Karyawan',
            'frequency' => 'Setiap hari',
            'serving_preference' => 'espresso',
            'bean_preference' => 'Arabika',
            'segment_id' => $segment->id,
            'segment_scores' => [],
        ] + $this->scores());
    }
}
