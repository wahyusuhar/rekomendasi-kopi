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

    public function thanks(): View
    {
        return view('respondent.thanks', ['respondent' => RespondentSession::respondent()]);
    }
}
