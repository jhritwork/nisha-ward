<?php

use App\Http\Controllers\Admin;
use App\Support\ContentType;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/account', [Admin\AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [Admin\AccountController::class, 'update'])->name('account.update');
    Route::resource('users', Admin\UserController::class)->except(['show', 'destroy'])->middleware('can:manage-users');
    Route::get('/profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [Admin\ProfileController::class, 'destroy'])->name('profile.destroy')->middleware('can:delete-profile');
    Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
    Route::get('/settings/operations', [Admin\OperationsSettingsController::class, 'edit'])->name('settings.operations');
    Route::put('/settings/citizen-connect', [Admin\OperationsSettingsController::class, 'updateCitizen'])->name('settings.citizen');
    Route::put('/settings/mail', [Admin\OperationsSettingsController::class, 'updateMail'])->name('settings.mail');
    Route::post('/settings/mail/test', [Admin\OperationsSettingsController::class, 'testMail'])->middleware('throttle:5,1')->name('settings.mail.test');
    Route::get('/requests', [Admin\CitizenRequestController::class, 'index'])->name('requests.index');
    Route::post('/requests/filter', [Admin\CitizenRequestController::class, 'filter'])->name('requests.filter');
    Route::get('/requests/{citizenRequest}', [Admin\CitizenRequestController::class, 'show'])->name('requests.show');
    Route::patch('/requests/{citizenRequest}', [Admin\CitizenRequestController::class, 'update'])->name('requests.update');
    Route::get('/requests/{citizenRequest}/attachment', [Admin\CitizenRequestController::class, 'attachment'])->name('requests.attachment');
    Route::delete('/requests/{citizenRequest}', [Admin\CitizenRequestController::class, 'destroy'])->name('requests.destroy')->middleware('can:delete-citizen-data');
    foreach (array_keys(ContentType::MODELS) as $kind) {
        Route::get('/'.$kind, [Admin\ContentController::class, 'index'])->defaults('kind', $kind)->name($kind.'.index');
        Route::get('/'.$kind.'/create', [Admin\ContentController::class, 'create'])->defaults('kind', $kind)->name($kind.'.create');
        Route::post('/'.$kind, [Admin\ContentController::class, 'store'])->defaults('kind', $kind)->name($kind.'.store');
        Route::get('/'.$kind.'/{id}/edit', [Admin\ContentController::class, 'edit'])->defaults('kind', $kind)->name($kind.'.edit');
        Route::get('/'.$kind.'/{id}/preview', [Admin\ContentController::class, 'preview'])->defaults('kind', $kind)->name($kind.'.preview');
        Route::put('/'.$kind.'/{id}', [Admin\ContentController::class, 'update'])->defaults('kind', $kind)->name($kind.'.update');
        Route::delete('/'.$kind.'/{id}', [Admin\ContentController::class, 'destroy'])->defaults('kind', $kind)->name($kind.'.destroy');
    }
});
