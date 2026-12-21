<?php

namespace App\Http\Controllers;

use App\Support\RespondentSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RespondentController extends Controller
{
    public function result(): View|RedirectResponse
    {
        $respondent = RespondentSession::respondent();

        if (! $respondent) {
            return redirect()->route('respondent.resume');
        }

        $respondent->load(['segment', 'recommendations' => fn ($query) => $query->where('is_top', true)->with('coffee')]);

        return view('respondent.result', [
            'respondent' => $respondent,
            'hasAnsweredSatisfaction' => $respondent->satisfactionAnswers()->exists(),
        ]);
    }

    /**
     * Perangkat dipakai bergantian di tempat penelitian: lepaskan responden dan draf di session ini agar orang berikutnya mulai dari awal.
     * Data responden sebelumnya tetap tersimpan dan bisa dibuka lagi dengan kode + inisial.
     */
    public function restart(): RedirectResponse
    {
        RespondentSession::leave();
        RespondentSession::forgetDraft();

        return redirect()->route('respondent.profile');
    }

    public function thanks(): View
    {
        return view('respondent.thanks', ['respondent' => RespondentSession::respondent()]);
    }
}
