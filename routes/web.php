<?php

use App\Http\Controllers\CampaignerPortalController;
use App\Http\Controllers\CitizenViewSubmissionController;
use App\Http\Controllers\PublicCampaignController;
use App\Http\Controllers\TallyFormController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/lang/{locale}', [PublicCampaignController::class, 'switchLanguage'])
    ->whereIn('locale', ['en', 'sw'])
    ->name('lang.switch');

Route::get('/', [PublicCampaignController::class, 'home'])->name('home');
Route::get('/agenda', [PublicCampaignController::class, 'agenda'])->name('agenda');
Route::get('/sectors/{slug}', [PublicCampaignController::class, 'sector'])->name('sectors.show');

Route::get('/blog', [PublicCampaignController::class, 'blog'])->name('blog.index');
Route::get('/blog/{slug}', [PublicCampaignController::class, 'post'])->name('blog.show');

Route::get('/projects', [PublicCampaignController::class, 'projects'])->name('projects.index');

Route::get('/share-views', [CitizenViewSubmissionController::class, 'create'])->name('share-views.create');
Route::post('/share-views', [CitizenViewSubmissionController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('share-views.store');

Route::get('/tally-forms/{tally}', [TallyFormController::class, 'show'])
    ->middleware(['auth', 'active'])
    ->whereNumber('tally')
    ->name('tally-forms.show');


Route::middleware(['auth', 'active'])
    ->get('/tally-forms/{filename}', function (string $filename) {
        $safeName = basename($filename);
        $path = "tally-forms/{$safeName}";

        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    })
    ->where('filename', '[A-Za-z0-9._-]+')
    ->name('tally-forms.show');

Route::middleware(['auth', 'active'])->prefix('campaign-desk')->name('campaigner.')->group(function (): void {
    Route::get('/', [CampaignerPortalController::class, 'index'])->name('portal');
    Route::post('/villages', [CampaignerPortalController::class, 'storeVillage'])->name('villages.store');
    Route::post('/issues/{issueId}/triage', [CampaignerPortalController::class, 'updateTriage'])->name('issues.triage');
});
