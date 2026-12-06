<?php

use App\Http\Controllers\CampaignerPortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('campaign-desk')->name('campaigner.')->group(function (): void {
    Route::get('/', [CampaignerPortalController::class, 'index'])->name('portal');
    Route::post('/villages', [CampaignerPortalController::class, 'storeVillage'])->name('villages.store');
    Route::post('/issues/{issueId}/triage', [CampaignerPortalController::class, 'updateTriage'])->name('issues.triage');
});
