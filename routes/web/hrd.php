<?php

use App\Http\Controllers\ERM\DokterController;
use App\Http\Controllers\HRD\AbsensiRekapController;
use App\Http\Controllers\HRD\CatatanDosaController;
use App\Http\Controllers\HRD\DivisionController;
use App\Http\Controllers\HRD\DivisionMasterController;
use App\Http\Controllers\HRD\DokterScheduleController;
use App\Http\Controllers\HRD\DokterSchedulePrintController;
use App\Http\Controllers\HRD\EmployeeContractController;
use App\Http\Controllers\HRD\EmployeeController;
use App\Http\Controllers\HRD\EmployeeScheduleController;
use App\Http\Controllers\HRD\EmployeeSelfServiceController;
use App\Http\Controllers\HRD\JatahLiburController;
use App\Http\Controllers\HRD\JobListController;
use App\Http\Controllers\HRD\LiburNasionalController;
use App\Http\Controllers\HRD\PengajuanGantiShiftController;
use App\Http\Controllers\HRD\PengajuanLemburController;
use App\Http\Controllers\HRD\PengajuanLiburController;
use App\Http\Controllers\HRD\PengajuanTidakMasukController;
use App\Http\Controllers\HRD\PositionMasterController;
use App\Http\Controllers\HRD\ShiftController;
use Illuminate\Support\Facades\Route;

/*
| HRD: karyawan, jadwal, absensi, libur, lembur, joblist.
*/

Route::middleware('auth')->group(function () {
    // AJAX: generate next employee `no_induk` in YYMMXXX format
    Route::get('hrd/employee/next-no-induk', [EmployeeController::class, 'nextNoInduk'])->name('hrd.employee.nextNoInduk')->middleware('role:Hrd|Admin');
});

// Profil Saya (topbar): any logged-in account. Data karyawan only when the account is linked to an employee;
// ganti password works for every account (dokter, kasir, ... included).
Route::prefix('hrd')->middleware('auth')->group(function () {
    Route::get('/profile', [EmployeeSelfServiceController::class, 'profile'])->name('hrd.employee.profile');
    Route::put('/profile', [EmployeeSelfServiceController::class, 'updateProfile'])->name('hrd.employee.profile.update');
    Route::put('/profile/password', [EmployeeSelfServiceController::class, 'updatePassword'])->name('hrd.employee.password.update');
    Route::get('/profile/kontrak/{contractId}/dokumen', [EmployeeSelfServiceController::class, 'contractDocument'])->name('hrd.employee.profile.contract-document');
});

// Jadwal viewer (sidebar / dashboard "Jadwal"): read-only data, print / download and "sudah dibaca"; Dokter too
Route::prefix('hrd')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin|Ceo|Dokter')->group(function () {
    Route::get('schedule/view-data', [EmployeeScheduleController::class, 'viewData'])->name('hrd.schedule.view_data');
    Route::get('dokter-schedule/view-data', [DokterScheduleController::class, 'viewData'])->name('hrd.dokter-schedule.view_data');
    Route::get('/schedule/print', [EmployeeScheduleController::class, 'print'])->name('hrd.schedule.print');
    Route::get('/dokter-schedule/print', [DokterSchedulePrintController::class, 'print'])->name('hrd.dokter-schedule.print');
    Route::post('schedule/perubahan/baca', [EmployeeScheduleController::class, 'bacaPerubahan'])->name('hrd.schedule.baca_perubahan');
});

