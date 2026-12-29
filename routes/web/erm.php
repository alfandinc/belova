<?php

use App\Http\Controllers\API\LabNotificationController;
use App\Http\Controllers\ERMDashboardController;
use App\Http\Controllers\ERM\AlergiController;
use App\Http\Controllers\ERM\AlurPelayananController;
use App\Http\Controllers\ERM\AsesmenController;
use App\Http\Controllers\ERM\AsesmenPerawatController;
use App\Http\Controllers\ERM\AturanPakaiController;
use App\Http\Controllers\ERM\CPPTController;
use App\Http\Controllers\ERM\ElabController;
use App\Http\Controllers\ERM\EradiologiController;
use App\Http\Controllers\ERM\EresepController;
use App\Http\Controllers\ERM\HasilSkincheckController;
use App\Http\Controllers\ERM\IcPendaftaranController;
use App\Http\Controllers\ERM\JasaMedisController;
use App\Http\Controllers\ERM\LabConfigController;
use App\Http\Controllers\ERM\LabKategoriController;
use App\Http\Controllers\ERM\LabPaketController;
use App\Http\Controllers\ERM\LabTestController;
use App\Http\Controllers\ERM\ListAntrianController;
use App\Http\Controllers\ERM\McuController;
use App\Http\Controllers\ERM\NotificationController;
use App\Http\Controllers\ERM\PasienController;
use App\Http\Controllers\ERM\PasienMerchandiseController;
use App\Http\Controllers\ERM\PasienMergeController;
use App\Http\Controllers\ERM\RadiologiMasterController;
use App\Http\Controllers\ERM\RawatJalanController;
use App\Http\Controllers\ERM\ResepCatatanController;
use App\Http\Controllers\ERM\RiwayatKunjunganController;
use App\Http\Controllers\ERM\SatuanController;
use App\Http\Controllers\ERM\SlimmingController;
use App\Http\Controllers\ERM\SpkController;
use App\Http\Controllers\ERM\StatisticController;
use App\Http\Controllers\ERM\SuratIstirahatController;
use App\Http\Controllers\ERM\TindakanController;
use App\Http\Controllers\ERM\VaksinController;
use App\Http\Controllers\ERM\VisitationController;
use App\Http\Controllers\Insiden\LaporanInsidenController;
use App\Http\Controllers\Marketing\KategoriTindakanController;
use App\Http\Controllers\Marketing\KodeTindakanController;
use App\Models\User;
use App\Services\ERM\MerchandiseStockService;
use Illuminate\Support\Facades\Route;

/*
| ERM: pasien, kunjungan, asesmen, resep, lab, radiologi, tindakan, surat.
*/

Route::middleware('auth')->group(function () {
    Route::get('/erm', [ERMDashboardController::class, 'index'])->middleware('role:Dokter|Perawat|Pendaftaran|Admin|Farmasi|Beautician|Lab|Finance|Manager')->name('erm.dashboard');
});

// Shared "Daftarkan Kunjungan" modal: the ERM roles plus Marketing (registers visits from a CRM follow up)
Route::prefix('erm')->middleware('role:Dokter|Perawat|Pendaftaran|Admin|Farmasi|Beautician|Lab|Finance|Kasir|Marketing|Manager')->group(function () {
    Route::get('/pasiens/select2', [PasienController::class, 'select2'])->name('erm.pasiens.select2');
    Route::post('/visitations', [VisitationController::class, 'store'])->name('erm.visitations.store');
    Route::get('/visitations/referral-context', [VisitationController::class, 'referralContext'])->name('erm.visitations.referral-context');
    Route::get('/visitation/cek-antrian', [VisitationController::class, 'cekAntrian'])->name('erm.visitations.cekAntrian');
    Route::get('/rawatjalans/queue-calendar', [RawatJalanController::class, 'queueCalendar'])->name('erm.rawatjalans.queueCalendar');
    // Tahap Pelayanan shared by Rawat Jalan, Billing and E-Resep
    Route::get('/alur-pelayanan/summary', [AlurPelayananController::class, 'summary'])->name('erm.alur-pelayanan.summary');
    Route::get('/alur-pelayanan/list', [AlurPelayananController::class, 'list'])->name('erm.alur-pelayanan.list');
    Route::get('/alur-pelayanan/{visitation}/timeline', [AlurPelayananController::class, 'timeline'])->name('erm.alur-pelayanan.timeline');
    Route::get('/alur-pelayanan/{visitation}/tagihan', [AlurPelayananController::class, 'tagihan'])->name('erm.alur-pelayanan.tagihan');
});

