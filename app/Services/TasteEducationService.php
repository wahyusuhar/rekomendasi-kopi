<?php

namespace App\Services;

use Illuminate\Container\Attributes\Singleton;

// Satu instans per request: file JSON cukup dibaca sekali walau dipanggil berkali-kali.
#[Singleton]
class TasteEducationService
{
    private const FIELDS = ['penjelasan', 'perhatian', 'saran'];

    private string $path;

    /**
     * Isi data/edukasi-rasa.json; null sebelum dibaca, [] jika file tidak ada atau rusak.
     *
     * @var array<string, mixed>|null
     */
    private ?array $data = null;

    public function __construct(?string $path = null)
    {
        $this->path = $path ?? base_path('data/edukasi-rasa.json');
    }

    /**
     * Edukasi untuk satu nilai rasa; null jika nilai kosong, atribut atau nilai tidak ada, atau file tidak ada.
     *
     * @return array{penjelasan: string, perhatian: string, saran: string}|null
     */
    public function for(string $attribute, int|string|null $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $entry = $this->data()['atribut'][$attribute][(string) $value] ?? null;

        if (! is_array($entry)) {
            return null;
        }

        $education = [];

        foreach (self::FIELDS as $field) {
            if (! is_string($entry[$field] ?? null)) {
                return null;
            }

            $education[$field] = $entry[$field];
        }

        return $education;
    }

    public function note(): ?string
    {
        return $this->text('catatan_pakar');
    }

    public function source(): ?string
    {
        return $this->text('rujukan');
    }

    private function text(string $key): ?string
    {
        $text = $this->data()[$key] ?? null;

        return is_string($text) ? $text : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        if ($this->data !== null) {
            return $this->data;
        }

        $contents = is_file($this->path) ? file_get_contents($this->path) : false;
        $decoded = $contents === false ? null : json_decode($contents, true);

        return $this->data = is_array($decoded) ? $decoded : [];
    }
}