Route::prefix('hrd')->middleware('role:Hrd|Manager|Head Manager|Employee|Admin|Ceo')->group(function () {
    Route::post('/dokter-schedule/delete/{id}', [DokterScheduleController::class, 'deleteJadwal']);

    // Jadwal Karyawan
    // ...existing code...
    Route::get('schedule', [EmployeeScheduleController::class, 'index'])->name('hrd.schedule.index');
    Route::post('schedule', [EmployeeScheduleController::class, 'store'])->name('hrd.schedule.store')->middleware('role:Hrd|Admin');
    Route::post('schedule/copy-week', [EmployeeScheduleController::class, 'copyWeek'])->name('hrd.schedule.copy_week')->middleware('role:Hrd|Admin');
    Route::post('schedule/delete', [EmployeeScheduleController::class, 'delete'])->name('hrd.schedule.delete')->middleware('role:Hrd|Admin');
    Route::get('schedule/rekap-hari-libur', [EmployeeScheduleController::class, 'rekapHariLibur'])->name('hrd.schedule.rekap_hari_libur')->middleware('role:Hrd|Admin');
    Route::get('schedule/hari-masuk-tersedia', [EmployeeScheduleController::class, 'hariMasukTersedia'])->name('hrd.schedule.hari_masuk_tersedia')->middleware('role:Hrd|Admin');
    Route::get('schedule/riwayat-jatah', [EmployeeScheduleController::class, 'riwayatJatah'])->name('hrd.schedule.riwayat_jatah');
    Route::get('schedule/logs',[EmployeeScheduleController::class, 'scheduleLogs'])->name('hrd.schedule.logs')->middleware('role:Hrd|Admin');
    Route::post('/dokter-schedule/update-jam/{id}', [DokterScheduleController::class, 'updateJam']);
    // Jadwal Dokter
    Route::get('dokter-schedule', [DokterScheduleController::class, 'index'])->name('hrd.dokter-schedule.index');
    Route::get('dokter-schedule/get', [DokterScheduleController::class, 'getSchedules'])->name('hrd.dokter-schedule.get');
    Route::post('dokter-schedule/store-single', [DokterScheduleController::class, 'storeSingle'])->name('hrd.dokter-schedule.store_single');
    Route::post('dokter-schedule/move/{id}', [DokterScheduleController::class, 'moveJadwal'])->name('hrd.dokter-schedule.move');
    Route::post('dokter-schedule/store', [DokterScheduleController::class, 'store'])->name('hrd.dokter-schedule.store');
    Route::post('dokter-schedule/save-week', [DokterScheduleController::class, 'saveWeek'])->name('hrd.dokter-schedule.save_week');
    Route::post('dokter-schedule/copy-week',[DokterScheduleController::class, 'copyWeek'])->name('hrd.dokter-schedule.copy_week');
    // Create or update doctor shifts (HRD)
    Route::post('dokter-shifts/store', [DokterScheduleController::class, 'storeShift'])->name('hrd.dokter-shifts.store');
    Route::post('dokter-shifts/update/{id}', [DokterScheduleController::class, 'updateShift'])->name('hrd.dokter-shifts.update');
    // HRD Absensi Rekap routes
    // Absensi Rekap routes (no double prefix)
    Route::get('absensi-rekap', [AbsensiRekapController::class, 'index'])->name('hrd.absensi_rekap.index');
    Route::post('absensi-rekap/upload', [AbsensiRekapController::class, 'upload'])->name('hrd.absensi_rekap.upload');
    Route::get('absensi-rekap/export-excel', [AbsensiRekapController::class, 'exportExcel'])->name('hrd.absensi_rekap.export_excel');
    Route::get('absensi-rekap/data', [AbsensiRekapController::class, 'data'])->name('hrd.absensi_rekap.data');
    Route::get('absensi-rekap/employee/{employee}/details', [AbsensiRekapController::class, 'employeeDetails'])->name('hrd.absensi_rekap.employee_details');
    Route::get('absensi-rekap/statistics', [AbsensiRekapController::class, 'statistics'])->name('hrd.absensi_rekap.statistics');
    Route::post('absensi-rekap/{id}/ignore-flags', [AbsensiRekapController::class, 'updateIgnoreFlags'])->name('hrd.absensi_rekap.ignore_flags');
    Route::post('absensi-rekap/{id}/update', [AbsensiRekapController::class, 'update'])->name('hrd.absensi_rekap.update');
    Route::get('absensi-rekap/sync-shifts', [AbsensiRekapController::class, 'syncShiftData'])->name('hrd.absensi_rekap.sync_shifts');

    // AJAX: Get schedule for employee and date
    Route::get('absensi-rekap/schedule', [AbsensiRekapController::class, 'getSchedule']);
    // Store new absensi
    Route::post('absensi-rekap', [AbsensiRekapController::class, 'store']);
    Route::post('absensi-rekap/submit-lateness-recap', [AbsensiRekapController::class, 'submitLatenessRecap']);
    Route::get('lembur', [PengajuanLemburController::class, 'index'])->name('hrd.lembur.index');
    Route::post('lembur', [PengajuanLemburController::class, 'store'])->name('hrd.lembur.store');
    Route::get('lembur/{id}', [PengajuanLemburController::class, 'show'])->name('hrd.lembur.show');
    Route::get('lembur/{id}/approval-status', [PengajuanLemburController::class, 'getApprovalStatus']);
    Route::post('lembur/{id}/persetujuan-manager', [PengajuanLemburController::class, 'persetujuanManager'])->name('hrd.lembur.persetujuan-manager');
    Route::post('lembur/{id}/persetujuan-hrd', [PengajuanLemburController::class, 'persetujuanHRD'])->name('hrd.lembur.persetujuan-hrd');
    // Catatan Dosa routes
    Route::get('catatan-dosa', [CatatanDosaController::class, 'index'])->name('hrd.catatan-dosa.index');
    Route::get('catatan-dosa/{id}', [CatatanDosaController::class, 'show'])->name('hrd.catatan-dosa.show');
    Route::post('catatan-dosa', [CatatanDosaController::class, 'store'])->name('hrd.catatan-dosa.store');
    Route::post('catatan-dosa/{id}', [CatatanDosaController::class, 'update'])->name('hrd.catatan-dosa.update');
    Route::delete('catatan-dosa/{id}', [CatatanDosaController::class, 'destroy'])->name('hrd.catatan-dosa.destroy');
    // Pengajuan Tidak Masuk (Sakit/Izin)
    Route::get('tidakmasuk', [PengajuanTidakMasukController::class, 'index'])->name('hrd.tidakmasuk.index');
    Route::post('tidakmasuk', [PengajuanTidakMasukController::class, 'store'])->name('hrd.tidakmasuk.store');
    Route::get('tidakmasuk/{id}', [PengajuanTidakMasukController::class, 'show'])->name('hrd.tidakmasuk.show');
    Route::get('tidakmasuk/{id}/approval-status', [PengajuanTidakMasukController::class, 'getApprovalStatus']);
    Route::put('tidakmasuk/{id}/manager', [PengajuanTidakMasukController::class, 'persetujuanManager']);
    Route::put('tidakmasuk/{id}/hrd', [PengajuanTidakMasukController::class, 'persetujuanHRD']);

    // Pengajuan Ganti Shift
    Route::get('gantishift/available-shifts', [PengajuanGantiShiftController::class, 'getAvailableShifts'])->name('hrd.gantishift.available-shifts');
    Route::get('gantishift/same-shift-employees', [PengajuanGantiShiftController::class, 'getEmployeesSameShift'])->name('hrd.gantishift.same-shift-employees');
    Route::get('gantishift', [PengajuanGantiShiftController::class, 'index'])->name('hrd.gantishift.index');
    Route::post('gantishift', [PengajuanGantiShiftController::class, 'store'])->name('hrd.gantishift.store');
    Route::get('gantishift/{id}', [PengajuanGantiShiftController::class, 'show'])->name('hrd.gantishift.show');
    Route::get('gantishift/{id}/approval-status', [PengajuanGantiShiftController::class, 'getApprovalStatus']);
    Route::put('gantishift/{id}/manager', [PengajuanGantiShiftController::class, 'persetujuanManager'])->name('hrd.gantishift.manager');
    Route::put('gantishift/{id}/hrd', [PengajuanGantiShiftController::class, 'persetujuanHRD'])->name('hrd.gantishift.hrd');
    Route::put('gantishift/{id}/target-approval', [PengajuanGantiShiftController::class, 'targetEmployeeApproval'])->name('hrd.gantishift.target-approval');

    // Shift Management (used from Jadwal Karyawan page)
    Route::prefix('master/shift')->name('hrd.master.shift.')->middleware('role:Hrd|Admin')->group(function () {
        Route::post('/', [ShiftController::class, 'store'])->name('store');
        Route::put('/{shift}', [ShiftController::class, 'update'])->name('update');
        Route::delete('/{shift}', [ShiftController::class, 'destroy'])->name('destroy');
    });

    // Master Data Routes
    // Division Management
    Route::prefix('master/division')->name('hrd.master.division.')->group(function () {
        Route::get('/', [DivisionMasterController::class, 'index'])->name('index');
        Route::get('/data', [DivisionMasterController::class, 'getData'])->name('data');
        Route::post('/', [DivisionMasterController::class, 'store'])->name('store');
        Route::get('/{id}', [DivisionMasterController::class, 'show'])->name('show');
        Route::put('/{id}', [DivisionMasterController::class, 'update'])->name('update');
        Route::delete('/{id}', [DivisionMasterController::class, 'destroy'])->name('destroy');
    });

    // Position Management
    Route::prefix('master/position')->name('hrd.master.position.')->group(function () {
        Route::get('/', [PositionMasterController::class, 'index'])->name('index');
        Route::get('/data', [PositionMasterController::class, 'getData'])->name('data');
        Route::get('/form-options', [PositionMasterController::class, 'formOptions'])->name('form-options');
        Route::post('/', [PositionMasterController::class, 'store'])->name('store');
        Route::get('/{id}', [PositionMasterController::class, 'show'])->name('show');
        Route::put('/{id}', [PositionMasterController::class, 'update'])->name('update');
        Route::delete('/{id}', [PositionMasterController::class, 'destroy'])->name('destroy');
    });

    // Libur Nasional (holidays earn jatah ganti libur when scheduled)
    Route::prefix('master/libur-nasional')->name('hrd.master.libur-nasional.')->middleware('role:Hrd|Admin')->group(function () {
        Route::get('/', [LiburNasionalController::class, 'index'])->name('index');
        Route::post('/', [LiburNasionalController::class, 'store'])->name('store');
        Route::put('/{id}', [LiburNasionalController::class, 'update'])->name('update');
        Route::delete('/{id}', [LiburNasionalController::class, 'destroy'])->name('destroy');
    });

    // Jatah Libur: HRD actions used from the schedule page (saldo & riwayat are shown there)
    Route::prefix('master/jatah-libur')->name('hrd.master.jatah-libur.')->middleware('role:Hrd|Admin')->group(function () {
        Route::post('/reset-annual', [JatahLiburController::class, 'resetAnnualLeave'])->name('reset_annual');
        Route::get('/leave-capacity', [JatahLiburController::class, 'getLeaveCapacity'])->name('leave_capacity.get');
        Route::post('/leave-capacity', [JatahLiburController::class, 'updateLeaveCapacity'])->name('leave_capacity.update');
        Route::post('/pasangkan-otomatis', [JatahLiburController::class, 'pasangkanOtomatis'])->name('pasangkan_otomatis');
        Route::post('/{employee}/jadikan-ganti-libur', [JatahLiburController::class, 'jadikanGantiLibur'])->name('jadikan_ganti_libur');
        Route::put('/{employee}/cuti',[JatahLiburController::class, 'updateCuti'])->name('cuti.update');
        Route::put('/{employee}/hari-masuk', [JatahLiburController::class, 'updateHariMasuk'])->name('hari-masuk.update');
    });

    // Employee Management Routes: Ceo / Head Manager may view (same audience as the "Data Pegawai" menu),
    // only Hrd / Admin may change data
    Route::middleware('role:Hrd|Admin|Ceo|Head Manager')->group(function () {
        Route::get('/employee', [EmployeeController::class, 'index'])->name('hrd.employee.index');
        Route::get('/employee/export', [EmployeeController::class, 'export'])->name('hrd.employee.export');
        Route::get('/employee/{id}/get-details', [EmployeeController::class, 'getDetails'])->name('hrd.employee.get-details');
        Route::get('/employee/{id}/logs', [EmployeeController::class, 'logs'])->name('hrd.employee.logs');
        Route::get('/employee/{id}/struktur', [EmployeeController::class, 'struktur'])->name('hrd.employee.struktur');
        Route::get('/employee/{employeeId}/contracts', [EmployeeContractController::class, 'index'])->name('hrd.employee.contracts.index');
        Route::get('/employee/{employeeId}/contracts/{contractId}/document', [EmployeeContractController::class, 'document'])->name('hrd.employee.contracts.document');
        Route::get('/employee/{employeeId}/contracts/{contractId}/cetak', [EmployeeContractController::class, 'printLetter'])->name('hrd.employee.contracts.print');
    });
    Route::middleware('role:Hrd|Admin')->group(function () {
        Route::get('/employee/create', [EmployeeController::class, 'create'])->name('hrd.employee.create');
        Route::post('/employee', [EmployeeController::class, 'store'])->name('hrd.employee.store');
        Route::get('/employee/{id}/edit', [EmployeeController::class, 'edit'])->name('hrd.employee.edit');
        Route::put('/employee/{id}', [EmployeeController::class, 'update'])->name('hrd.employee.update');
        Route::get('/employee/users-search', [EmployeeController::class, 'searchUsers'])->name('hrd.employee.users-search');
        // No delete: employees are referenced by absensi, slip gaji, jadwal, ...; status Tidak Aktif instead
        Route::post('/employee/{employeeId}/contracts', [EmployeeContractController::class, 'store'])->name('hrd.employee.contracts.store');
        Route::post('/employee/{employeeId}/contracts/{contractId}/terminate', [EmployeeContractController::class, 'terminate'])->name('hrd.employee.contracts.terminate');
        Route::post('/employee/{employeeId}/contracts/{contractId}/koreksi', [EmployeeContractController::class, 'correct'])->name('hrd.employee.contracts.correct');
        Route::post('/employee/{employeeId}/contracts/batal-nonaktif', [EmployeeContractController::class, 'cancelSchedule'])->name('hrd.employee.contracts.cancel-schedule');
        Route::post('/employee/{employeeId}/contracts/angkat-tetap', [EmployeeContractController::class, 'makePermanent'])->name('hrd.employee.contracts.permanent');
    });
    Route::get('/employee/{id}', [EmployeeController::class, 'show'])->name('hrd.employee.show'); // redirect to the list

    // Dokter Management: same access as Data Karyawan (Ceo / Head Manager view only)
    Route::middleware('role:Hrd|Admin|Ceo|Head Manager')->group(function () {
        Route::get('/dokters', [DokterController::class, 'index'])->name('hrd.dokters.index');
        Route::get('/dokters/export', [DokterController::class, 'export'])->name('hrd.dokters.export');
    });
    Route::middleware('role:Hrd|Admin')->group(function () {
        Route::get('/dokters/create', [DokterController::class, 'create'])->name('hrd.dokters.create');
        Route::get('/dokters/{id}/edit', [DokterController::class, 'edit'])->name('hrd.dokters.edit');
        Route::post('/dokters', [DokterController::class, 'store'])->name('hrd.dokters.store');
        Route::post('/dokters/{id}/status', [DokterController::class, 'updateStatus'])->name('hrd.dokters.status');
        Route::delete('/dokters/{id}', [DokterController::class, 'destroy'])->name('hrd.dokters.destroy');
    });

    // Employee self service (Profil Saya) lives in its own auth-only group below: every account opens it
    // Division routes (for managers)
    Route::get('/my-division', [DivisionController::class, 'showMyDivision'])->name('hrd.division.mine');
    Route::get('/my-team', [DivisionController::class, 'showMyTeam'])->name('hrd.division.team');

    // JobList Module (CRUD via AJAX + Datatables)
    Route::get('/joblist', [JobListController::class, 'index'])->name('hrd.joblist.index');
    // New dashboard view for JobList stats
    Route::get('/joblist/dashboard', [JobListController::class, 'dashboard'])->name('hrd.joblist.dashboard');
    Route::get('/joblist/data', [JobListController::class, 'data'])->name('hrd.joblist.data');
    Route::get('/joblist/summary', [JobListController::class, 'summary'])->name('hrd.joblist.summary');
    // Serve uploaded joblist documents via controller to ensure proper access and avoid webserver forbidden errors
    Route::get('/joblist/{id}/document/{index}', [JobListController::class, 'downloadDocument'])->name('hrd.joblist.document');
    Route::post('/joblist/{id}/upload-documents', [JobListController::class, 'uploadDocuments'])->name('hrd.joblist.upload_documents');
    Route::post('/joblist/{id}/notes', [JobListController::class, 'saveNotes'])->name('hrd.joblist.save_notes');
    Route::post('/joblist', [JobListController::class, 'store'])->name('hrd.joblist.store');
    Route::get('/joblist/{id}', [JobListController::class, 'show'])->name('hrd.joblist.show');
    Route::post('/joblist/{id}', [JobListController::class, 'update'])->name('hrd.joblist.update');
    // Inline update (used by DataTable inline controls)
    Route::post('/joblist/{id}/inline-update', [JobListController::class, 'inlineUpdate'])->name('hrd.joblist.inline_update');
    Route::delete('/joblist/{id}', [JobListController::class, 'destroy'])->name('hrd.joblist.destroy');
    // Mark as read (dibaca)
    Route::post('/joblist/{id}/dibaca', [JobListController::class, 'markRead'])->name('hrd.joblist.mark_read');

    Route::prefix('libur')->name('hrd.libur.')->middleware(['auth'])->group(function () {
        Route::get('/', [PengajuanLiburController::class, 'index'])->name('index');
        Route::post('/', [PengajuanLiburController::class, 'store'])->name('store');
        // Must be registered before /{id}, otherwise "check-capacity" is captured as an id
        Route::get('/check-capacity', [PengajuanLiburController::class, 'checkCapacity'])->name('check_capacity');
        Route::get('/hari-masuk-tersedia', [PengajuanLiburController::class, 'hariMasukTersedia'])->name('hari_masuk_tersedia');
        Route::get('/{id}', [PengajuanLiburController::class, 'show'])->name('show');
        Route::get('/{id}/approval-status', [PengajuanLiburController::class, 'getApprovalStatus'])->name('approval.status');
        Route::put('/{id}/manager', [PengajuanLiburController::class, 'persetujuanManager'])->name('manager.approve');
        Route::put('/{id}/hrd', [PengajuanLiburController::class, 'persetujuanHRD'])->name('hrd.approve');
    });
});

Route::get('/api/hrd/employees', [EmployeeController::class, 'searchForSelect2'])->middleware('auth');
