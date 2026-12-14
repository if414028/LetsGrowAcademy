<?php

use App\Http\Controllers\CrmRegistrationController;
use App\Http\Middleware\AuthenticateCrm;
use App\Models\RecruitmentLead;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/crm')->middleware([AuthenticateCrm::class, 'throttle:60,1,crm'])->group(function () {
    Route::get('registrations', [CrmRegistrationController::class, 'index'])->name('crm.registrations.index');
    Route::get('registrations/deleted', [CrmRegistrationController::class, 'deleted'])->name('crm.registrations.deleted');
    Route::get('registrations/{registration}', [CrmRegistrationController::class, 'show'])
        ->where('registration', RecruitmentLead::REGISTRATION_ID_PATTERN)->name('crm.registrations.show');
});
