<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RespondentExportController;
use App\Http\Controllers\Admin\SatisfactionRecapController;
use App\Http\Controllers\RespondentController;
use App\Livewire\Admin\Account;
use App\Livewire\Admin\Coffees;
use App\Livewire\Admin\Questionnaire;
use App\Livewire\Admin\Raters;
use App\Livewire\Admin\Respondents;
use App\Livewire\Admin\Segments;
use App\Livewire\Admin\Settings;
use App\Livewire\Respondent;
use Illuminate\Support\Facades\Route;

Route::view('/', 'public.home')->name('home');

Route::livewire('kuesioner/profil', Respondent\ProfileStep::class)->name('respondent.profile');
Route::livewire('kuesioner/selera', Respondent\TasteStep::class)->name('respondent.taste');
Route::get('hasil', [RespondentController::class, 'result'])->name('respondent.result');
Route::livewire('kuesioner/kepuasan', Respondent\Satisfaction::class)->name('respondent.satisfaction');
Route::get('terima-kasih', [RespondentController::class, 'thanks'])->name('respondent.thanks');
Route::livewire('lanjutkan', Respondent\Resume::class)->name('respondent.resume');
Route::post('responden-baru', [RespondentController::class, 'restart'])->name('respondent.restart');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store']);
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

        Route::livewire('penilai', Raters\Index::class)->name('raters.index');
        Route::livewire('kopi', Coffees\Index::class)->name('coffees.index');
        Route::livewire('kopi/{coffee}', Coffees\Show::class)->name('coffees.show');
        Route::livewire('segmen', Segments\Index::class)->name('segments.index');
        Route::livewire('segmen/{segment}', Segments\Show::class)->name('segments.show');
        Route::livewire('kuesioner', Questionnaire\Index::class)->name('questionnaire.index');
        Route::livewire('responden', Respondents\Index::class)->name('respondents.index');
        Route::get('responden/export', RespondentExportController::class)->name('respondents.export');
        Route::livewire('responden/{respondent}', Respondents\Show::class)->name('respondents.show');
        Route::get('rekap-kepuasan', SatisfactionRecapController::class)->name('satisfaction.index');
        Route::livewire('pengaturan', Settings\Edit::class)->name('settings.edit');
        Route::livewire('akun', Account\Edit::class)->name('account.edit');
    });
});
