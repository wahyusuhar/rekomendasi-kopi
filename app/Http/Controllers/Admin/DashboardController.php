<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coffee;
use App\Models\Rater;
use App\Models\Respondent;
use App\Models\Segment;
use App\Services\SatisfactionRecapService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(SatisfactionRecapService $recaps): View
    {
        return view('admin.dashboard', [
            'coffeeCount' => Coffee::count(),
            'raterCount' => Rater::count(),
            'respondentCount' => Respondent::count(),
            'answeredCount' => Respondent::has('satisfactionAnswers')->count(),
            'segments' => Segment::withCount('respondents')->orderBy('priority')->get(),
            'satisfaction' => $recaps->recap()['overall'],
        ]);
    }
}
