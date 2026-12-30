<?php

use App\Http\Controllers\ActivityPlanningController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DonorController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\ProjectMatrixController;
use App\Http\Controllers\WorkflowController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

Route::view('/masuk', 'login')->middleware('guest')->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->middleware(['guest', 'throttle:8,1'])->name('login.submit');

Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::get('/', [MonitoringController::class, 'dashboard'])->name('dashboard');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::view('/akun', 'account')->name('account');
    Route::post('/akun', [AuthController::class, 'password'])->name('account.password');

    Route::get('/donor', [DonorController::class, 'index'])->name('donors');
    Route::get('/donor/baru', [DonorController::class, 'create'])->name('donor.new');
    Route::post('/donor', [DonorController::class, 'store'])->name('donor.create');
    Route::get('/donor/{donor}/ubah', [DonorController::class, 'edit'])->name('donor.edit');
    Route::patch('/donor/{donor}', [DonorController::class, 'update'])->name('donor.update');
    Route::get('/donor/{donor}/hapus', [DonorController::class, 'confirmDeletion'])->name('donor.delete');
    Route::delete('/donor/{donor}', [DonorController::class, 'destroy'])->name('donor.destroy');

    Route::get('/proyek/{program}/matriks', [ProjectMatrixController::class, 'edit'])->name('program.matrix');
    Route::post('/proyek/{program}/matriks', [ProjectMatrixController::class, 'update'])->name('program.matrix.save');
    Route::get('/proyek/{program}/matriks/donor/baru', [DonorController::class, 'create'])->name('program.matrix.donor.new');
    Route::post('/proyek/{program}/matriks/donor', [DonorController::class, 'store'])->name('program.matrix.donor.create');

    foreach (['proyek' => '', 'program' => 'legacy.'] as $path => $prefix) {
        Route::prefix($path)->name($prefix)->group(function () {
            Route::get('/', [MonitoringController::class, 'programs'])->name('programs');
            Route::get('/baru', [ManagementController::class, 'programForm'])->name('program.new');
            Route::post('/', [ManagementController::class, 'saveProgram'])->name('program.create');
            Route::get('/{program}', [MonitoringController::class, 'program'])->name('program');
            Route::get('/{program}/hapus', [ManagementController::class, 'confirmProgramDeletion'])->name('program.delete');
            Route::delete('/{program}', [ManagementController::class, 'deleteProgram'])->name('program.destroy');
            Route::get('/{program}/ubah', [ManagementController::class, 'programForm'])->name('program.edit');
            Route::post('/{program}/ubah', [ManagementController::class, 'saveProgram'])->name('program.save');
            Route::get('/{program}/tim', [ManagementController::class, 'assignForm'])->name('program.team');
            Route::post('/{program}/tim', [ManagementController::class, 'assign'])->name('program.assign');

            Route::get('/{program}/kegiatan/baru', [ManagementController::class, 'activityForm'])->name('activity.new');
            Route::post('/{program}/kegiatan', [ManagementController::class, 'saveActivity'])->name('activity.create');
            Route::get('/{program}/kegiatan/{activity}/ubah', [ManagementController::class, 'activityForm'])->name('activity.edit');
            Route::post('/{program}/kegiatan/{activity}/ubah', [ManagementController::class, 'saveActivity'])->name('activity.save');
        });
    }

    Route::get('/kegiatan', [MonitoringController::class, 'activities'])->name('activities');
    Route::get('/kegiatan/{activity}', [MonitoringController::class, 'activity'])->name('activity');
    Route::get('/kegiatan/{activity}/jadwal', [ActivityPlanningController::class, 'scheduleForm'])->name('activity.schedule');
    Route::post('/kegiatan/{activity}/jadwal', [ActivityPlanningController::class, 'saveSchedule'])->name('activity.schedule.save');
    Route::get('/kegiatan/{activity}/usulan-jadwal', [ActivityPlanningController::class, 'proposalForm'])->name('activity.proposal');
    Route::post('/kegiatan/{activity}/usulan-jadwal', [ActivityPlanningController::class, 'saveProposal'])->name('activity.proposal.save');
    Route::get('/kegiatan/{activity}/tim-lapangan', [ActivityPlanningController::class, 'teamForm'])->name('activity.team');
    Route::post('/kegiatan/{activity}/tim-lapangan', [ActivityPlanningController::class, 'saveTeam'])->name('activity.team.save');
    Route::get('/kegiatan/{activity}/hapus', [ManagementController::class, 'confirmActivityDeletion'])->name('activity.delete');
    Route::delete('/kegiatan/{activity}', [ManagementController::class, 'deleteActivity'])->name('activity.destroy');
    Route::post('/kegiatan/{activity}/{action}', [WorkflowController::class, 'lifecycle'])->whereIn('action', ['start', 'end'])->name('activity.lifecycle');

    Route::post('/tahap/{stage}/dokumen', [WorkflowController::class, 'requirement'])->name('stage.requirement');
    Route::post('/tahap/{stage}/tanpa-dokumen', [WorkflowController::class, 'noDocuments'])->name('stage.no-documents');
    Route::post('/tahap/{stage}/keputusan', [WorkflowController::class, 'decide'])->name('stage.decide');
    Route::post('/tahap/{stage}/perbaikan', [WorkflowController::class, 'address'])->name('stage.address');
    Route::post('/dokumen/{document}/hapus', [WorkflowController::class, 'removeRequirement'])->name('document.remove');
    Route::post('/dokumen/{document}/ajukan', [WorkflowController::class, 'submit'])->name('document.submit');
    Route::post('/dokumen/{document}/periksa', [WorkflowController::class, 'review'])->name('document.review');
    Route::get('/dokumen/versi/{version}/unduh', [WorkflowController::class, 'download'])->name('document.download');
    Route::get('/dokumen/versi/{version}/pratinjau', [WorkflowController::class, 'preview'])->name('document.preview');
    Route::get('/dokumen/lampiran/{attachment}/unduh', [WorkflowController::class, 'downloadAttachment'])->name('document.download-attachment');
    Route::get('/dokumen/lampiran/{attachment}/pratinjau', [WorkflowController::class, 'previewAttachment'])->name('document.preview-attachment');

    Route::get('/pengguna', [ManagementController::class, 'users'])->name('users');
    Route::get('/pengguna/baru', [ManagementController::class, 'userForm'])->name('user.new');
    Route::post('/pengguna', [ManagementController::class, 'saveUser'])->name('user.create');
    Route::get('/pengguna/{account}/ubah', [ManagementController::class, 'userForm'])->name('user.edit');
    Route::post('/pengguna/{account}/ubah', [ManagementController::class, 'saveUser'])->name('user.save');
    Route::get('/pengaturan', [ManagementController::class, 'settings'])->name('settings');
    Route::post('/pengaturan', [ManagementController::class, 'saveSettings'])->name('settings.save');
});