Route::prefix('erm')->middleware('role:Dokter|Perawat|Pendaftaran|Admin|Farmasi|Beautician|Lab|Finance|Kasir|Manager')->group(function () {
    // Dokter to Perawat notification
    Route::post('/send-notif-perawat', [RawatJalanController::class, 'sendNotifToPerawat'])->middleware('auth');
    Route::post('/send-notif-dokter', [RawatJalanController::class, 'sendNotifToDokter'])->middleware('auth');
    Route::get('/get-notif', [RawatJalanController::class, 'getNotif'])->middleware('auth');
    Route::post('/notif-mark-read', [RawatJalanController::class, 'markNotifRead'])->middleware('auth')->name('erm.rawatjalans.notification-mark-read');
    Route::post('/notif-mark-all-read', [RawatJalanController::class, 'markAllNotifRead'])->middleware('auth')->name('erm.rawatjalans.notification-mark-all-read');
    Route::get('/notif-unread-count', [RawatJalanController::class, 'notificationUnreadCount'])->middleware('auth')->name('erm.rawatjalans.notification-unread-count');
    Route::get('/notif-history', [RawatJalanController::class, 'notificationHistory'])->middleware('auth')->name('erm.rawatjalans.notification-history');

    // Allow ERM pages to search kode tindakan and fetch bundled obats without requiring Marketing role
    Route::get('/kodetindakan/search', [KodeTindakanController::class, 'search']);
    Route::get('/kodetindakan/{id}/obats', [KodeTindakanController::class, 'getObats']);

    // Kategori Tindakan routes (marketing master data)
    Route::get('/marketing/kategori-tindakan', [KategoriTindakanController::class, 'index'])->name('marketing.kategori.index');
    Route::post('/marketing/kategori-tindakan', [KategoriTindakanController::class, 'store'])->name('marketing.kategori.store');
    Route::delete('/marketing/kategori-tindakan/{id}', [KategoriTindakanController::class, 'destroy'])->name('marketing.kategori.destroy');

    // Inform consent text of a kategori (used by paket that pick it and have no own text)
    Route::get('/marketing/kategori-tindakan/{id}/consent', [KategoriTindakanController::class, 'consent'])->name('marketing.kategori.consent');
    Route::post('/marketing/kategori-tindakan/{id}/consent', [KategoriTindakanController::class, 'saveConsent'])->name('marketing.kategori.consent.save');
    Route::post('/marketing/kategori-tindakan/import', [KategoriTindakanController::class, 'importPreview'])->name('marketing.kategori.import.preview');
    Route::post('/marketing/kategori-tindakan/import/apply', [KategoriTindakanController::class, 'importApply'])->name('marketing.kategori.import.apply');

    // Select2 search for kategori (used by kode tindakan form)
    Route::get('/erm/kategori-tindakan/search', [KategoriTindakanController::class, 'search'])->name('marketing.kategori.search');

    // Bulk activate/deactivate (Admin)
    Route::post('/kodetindakan/action/bulk-set-active', [KodeTindakanController::class, 'bulkSetActive'])->middleware('role:Admin');
    Route::post('/marketing/kodetindakan/import', [KodeTindakanController::class, 'importCsv'])->middleware('role:Admin');

    // Allow ERM pages to get kode tindakan details (includes hpp)
    Route::get('/kodetindakan/{id}', [KodeTindakanController::class, 'show']);

    // AJAX: Get allow_post value for InformConsent
    Route::get('/inform-consent/{id}/get', [TindakanController::class, 'getInformConsentAllowPost']);

    // Pasien Management
    Route::get('/pasiens/create', [PasienController::class, 'create'])->name('erm.pasiens.create');
    Route::post('/pasiens', [PasienController::class, 'store'])->name('erm.pasiens.store');
    Route::put('/pasiens/{id}', [PasienController::class, 'update'])->name('erm.pasiens.update');
    Route::post('/pasiens/{id}/update-status', [PasienController::class, 'updateStatus'])->name('erm.pasiens.update-status');
    Route::post('/pasiens/{id}/update-status-akses', [PasienController::class, 'updateStatusAkses'])->name('erm.pasiens.update-status-akses');
    Route::post('/pasiens/{id}/update-status-review', [PasienController::class, 'updateStatusReview'])->name('erm.pasiens.update-status-review');
    Route::post('/pasiens/{id}/update-status-combined', [PasienController::class, 'updateStatusCombined'])->name('erm.pasiens.update-status-combined');
    Route::delete('/pasiens/{id}', [PasienController::class, 'destroy'])->name('erm.pasiens.destroy');
    Route::get('/erm/pasien/{id}', [PasienController::class, 'show'])->name('erm.pasien.show');

    // Visitation
    Route::get('/pasiens', [PasienController::class, 'index'])->name('erm.pasiens.index');
    Route::get('/pasiens/check-identity-number', [PasienController::class, 'checkIdentityNumber'])->name('erm.pasiens.check-identity-number');
    Route::get('/pasiens/check-duplicate-name-birthdate', [PasienController::class, 'checkDuplicateNameBirthdate'])->name('erm.pasiens.check-duplicate-name-birthdate');
    Route::get('/pasiens/marketplace/check-duplicate', [PasienController::class, 'checkMarketplaceDuplicate'])->name('erm.pasiens.marketplace.check-duplicate');
    Route::get('/pasiens/duplicates', [PasienMergeController::class, 'duplicates'])->name('erm.pasiens.duplicates');
    Route::post('/pasiens/merge', [PasienMergeController::class, 'merge'])->name('erm.pasiens.merge');
    Route::post('/visitations/produk', [VisitationController::class, 'storeProduk'])->name('erm.visitations.produk.store');
    Route::post('/visitations/lab', [VisitationController::class, 'storeLab'])->name('erm.visitations.lab.store');
    Route::post('/visitations/marketplace', [VisitationController::class, 'storeMarketplace'])->name('erm.visitations.marketplace.store');

    Route::get('/rawatjalans',[RawatJalanController::class, 'index'])->name('erm.rawatjalans.index');
    Route::get('/rawatjalans/assets/index.js', [RawatJalanController::class, 'assetsJs'])->name('erm.rawatjalans.assets.js');
    Route::get('/rawatjalans/modals/common', [RawatJalanController::class, 'commonModals'])->name('erm.rawatjalans.modals.common');
    Route::get('/rawatjalans/modals/screening-batuk', [RawatJalanController::class, 'screeningBatukModals'])->name('erm.rawatjalans.modals.screeningBatuk');
    Route::get('/rawatjalans/modals/screening-vaksin', [RawatJalanController::class, 'screeningVaksinModals'])->name('erm.rawatjalans.modals.screeningVaksin');
    Route::get('/rawatjalans/stats', [RawatJalanController::class, 'getStats'])->name('erm.rawatjalans.stats');
    Route::post('/rawatjalans/update-metode', [RawatJalanController::class, 'updateMetodeBayar'])->name('erm.rawatjalans.updateMetodeBayar');
    Route::post('/rawatjalans/update-referral', [RawatJalanController::class, 'updateReferral'])->name('erm.rawatjalans.updateReferral');
    Route::get('/rawatjalans/rujuks', [RawatJalanController::class, 'listRujuks'])->name('erm.rawatjalans.rujuks');
    Route::get('/rujuk/{id}/surat', [RawatJalanController::class, 'printRujukSurat'])->name('erm.rujuk.surat');
    Route::get('/rawatjalans/lab-permintaan', [RawatJalanController::class, 'listLabPermintaan'])->name('erm.rawatjalans.labpermintaan');
    Route::get('/rawatjalans/lab-permintaan/visitation/{visitationId}', [RawatJalanController::class, 'labPermintaanByVisitation'])->name('erm.rawatjalans.labpermintaan.visitation');
    Route::get('/rawatjalans/patients/{pasienId}/visit-history', [RawatJalanController::class, 'patientVisitHistory'])->name('erm.rawatjalans.patientVisitHistory');
    Route::post('/rawatjalans/create', [RawatJalanController::class, 'store'])->name('erm.rawatjalans.store');
    Route::get('/cek-antrian', [RawatJalanController::class, 'cekAntrian'])->name('erm.rawatjalans.cekAntrian');

    // AJAX: Get list of visitations by status for Rawat Jalan stats modal
    Route::get('/rawatjalans/list-by-status', [RawatJalanController::class, 'listByStatus']);

    // AJAX: Restore visitation status from dibatalkan (7) to tidak datang (0)
    Route::post('/rawatjalans/restore-status', [RawatJalanController::class, 'restoreStatus']);

    // AJAX: Permanently delete a visitation that is in 'dibatalkan' status (7)
    Route::post('/rawatjalans/force-destroy', [RawatJalanController::class, 'forceDestroy'])->name('erm.rawatjalans.forceDestroy');

    // Asesmen
    Route::get('asesmendokter/{visitation}/create', [AsesmenController::class, 'create'])->name('erm.asesmendokter.create');
    Route::post('asesmendokter/store', [AsesmenController::class, 'store'])->name('erm.asesmendokter.store');

    // asesmen perawat
    Route::get('asesmenperawat/{visitation}/create', [AsesmenPerawatController::class, 'create'])->name('erm.asesmenperawat.create');
    Route::post('asesmenperawat/store', [AsesmenPerawatController::class, 'store'])->name('erm.asesmenperawat.store');

    // screening batuk
    Route::post('screening/batuk/store', [RawatJalanController::class, 'storeScreeningBatuk'])->name('erm.screening.batuk.store');
    Route::get('screening/batuk/{visitation}', [RawatJalanController::class, 'getScreeningBatuk'])->name('erm.screening.batuk.get');
    Route::put('screening/batuk/update/{id}', [RawatJalanController::class, 'updateScreeningBatuk'])->name('erm.screening.batuk.update');

    // screening vaksin
    Route::post('screening/vaksin/store', [RawatJalanController::class, 'storeScreeningVaksin'])->name('erm.screening.vaksin.store');
    Route::get('screening/vaksin/{visitation}', [RawatJalanController::class, 'getScreeningVaksin'])->name('erm.screening.vaksin.get');
    Route::put('screening/vaksin/update/{id}', [RawatJalanController::class, 'updateScreeningVaksin'])->name('erm.screening.vaksin.update');

    // CPPT
    Route::get('cppt/{visitation_id}/create', [CPPTController::class, 'create'])->name('erm.cppt.create');
    Route::post('cppt/store', [CPPTController::class, 'store'])->name('erm.cppt.store');
    Route::post('cppt/{id}/mark-read', [CPPTController::class, 'markAsRead'])->name('erm.cppt.mark-read');
    Route::get('/cppt/history-json/{visitation}', [CPPTController::class, 'historyJson']);
    Route::post('cppt/{id}/update', [CPPTController::class, 'update']);
    Route::post('cppt/mark-all-read/{visitationId}', [CPPTController::class, 'markAllAsRead']);

    // E Resep Dokter
    Route::get('eresep/{visitation_id}/create', [EresepController::class, 'create'])->name('erm.eresep.create');
    Route::get('eresep/{visitation_id}/invoice-lock-status', [EresepController::class, 'invoiceLockStatus'])->name('erm.eresep.invoice-lock-status');

    // Dokter asks farmasi to transfer obat that are short in the resep gudang but available in another gudang
    Route::post('eresep/{visitation_id}/minta-transfer-stok', [EresepController::class, 'mintaTransferStok'])->name('erm.eresep.minta-transfer-stok');
    Route::post('/resep/non-racikan', [EresepController::class, 'storeNonRacikan'])->name('resep.nonracikan.store');
    Route::post('/resep/racikan', [EresepController::class, 'storeRacikan'])->name('resep.racikan.store');
    Route::delete('/resep/nonracikan/{id}', [EresepController::class, 'destroyNonRacikan'])->name('resep.nonracikan.destroy');
    Route::delete('/resep/racikan/{racikanKe}', [EresepController::class, 'destroyRacikan'])->name('resep.racikan.destroy');
    Route::put('resep/nonracikan/{id}', [EresepController::class, 'updateNonRacikan'])->name('resep.nonracikan.update');
    Route::put('/resep/racikan/{racikanKe}', [EresepController::class, 'updateRacikan'])->name('resep.racikan.update');

    // E Resep Farmasi
    Route::get('/eresepfarmasi', [EresepController::class, 'index'])->name('erm.eresepfarmasi.index');
    Route::get('eresepfarmasi/{visitation_id}/create', [EresepController::class, 'farmasicreate'])->name('erm.eresepfarmasi.create');
    Route::post('/resepfarmasi/non-racikan', [EresepController::class, 'farmasistoreNonRacikan'])->name('resepfarmasi.nonracikan.store');
    Route::post('/resepfarmasi/racikan', [EresepController::class, 'farmasistoreRacikan'])->name('resepfarmasi.racikan.store');
    Route::delete('/resepfarmasi/nonracikan/{id}', [EresepController::class, 'farmasidestroyNonRacikan'])->name('resepfarmasi.nonracikan.destroy');
    Route::delete('/resepfarmasi/racikan/{racikanKe}', [EresepController::class, 'farmasidestroyRacikan'])->name('resepfarmasi.racikan.destroy');
    Route::put('resepfarmasi/nonracikan/{id}', [EresepController::class, 'farmasiupdateNonRacikan'])->name('resepfarmasi.nonracikan.update');
    Route::put('/resepfarmasi/racikan/{racikanKe}', [EresepController::class, 'farmasiupdateRacikan'])->name('resepfarmasi.racikan.update');

    Route::get('/eresepfarmasi/{visitation_id}/json', [EresepController::class, 'getFarmasiResepJson'])->name('erm.eresepfarmasi.json');

    // Stok the visit's resep still lacks in the resep gudang (transfer / kosong / ED), shown before submit
    Route::get('/eresepfarmasi/{visitation_id}/cek-stok', [EresepController::class, 'cekStokResep'])->name('erm.eresepfarmasi.cek-stok');
    Route::post('/eresepfarmasi/{visitation_id}/copy-from-dokter', [EresepController::class, 'copyFromDokter'])->name('erm.eresepfarmasi.copyfromdokter');

    Route::post('/eresepfarmasi/{visitation_id}/selesai', [EresepController::class, 'markResepFarmasiSelesai'])->name('erm.eresepfarmasi.selesai');

    Route::get('/eresepfarmasi/{visitation_id}/print', [EresepController::class, 'printResep'])->name('erm.eresepfarmasi.print');

    Route::post('/eresepfarmasi/copy-from-history', [EresepController::class, 'copyFromHistoryFarmasi'])->name('erm.eresepfarmasi.copyfromhistory');
    Route::post('/eresep/copy-from-history', [EresepController::class, 'copyFromHistory'])->name('erm.eresep.copyfromhistory');

    // Notification Routes
    Route::get('/check-notifications', [NotificationController::class, 'checkNewNotifications'])->name('erm.check.notifications');
    Route::post('/notify-pasien-keluar', [NotificationController::class, 'notifyPasienKeluar'])->name('erm.notify.pasien.keluar');

    // Return old notifications (used by Farmasi "Old Notifications" modal)
    Route::get('/farmasi/notifications/old', [NotificationController::class, 'oldNotifications'])->name('erm.farmasi.notifications.old');

    // Return unread count (used by Farmasi "Old Notifications" button badge)
    Route::get('/farmasi/notifications/old-count', [NotificationController::class, 'oldNotificationsUnreadCount'])->name('erm.farmasi.notifications.old.count');

    // Mark single notification as read
    Route::post('/farmasi/notifications/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('erm.farmasi.notifications.markread');

    // Mark all notifications as read
    Route::post('/farmasi/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('erm.farmasi.notifications.markallread');

    // Paket Racikan Routes (picker in e-resep; master page is under /erm/master/paket-racikan)
    Route::get('/paket-racikan/list', [EresepController::class, 'getPaketRacikanList'])->name('erm.paket-racikan.list');
    Route::post('/paket-racikan/copy', [EresepController::class, 'copyFromPaketRacikan'])->name('erm.paket-racikan.copy');

    // Farmasi-specific copy endpoint: copy paket racikan into resep farmasi
    Route::post('/paket-racikan/copy-farmasi', [EresepController::class, 'copyFromPaketRacikanToFarmasi'])->name('erm.paket-racikan.copy.farmasi');
    Route::post('/paket-racikan/store', [EresepController::class, 'storePaketRacikan'])->name('erm.paket-racikan.store');
    Route::put('/paket-racikan/{id}', [EresepController::class, 'updatePaketRacikan'])->name('erm.paket-racikan.update');
    Route::delete('/paket-racikan/{id}', [EresepController::class, 'deletePaketRacikan'])->name('erm.paket-racikan.delete');

    Route::get('/eresepfarmasi/{visitation_id}/print-etiket', [EresepController::class, 'printEtiket'])->name('erm.eresepfarmasi.print-etiket');

    // Etiket Biru Routes
    Route::get('/eresepfarmasi/{visitation_id}/get-obat', [EresepController::class, 'getVisitationObat'])->name('erm.eresepfarmasi.get-visitation-obat');
    Route::post('/eresepfarmasi/etiket-biru/print', [EresepController::class, 'printEtiketBiru'])->name('erm.eresepfarmasi.etiket-biru.print');

    // Statistik Farmasi Routes
    Route::get('/statistic/summary', [StatisticController::class, 'summary'])->name('erm.statistic.summary');

    Route::post('/edukasi-obat/store', [EresepController::class, 'storeEdukasiObat'])->name('edukasi.obat.store');
    Route::get('/edukasi-obat/{visitationId}/data', [EresepController::class, 'getEdukasiObat'])->name('edukasi.obat.data');
    Route::get('/edukasi-obat/{visitationId}/print', [EresepController::class, 'printEdukasiObat'])->name('edukasi.obat.print');
    Route::get('/resep/dokter/{visitationId}/get', [EresepController::class, 'getResepDokterByVisitation'])->name('resep.dokter.get');
    Route::get('/resep/farmasi/{pasienId}', [EresepController::class, 'getRiwayatFarmasi'])->name('resep.farmasi.get');

    // Riwayat Farmasi
    Route::get('/riwayat-resep/dokter/{pasienId}', [EresepController::class, 'getRiwayatDokter'])->name('resep.historydokter');
    Route::get('/riwayat-resep/farmasi/{pasienId}', [EresepController::class, 'getRiwayatFarmasi'])->name('resep.historyfarmasi');
    Route::post('/resep/catatan/store', [ResepCatatanController::class, 'store'])->name('resep.catatan.store');

    // Alergi
    Route::post('/pasiens/{visitation}/alergi', [AlergiController::class, 'store'])->name('erm.alergi.store');
    Route::get('/pasiens/{visitation}/alergi', [AlergiController::class, 'current'])->name('erm.alergi.current');
    Route::get('/alergi/zat-aktif/search', [AlergiController::class, 'searchZatAktif'])->name('erm.alergi.zataktif.search');

    // Radiologi
    Route::get('/eradiologi/{visitation_id}/create', [EradiologiController::class, 'create'])->name('erm.eradiologi.create');
    Route::post('/eradiologi/store', [EradiologiController::class, 'store'])->name('erm.eradiologi.store');
    Route::get('/eradiologi/tests/data', [EradiologiController::class, 'getRadiologiTestData'])->name('erm.eradiologi.tests.data');
    Route::get('/eradiologi/{visitation_id}/requests/data', [EradiologiController::class, 'getRadiologiPermintaanData'])->name('erm.eradiologi.requests.data');
    Route::delete('/eradiologi/permintaan/{id}', [EradiologiController::class, 'destroy'])->name('erm.eradiologi.destroy');
    Route::put('/eradiologi/permintaan/{id}/status', [EradiologiController::class, 'updateStatus'])->name('erm.eradiologi.update-status');
    Route::post('/eradiologi/permintaan/bulk-delete', [EradiologiController::class, 'bulkDelete'])->name('erm.eradiologi.bulk-delete');
    Route::post('/eradiologi/permintaan/sync', [EradiologiController::class, 'sync'])->name('erm.eradiologi.sync');
    Route::get('/eradiologi/patient/{pasien_id}/history', [EradiologiController::class, 'patientHistory'])->name('erm.eradiologi.patient.history');
    Route::get('/eradiologi/visitation/{visitation_id}/detail', [EradiologiController::class, 'visitationDetail'])->name('erm.eradiologi.visitation.detail');
    Route::get('/eradiologi/{visitation_id}/print', [EradiologiController::class, 'printPermintaan'])->name('erm.eradiologi.print');
    Route::get('/eradiologi/{visitation_id}/dokumen/data', [EradiologiController::class, 'getRadiologiDokumenData'])->name('erm.eradiologi.dokumen.data');
    Route::post('/eradiologi/hasil/upload', [EradiologiController::class, 'uploadRadiologiHasil'])->name('erm.eradiologi.hasil.upload');
    Route::get('/eradiologi/hasil/{id}', [EradiologiController::class, 'getRadiologiHasilDetails'])->name('erm.eradiologi.hasil.detail');
    Route::delete('/eradiologi/hasil/{id}', [EradiologiController::class, 'destroyRadiologiHasil'])->middleware('role:Admin')->name('erm.eradiologi.hasil.destroy');
    Route::put('/eradiologi/hasil/{id}/deskripsi', [EradiologiController::class, 'updateRadiologiHasilDescription'])->name('erm.eradiologi.hasil.update-deskripsi');

    // Lab
    Route::get('/elab/{visitation_id}/create', [ElabController::class, 'create'])->name('erm.elab.create');
    Route::post('/elab/store', [ElabController::class, 'store'])->name('erm.elab.store');
    Route::get('/elab/{visitation_id}/requests/data', [ElabController::class, 'getLabPermintaanData'])->name('erm.elab.requests.data');
    Route::get('/elab/patient/{pasien_id}/history', [ElabController::class, 'getPatientLabHistory'])->name('erm.elab.patient.history');
    Route::get('/elab/visitation/{visitation_id}/detail', [ElabController::class, 'getVisitationLabDetail'])->name('erm.elab.visitation.detail');
    Route::delete('/elab/permintaan/{id}', [ElabController::class, 'destroy'])->name('erm.elab.destroy');
    Route::put('/elab/permintaan/{id}/status', [ElabController::class, 'updateStatus'])->name('erm.elab.update-status');
    Route::post('/elab/permintaan/bulk-update', [ElabController::class, 'bulkUpdate'])->name('erm.elab.bulk-update');
    Route::get('/elab/{visitation_id}/hasil-lis/data', [ElabController::class, 'getHasilLisData'])->name('erm.elab.hasil-lis.data');
    Route::get('/elab/hasil-lis/{visitation_id}', [ElabController::class, 'getHasilLisDetails'])->name('erm.elab.hasil-lis.detail');
    Route::get('/elab/hasil-lis/{visitation_id}/pdf', [ElabController::class, 'generateHasilLisPdf'])->name('erm.elab.hasil-lis.pdf');
    Route::get('/elab/lembar-monitoring/{pasien_id}/pdf', [ElabController::class, 'generateLembarMonitoringPdf'])->name('erm.elab.lembar-monitoring.pdf');
    Route::get('/elab/{visitation_id}/hasil-eksternal/data', [ElabController::class, 'getHasilEksternalData'])->name('erm.elab.hasil-eksternal.data');
    Route::get('/elab/hasil-eksternal/{id}', [ElabController::class, 'getHasilEksternalDetail'])->name('erm.elab.hasil-eksternal.detail');
    Route::post('/elab/hasil-eksternal/store', [ElabController::class, 'storeHasilEksternal'])->name('erm.elab.hasil-eksternal.store');
    Route::post('/elab/hasil-lis/store', [ElabController::class, 'storeHasilLis'])->name('erm.elab.hasil-lis.store');

    // Lab notifications (completed tests polling)
    Route::get('/elab/notifications/completed', [LabNotificationController::class, 'completed'])->name('erm.elab.notifications.completed');

    // Tindakan & Inform Consent
    Route::get('/tindakan/{visitation_id}/create', [TindakanController::class, 'create'])->name('erm.tindakan.create');
    Route::get('/tindakan/data/{spesialisasi_id}', [TindakanController::class, 'getTindakanData'])->name('erm.tindakan.data');
    Route::get('/tindakan/inform-consent/{id}', [TindakanController::class, 'informConsent'])->name('erm.tindakan.inform-consent');
    Route::get('/tindakan/{id}/prices', [TindakanController::class, 'getPrices']);
    Route::get('/tindakan/{id}/multi-visit-status', [TindakanController::class, 'getMultiVisitStatus']);
    Route::get('/tindakan/{id}/exists-in-visitation', [TindakanController::class, 'existsInVisitation']);
    Route::post('/tindakan/inform-consent/save', [TindakanController::class, 'saveInformConsent'])->name('erm.tindakan.inform-consent.save');

    // Inform consent filled after the tindakan was added (no new riwayat / billing)
    Route::post('/tindakan/riwayat/{id}/inform-consent', [TindakanController::class, 'saveRiwayatInformConsent'])->name('erm.tindakan.riwayat.inform-consent');
    Route::post('/tindakan/riwayat/{id}/inform-consent/preview', [TindakanController::class, 'previewRiwayatInformConsent'])->name('erm.tindakan.riwayat.inform-consent.preview');
    Route::get('/tindakan/history/{visitation}', [TindakanController::class, 'getRiwayatTindakanHistory'])->name('tindakan.history');

    // Print detail riwayat tindakan (grouped by visitation for the same patient)
    Route::get('/tindakan/history/{visitation}/print-detail', [TindakanController::class, 'printHistoryDetail'])->name('erm.tindakan.history.print');

    Route::post('/tindakan/upload-foto/{id}', [TindakanController::class, 'uploadFoto'])->name('erm.tindakan.upload-foto');

    // Slimming
    Route::get('/slimming/{visitation_id}/create', [SlimmingController::class, 'create'])->name('erm.slimming.create');
    Route::post('/slimming/store', [SlimmingController::class, 'store'])->name('erm.slimming.store');
    Route::get('/slimming/{visitation_id}/data', [SlimmingController::class, 'data'])->name('erm.slimming.data');
    Route::get('/slimming/cetak/{slimming}', [SlimmingController::class, 'print'])->name('erm.slimming.print');
    Route::get('/slimming/{visitation_id}/rapor', [SlimmingController::class, 'rapor'])->name('erm.slimming.rapor');
    Route::get('/slimming/{visitation_id}/riwayat-tindakan', [SlimmingController::class, 'riwayatTindakan'])->name('erm.slimming.riwayat-tindakan');
    Route::delete('/slimming/data/{slimming}',[SlimmingController::class, 'destroy'])->name('erm.slimming.destroy');
    Route::post('/slimming/pemakaian/{riwayat}', [SlimmingController::class, 'updatePemakaian'])->name('erm.slimming.pemakaian');

    // Vaksin & MCU (pages not built yet)
    Route::get('/vaksin/{visitation_id}/create', [VaksinController::class, 'create'])->name('erm.vaksin.create');
    Route::get('/mcu/{visitation_id}/create', [McuController::class, 'create'])->name('erm.mcu.create');

    // SPK Routes (Old system - keep for backward compatibility)
    Route::get('/tindakan/spk/by-riwayat/{riwayat_id}', [TindakanController::class, 'getSpkDataByRiwayat'])->name('erm.tindakan.spk.byriwayat');
    Route::post('/tindakan/spk/save', [TindakanController::class, 'saveSpk'])->name('erm.tindakan.spk.save');
    Route::get('/spk/create', [TindakanController::class, 'spkCreate'])->name('erm.spk.create');
    Route::get('/spk/modal', [TindakanController::class, 'spkModal'])->name('erm.spk.modal');

    // Riwayat Kunjungan
    Route::get('/riwayat-kunjungan/{pasien}', [RiwayatKunjunganController::class, 'index'])->name('erm.riwayatkunjungan.index');

    Route::get('/resume-medis/{visitation}', [RiwayatKunjunganController::class, 'resumeMedis'])->middleware('role:' . RiwayatKunjunganController::ROLE_RESUME)->name('resume.medis');
    Route::get('/riwayatkunjungan/{visitation}/get-data-diagnosis', [RiwayatKunjunganController::class, 'getDataDiagnosis']);
    Route::post('/riwayatkunjungan/store-surat-diagnosis', [RiwayatKunjunganController::class, 'storeSuratDiagnosis'])->middleware('role:' . SuratIstirahatController::ROLE_PEMBUAT);
    Route::get('/riwayatkunjungan/{visitation}/print-surat-diagnosis', [RiwayatKunjunganController::class, 'printSuratDiagnosis'])->name('riwayatkunjungan.print-surat-diagnosis');
    Route::delete('/riwayatkunjungan/{visitation}/surat-diagnosis', [RiwayatKunjunganController::class, 'hapusSuratDiagnosis'])->name('riwayatkunjungan.hapus-surat-diagnosis');
    Route::get('/riwayatkunjungan/{pasien}/get-data-diagnosis-table', [RiwayatKunjunganController::class, 'getDataDiagnosisTable'])->name('riwayatkunjungan.get-data-diagnosis-table');
    Route::get('/riwayatkunjungan/{visitation}/print-surat-diagnosis-en', [RiwayatKunjunganController::class, 'printSuratDiagnosisEn'])->name('riwayatkunjungan.print-surat-diagnosis-en');

    // Antrian
    Route::get('/listantrian', [ListAntrianController::class, 'index']);

    // Surat Istirahat & Surat Mondok (Combined)
    Route::get('/surat/{pasien_id}', [SuratIstirahatController::class, 'index'])->name('erm.suratistirahat.index');
    Route::post('/surat', [SuratIstirahatController::class, 'store'])->middleware('role:' . SuratIstirahatController::ROLE_PEMBUAT)->name('erm.suratistirahat.store');
    Route::get('/surat-istirahat/{id}', [SuratIstirahatController::class, 'suratIstirahat'])->name('surat.istirahat');
    Route::delete('/surat-istirahat/{id}', [SuratIstirahatController::class, 'destroy'])->name('erm.suratistirahat.destroy');

    // Surat Sehat routes
    Route::get('/suratsehat-data/{pasien_id}', [SuratIstirahatController::class, 'getSehatData'])->name('erm.suratsehat.data');
    Route::post('/suratsehat', [SuratIstirahatController::class, 'storeSehat'])->middleware('role:' . SuratIstirahatController::ROLE_PEMBUAT)->name('erm.suratsehat.store');
    Route::get('/surat-sehat/{id}', [SuratIstirahatController::class, 'suratSehat'])->name('surat.sehat');
    Route::delete('/surat-sehat/{id}', [SuratIstirahatController::class, 'destroySehat'])->name('erm.suratsehat.destroy');

    // Surat Mondok routes
    Route::get('/suratmondok-data/{pasien_id}', [SuratIstirahatController::class, 'getMondokData'])->name('erm.suratmondok.data');
    Route::post('/suratmondok', [SuratIstirahatController::class, 'storeMondok'])->middleware('role:' . SuratIstirahatController::ROLE_PEMBUAT)->name('erm.suratmondok.store');
    Route::get('/surat-mondok/{id}', [SuratIstirahatController::class, 'suratMondok'])->name('surat.mondok');
    Route::delete('/surat-mondok/{id}', [SuratIstirahatController::class, 'destroyMondok'])->name('erm.suratmondok.destroy');
    Route::get('/suratmondok/asesmen-data/{visitation_id}', [SuratIstirahatController::class, 'getAsesmenData'])->name('erm.suratmondok.asesmen-data');

    // Submit Billing Obat
    Route::post('/resepfarmasi/submit', [EResepController::class, 'submitResep'])->name('resepfarmasi.submit');

    Route::post('/rawatjalans/batalkan', [RawatJalanController::class, 'batalkan']);
    Route::post('/rawatjalans/edit-antrian', [RawatJalanController::class, 'editAntrian']);

    // Batalkan (delete) riwayat tindakan
    Route::delete('/tindakan/riwayat/{id}', [TindakanController::class, 'destroyRiwayatTindakan'])->name('erm.tindakan.riwayat.destroy');

    // SOP route
    Route::get('/tindakan/{id}/sop-list', [TindakanController::class, 'getSopList']);

    Route::post('/rujuk', [VisitationController::class, 'storeRujuk'])->name('erm.rujuk.store');
});

// Merchandise: viewing follows the pages that have a Merchandise button (ERM + Billing)
Route::prefix('erm')->middleware('role:' . implode('|', MerchandiseStockService::VIEW_ROLES))->group(function () {
    Route::get('/merchandises/catalog', [PasienMerchandiseController::class, 'catalog'])->name('erm.merchandises.catalog');
    Route::get('/merchandises/{id}/stock-history', [PasienMerchandiseController::class, 'stockHistory'])->name('erm.merchandises.stock-history');
    Route::get('/pasien/{pasien}/merchandises', [RawatJalanController::class, 'getPasienMerchandises'])->name('erm.pasien.merchandises');
    Route::get('/pasiens/{id}/merchandises', [PasienMerchandiseController::class, 'index'])->name('erm.pasiens.merchandises.index');
});

// Merchandise: giving to a patient and other stock out
Route::prefix('erm')->middleware('role:' . implode('|', MerchandiseStockService::GIVE_ROLES))->group(function () {
    Route::post('/pasiens/{id}/merchandises', [PasienMerchandiseController::class, 'store'])->name('erm.pasiens.merchandises.store');
    Route::put('/pasiens/{id}/merchandises/{pmId}', [PasienMerchandiseController::class, 'update'])->name('erm.pasiens.merchandises.update');
    Route::delete('/pasiens/{id}/merchandises/{pmId}', [PasienMerchandiseController::class, 'destroy'])->name('erm.pasiens.merchandises.destroy');
    Route::post('/rawatjalans/merchandise-stock-out', [RawatJalanController::class, 'merchandiseStockOut'])->name('erm.rawatjalans.merchandise.stock-out');
});

// Aturan pakai suggestions (from resep history) used by resep dokter/farmasi forms.
Route::prefix('erm')->middleware('role:Dokter|Admin|Farmasi')->group(function () {
    Route::get('/aturan-pakai/list/suggest', [AturanPakaiController::class, 'suggest'])->name('erm.aturan-pakai.list.suggest');
});

// SPK Tindakan: jam mulai/selesai + petugas per tindakan (jasa medis)
Route::prefix('erm/spk-tindakan')->middleware(['auth', 'role:Dokter|Perawat|Beautician|Admin|Manager'])->group(function () {
    Route::get('/', [SpkController::class, 'index'])->name('erm.spk-tindakan.index');
    Route::get('/data', [SpkController::class, 'data'])->name('erm.spk-tindakan.data');
    // Per visit (one invoice): every paket tindakan of the visit in one form
    Route::get('/{visitation}', [SpkController::class, 'show'])->name('erm.spk-tindakan.show');
    Route::post('/{visitation}', [SpkController::class, 'save'])->name('erm.spk-tindakan.save');
});

// Jasa medis: tarif per tindakan (Admin / Finance) and the rekap per petugas (also HRD)
Route::prefix('erm/jasa-medis')->middleware('auth')->group(function () {
    Route::middleware('role:Admin|Finance|Hrd')->group(function () {
        Route::get('/rekap', [JasaMedisController::class, 'rekap'])->name('erm.jasa-medis.rekap');
        Route::get('/rekap/data', [JasaMedisController::class, 'rekapData'])->name('erm.jasa-medis.rekap.data');
        Route::get('/rekap/export', [JasaMedisController::class, 'rekapExport'])->name('erm.jasa-medis.rekap.export');
    });
    Route::middleware('role:Admin|Finance')->group(function () {
        Route::get('/', [JasaMedisController::class, 'index'])->name('erm.jasa-medis.index');
        Route::get('/data', [JasaMedisController::class, 'data'])->name('erm.jasa-medis.data');
        Route::get('/export', [JasaMedisController::class, 'export'])->name('erm.jasa-medis.export');
        Route::post('/import', [JasaMedisController::class, 'import'])->name('erm.jasa-medis.import');
        Route::post('/{kodeTindakan}', [JasaMedisController::class, 'save'])->name('erm.jasa-medis.save');
        Route::get('/{kodeTindakan}/riwayat', [JasaMedisController::class, 'riwayat'])->name('erm.jasa-medis.riwayat');
    });
});

// Master radiologi: pemeriksaan + kategori (same roles as Master Lab)
Route::prefix('erm/master-radiologi')->middleware(['auth', 'role:Lab|Admin'])->group(function () {
    Route::get('/', [RadiologiMasterController::class, 'index'])->name('erm.radiologi-master.index');
    Route::get('/data', [RadiologiMasterController::class, 'data'])->name('erm.radiologi-master.data');
    Route::post('/test', [RadiologiMasterController::class, 'storeTest'])->name('erm.radiologi-master.test.store');
    Route::put('/test/{test}', [RadiologiMasterController::class, 'updateTest'])->name('erm.radiologi-master.test.update');
    Route::delete('/test/{test}', [RadiologiMasterController::class, 'destroyTest'])->name('erm.radiologi-master.test.destroy');
    Route::post('/kategori', [RadiologiMasterController::class, 'storeKategori'])->name('erm.radiologi-master.kategori.store');
    Route::put('/kategori/{kategori}', [RadiologiMasterController::class, 'updateKategori'])->name('erm.radiologi-master.kategori.update');
    Route::delete('/kategori/{kategori}', [RadiologiMasterController::class, 'destroyKategori'])->name('erm.radiologi-master.kategori.destroy');
});

Route::middleware('auth')->group(function () {
    // IC Pendaftaran (signature -> generate PDF)
    Route::post('/erm/ic-pendaftaran/store', [IcPendaftaranController::class, 'store'])->name('erm.ic_pendaftaran.store');

    // Batch check and PDF render for IC
    Route::post('/erm/ic-pendaftaran/check', [IcPendaftaranController::class, 'check'])->name('erm.ic_pendaftaran.check');
    Route::get('/erm/ic-pendaftaran/{pasien}/pdf', [IcPendaftaranController::class, 'pdf'])->name('erm.ic_pendaftaran.pdf');

    // AJAX: list of users with role Beautician for print selection
    Route::get('/erm/beauticians', function () {
        try {
            $users = User::whereHas('roles', function($q){ $q->where('name', 'Beautician'); })->select('id','name')->orderBy('name')->get();
            return response()->json(['success' => true, 'data' => $users]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'data' => []]);
        }
    });

    // AJAX route for visitation count (dashboard box)
    Route::get('/erm/dashboard/visitation-count', [ERMDashboardController::class, 'visitationCount'])->name('erm.dashboard.visitation-count');

    // AJAX route for visitation detail modal
    Route::get('/erm/dashboard/visitation-detail', [ERMDashboardController::class, 'visitationDetail'])->name('erm.dashboard.visitation-detail');

    // Hasil Skincheck - standalone upload endpoint (store image + decoded url)
    Route::post('/erm/hasil-skincheck', [HasilSkincheckController::class, 'store'])->name('erm.hasil_skincheck.store');

    // Decode-only endpoint: accepts image, attempts server-side decode, returns decoded_text/url (no DB save)
    Route::post('/erm/hasil-skincheck/decode', [HasilSkincheckController::class, 'decode'])->name('erm.hasil_skincheck.decode');

    // Riwayat (pasien) - return last records as JSON for AJAX DataTable
    Route::get('/erm/hasil-skincheck/riwayat', [HasilSkincheckController::class, 'riwayat'])->name('erm.hasil_skincheck.riwayat');
});

// MASTER LAB TEST & KATEGORI (AJAX CRUD)
// Dedicated group restricted to Lab & Admin roles only
Route::prefix('erm')->middleware('role:Lab|Admin')->group(function () {
    // Index page (single page containing both tables & modals)
    Route::get('/master-lab', [LabTestController::class, 'index'])->name('erm.labtests.master');

    // Data endpoints for DataTables
    Route::get('/lab-tests/data', [LabTestController::class, 'data'])->name('erm.labtests.data');
    Route::get('/lab-tests/list', [LabTestController::class, 'list'])->name('erm.labtests.list');
    Route::get('/lab-kategories/data', [LabKategoriController::class, 'data'])->name('erm.labkategories.data');
    Route::get('/lab-pakets/data', [LabPaketController::class, 'data'])->name('erm.labpakets.data');
    // Export master lab tests to Excel
    Route::get('/lab-tests/export', [LabTestController::class, 'export'])->name('erm.labtests.export');

    // Lab Kategori CRUD
    Route::post('/lab-kategories', [LabKategoriController::class, 'store'])->name('erm.labkategories.store');
    Route::put('/lab-kategories/{id}', [LabKategoriController::class, 'update'])->name('erm.labkategories.update');
    Route::delete('/lab-kategories/{id}', [LabKategoriController::class, 'destroy'])->name('erm.labkategories.destroy');

    // Lab Test CRUD
    // Show single lab test (used by edit modal)
    Route::get('/lab-tests/{id}', [LabTestController::class, 'show'])->name('erm.labtests.show');
    Route::post('/lab-tests', [LabTestController::class, 'store'])->name('erm.labtests.store');
    Route::put('/lab-tests/{id}', [LabTestController::class, 'update'])->name('erm.labtests.update');
    Route::delete('/lab-tests/{id}', [LabTestController::class, 'destroy'])->name('erm.labtests.destroy');
    Route::get('/lab-pakets/{id}', [LabPaketController::class, 'show'])->name('erm.labpakets.show');
    Route::post('/lab-pakets', [LabPaketController::class, 'store'])->name('erm.labpakets.store');
    Route::put('/lab-pakets/{id}', [LabPaketController::class, 'update'])->name('erm.labpakets.update');
    Route::delete('/lab-pakets/{id}', [LabPaketController::class, 'destroy'])->name('erm.labpakets.destroy');
    // Toggle availability
    Route::post('/lab-tests/{id}/toggle-availability', [LabTestController::class, 'toggleAvailability'])->name('erm.labtests.toggle_availability');
});

Route::middleware('auth')->group(function () {
    // AJAX route for riwayat tindakan detail modal (obat substitution)
    Route::get('/erm/riwayat-tindakan/{id}/detail', [TindakanController::class, 'getRiwayatDetail']);

    // POST route for saving substituted obat
    Route::post('/erm/riwayat-tindakan/{id}/obat', [TindakanController::class, 'updateRiwayatObat']);

    // AJAX spesialisasi select2
    Route::get('/erm/spesialisasi-select2', [LaporanInsidenController::class, 'spesialisasiSelect2'])->name('erm.spesialisasi.select2');

    // AJAX division select2 (unit penyebab)
    Route::get('/erm/division-select2', [LaporanInsidenController::class, 'divisionSelect2'])->name('erm.division.select2');
});

// Lab config: select active Dokter for Lembar Monitoring (only dokters with Spesialisasi 'Laboratorium')
Route::prefix('erm')->middleware('role:Lab|Admin')->group(function () {
    Route::get('/lab-config', [LabConfigController::class, 'getConfig'])->name('erm.labconfig.get');
    Route::get('/lab-config/dokters', [LabConfigController::class, 'listDokters'])->name('erm.labconfig.dokters');
    Route::post('/lab-config/save', [LabConfigController::class, 'save'])->name('erm.labconfig.save');
});

// MASTER SATUAN
// Options for satuan stok & dosis obat and sediaan produk R&D (rows store the satuan as text)
Route::prefix('erm/master/satuan')->middleware(['auth', 'role:Admin'])->name('erm.satuan.')->group(function () {
    Route::get('/', [SatuanController::class, 'index'])->name('index');
    Route::post('/', [SatuanController::class, 'store'])->name('store');
    Route::put('/{satuan}', [SatuanController::class, 'update'])->name('update');
    Route::delete('/{satuan}', [SatuanController::class, 'destroy'])->name('destroy');
});

// Laporan Slimming: own roles (the ERM visit group above leaves out Marketing)
Route::prefix('erm')->middleware('role:' . implode('|', SlimmingController::LAPORAN_ROLES))->group(function () {
    Route::get('/slimming/laporan', [SlimmingController::class, 'laporan'])->name('erm.slimming.laporan');
});
