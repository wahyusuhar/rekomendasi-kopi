<?php

namespace App\Support;

use App\Models\Respondent;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

/**
 * Draf jawaban langkah 1–2 dan responden aktif disimpan di session; kode responden tidak pernah lewat URL.
 */
class RespondentSession
{
    private const DRAFT_KEY = 'respondent.draft';

    private const RESPONDENT_KEY = 'respondent.id';

    public static function draft(string $section): array
    {
        return session(self::DRAFT_KEY.'.'.$section, []);
    }

    public static function putDraft(string $section, array $values): void
    {
        session()->put(self::DRAFT_KEY.'.'.$section, $values);
    }

    public static function forgetDraft(): void
    {
        session()->forget(self::DRAFT_KEY);
    }

    public static function respondent(): ?Respondent
    {
        $id = session(self::RESPONDENT_KEY);

        return $id ? Respondent::find($id) : null;
    }

    public static function enter(Respondent $respondent): void
    {
        session()->put(self::RESPONDENT_KEY, $respondent->id);
    }

    public static function leave(): void
    {
        session()->forget(self::RESPONDENT_KEY);
    }

    /**
     * Kunci per session agar klik ganda atau dua tab tidak menyimpan data dua kali.
     */
    public static function lock(string $action): Lock
    {
        return Cache::lock('respondent:'.$action.':'.session()->getId(), 10);
    }
}
