<?php

namespace App\Services;

use App\Models\Coffee;
use App\Support\AttributeVector;
use Illuminate\Support\Collection;

class CoffeeProfileService
{
    /**
     * Profil kopi = rata-rata nilai semua penilai per atribut, dihitung terpisah untuk tiap atribut.
     *
     * @param  iterable<array|object>  $ratings
     * @return array<string, float>|null
     */
    public function profile(iterable $ratings): ?array
    {
        return AttributeVector::average($ratings);
    }

    /**
     * Kopi yang sudah punya nilai sensori beserta profilnya; kopi tanpa nilai dikecualikan.
     *
     * @return Collection<int, array{coffee: Coffee, profile: array<string, float>}>
     */
    public function profiledCoffees(): Collection
    {
        return Coffee::with('sensoryRatings')->get()
            ->map(fn (Coffee $coffee) => [
                'coffee' => $coffee,
                'profile' => $this->profile($coffee->sensoryRatings),
            ])
            ->filter(fn (array $item) => $item['profile'] !== null)
            ->values();
    }
}
