<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SatisfactionRecapService;
use Illuminate\View\View;

class SatisfactionRecapController extends Controller
{
    public function __invoke(SatisfactionRecapService $recaps): View
    {
        return view('admin.satisfaction-recap', [
            'recap' => $recaps->recap(),
            'precisionEnabled' => (bool) Setting::valueOf('precision_at_k', false),
            'categories' => config('coffee.satisfaction_categories'),
            'scale' => config('coffee.satisfaction_scale'),
        ]);
    }
}
