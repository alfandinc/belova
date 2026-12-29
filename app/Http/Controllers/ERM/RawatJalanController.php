<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ERM\Visitation;
use Illuminate\Support\Facades\Auth;
use App\Models\ERM\MetodeBayar;
use App\Models\ERM\Dokter;
use App\Models\ERM\Klinik;
use App\Models\ERM\Pasien;
use App\Models\ERM\ScreeningBatuk;
use App\Models\ERM\ScreeningVaksin;
use App\Models\ERM\Rujuk;
use App\Models\ERM\LabPermintaan;
use App\Services\ERM\MerchandiseStockService;
use App\Models\ERM\SuratMondok;
use App\Models\HRD\Employee;
use App\Models\Marketing\MarketingEvent;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use App\Models\ERM\PasienMerchandise;
use App\Notifications\DokterToPerawatNotification;
use App\Notifications\PerawatToDokterNotification;
use App\Notifications\RujukanNotification;
use App\Notifications\LabPermintaanNotification;
use App\Notifications\RadiologiPermintaanNotification;
use App\Notifications\SuratNotification;
use Carbon\Carbon;
use App\View\Composers\DaftarKunjunganModalComposer;

class RawatJalanController extends Controller
{
    private const REALTIME_NOTIFICATION_MAX_AGE_MINUTES = 15;

    /**
     * Add referral_patient_name / referral_employee_name / referral_dokter_name / referral_event_name
     * subqueries to a visitation query (used with referralParts()).
     */
    private static function selectReferralNames($query)
    {
        return $query
            ->selectSub(
                DB::table('erm_pasiens as rp')
                    ->select('rp.nama')
                    ->whereColumn('rp.id', 'erm_visitations.referralable_id')
                    ->whereRaw("erm_visitations.referralable_type = 'pasien'")
                    ->limit(1),
                'referral_patient_name'
            )
            ->selectSub(
                DB::table('hrd_employee as he')
                    ->select('he.nama')
                    ->whereColumn('he.id', 'erm_visitations.referralable_id')
                    ->whereRaw("erm_visitations.referralable_type = 'employee'")
                    ->limit(1),
                'referral_employee_name'
            )
            ->selectSub(
                DB::table('erm_dokters as rd')
                    ->leftJoin('users as ru', 'rd.user_id', '=', 'ru.id')
                    ->selectRaw("COALESCE(NULLIF(TRIM(ru.name), ''), CONCAT('Dokter ID ', rd.id))")
                    ->whereColumn('rd.id', 'erm_visitations.referralable_id')
                    ->whereRaw("erm_visitations.referralable_type = 'dokter'")
                    ->limit(1),
                'referral_dokter_name'
            )
            ->selectSub(
                DB::table('marketing_event as me')
                    ->select('me.nama_event')
                    ->where(function ($query) {
                        $query->whereColumn('me.id', 'erm_visitations.referralable_id')
                            ->whereRaw("erm_visitations.referralable_type = 'marketing_event'");
                    })
                    ->orWhere(function ($query) {
                        $query->whereColumn('me.kode_event', 'erm_visitations.referral_detail')
                            ->whereRaw("(erm_visitations.referralable_type IS NULL OR erm_visitations.referralable_id IS NULL)");
                    })
                    ->limit(1),
                'referral_event_name'
            );
    }

    /**
     * Human-readable referral label, e.g. "Marketplace: Shopee" or "Pasien: Budi (RM: 123)".
     */
    /** [type label, detail or null], e.g. ['Dokter', 'dr. Arie …'] */
    private static function referralParts($v): array
    {
        $referralType = (string) ($v->referral_type ?? Pasien::REFERRAL_TYPE_WALK_IN);

        $typeLabel = Pasien::referralTypeLabel($referralType);

        $detail = null;

        if ($referralType === Pasien::REFERRAL_TYPE_PASIEN && !empty($v->referral_patient_name) && !empty($v->referralable_id)) {
            $detail = $v->referral_patient_name . ' (RM: ' . $v->referralable_id . ')';
        } elseif ($referralType === Pasien::REFERRAL_TYPE_EMPLOYEE && !empty($v->referral_employee_name)) {
            $detail = $v->referral_employee_name;
        } elseif ($referralType === Pasien::REFERRAL_TYPE_DOKTER && !empty($v->referral_dokter_name)) {
            // The "Dokter" label already says it: drop the titles ("dr." / "drg." in front, "Sp.PD, M.Kes" after the comma)
            $nama = preg_replace('/^\s*(dr\.?|drg\.?|prof\.?)\s+/i', '', (string) $v->referral_dokter_name);
            $nama = trim(explode(',', $nama)[0]);
            $detail = $nama !== '' ? $nama : $v->referral_dokter_name;
        } elseif ($referralType === Pasien::REFERRAL_TYPE_EVENT && (!empty($v->referral_event_name) || !empty($v->referral_detail))) {
            $detail = $v->referral_event_name ?: $v->referral_detail;
        } elseif (!empty($v->referral_detail)) {
            $detail = ucwords(str_replace('_', ' ', (string) $v->referral_detail));
        }

        return [$typeLabel, $detail];
    }

    private function normalizeOptionalFilterValue($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        if ($normalized === '' || strtolower($normalized) === '__all__' || strtolower($normalized) === 'all') {
            return null;
        }

        return $normalized;
    }

    /**
     * Lazy-loaded modal HTML for common Rawat Jalan modals.
     * Kept server-rendered so the UI markup stays identical to the original Blade.
     */
    public function commonModals()
    {
        if (!Auth::check()) {
            return response('Unauthenticated', 401);
        }

        $metodeBayar = MetodeBayar::cachedList();
        $kliniks = Cache::remember('erm_kliniks', 300, fn () => Klinik::select('id', 'nama')->get());

        [$employees, $dokters, $events] = DaftarKunjunganModalComposer::referralOptions();

        return response()->view('erm.rawatjalans.partials.common_modals', compact('metodeBayar', 'kliniks', 'employees', 'dokters', 'events'));
    }

    /**
     * Lazy-loaded modal HTML for Screening Batuk.
     * Kept server-rendered so the UI markup stays identical to the original Blade.
     */
    public function screeningBatukModals()
    {
        if (!Auth::check()) {
            return response('Unauthenticated', 401);
        }

        return response()->view('erm.rawatjalans.partials.screening_batuk_modals');
    }

    /**
     * Lazy-loaded modal HTML for Screening Vaksin.
     */
    public function screeningVaksinModals()
    {
        if (!Auth::check()) {
            return response('Unauthenticated', 401);
        }

        return response()->view('erm.rawatjalans.partials.screening_vaksin_modals');
    }

    /**
     * Serve Rawat Jalan page JavaScript as a Blade-rendered .js resource.
     * This keeps initial HTML small while preserving existing Blade-driven URLs/tokens.
     */
    public function assetsJs()
    {
        if (!Auth::check()) {
            return response('Unauthenticated', 401);
        }

        // Only per-user values are baked in (role, default dokter, lists); the URL carries their hash
        // (assetsJsVersion), so the browser may keep this file instead of rendering it on every page open.
        return response()
            ->view('erm.rawatjalans.assets.index_js', $this->assetsJsData())
            ->header('Content-Type', 'application/javascript; charset=UTF-8')
            ->header('Cache-Control', 'private, max-age=86400');
    }

    /** The values index_js is rendered with: the dropdown lists and the logged-in user's role / dokter. */
    private function assetsJsData(): array
    {
        // + klinik ids (mapping, else the old klinik_id) so the Dokter filter follows the Klinik filter
        $dokters = Cache::remember('erm_dokters_list_klinik', 300, function() {
            return Dokter::select('id', 'user_id', 'spesialisasi_id', 'klinik_id')
                ->with(['user:id,name', 'spesialisasi:id,nama', 'kliniks:id'])
                ->get()
                ->each(function ($dokter) {
                    $ids = $dokter->kliniks->pluck('id')->all();
                    $dokter->setAttribute('klinik_ids', $ids ?: array_filter([$dokter->klinik_id]));
                });
        });

        $user = Auth::user();
        $isDokter = $user->hasRole('Dokter');
        $defaultDokterId = $isDokter ? optional(Dokter::where('user_id', $user->id)->first())->id : null;

        return [
            'dokters' => $dokters,
            'metodeBayar' => MetodeBayar::cachedList(),
            'role' => $user->getRoleNames()->first(),
            'defaultDokterId' => $defaultDokterId,
            'isDokter' => $isDokter,
        ];
    }

    /** Changes whenever index_js would render differently for this user: the file, the user / roles, the lists. */
    private function assetsJsVersion(array $data): string
    {
        $user = Auth::user();

        return substr(md5(json_encode([
            filemtime(resource_path('views/erm/rawatjalans/assets/index_js.blade.php')),
            $user->id,
            $user->getRoleNames()->sort()->values(),
            $data['defaultDokterId'],
            $data['dokters']->map(fn ($d) => [$d->id, $d->user->name ?? null, $d->spesialisasi->nama ?? null, $d->klinik_ids]),
            $data['metodeBayar'],
        ])), 0, 12);
    }

    public function merchandiseStockOut(Request $request, MerchandiseStockService $stock)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $data = $request->validate([
            'merchandise_id' => 'required|integer|exists:erm_merchandises,id',
            'quantity' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $merchandiseId = (int) $data['merchandise_id'];
        $stock->stockOut($merchandiseId, (int) $data['quantity'], $data['reason'], $data['notes'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Pengeluaran merchandise berhasil disimpan.',
            'current_stock' => $stock->currentStock($merchandiseId),
        ]);
    }

    /**
     * Send notification from Dokter to all Perawat users
     */
    public function sendNotifToPerawat(Request $request)
    {
        if (!Auth::user()->hasRole('Dokter')) {
            return response()->json(['success' => false], 403);
        }
        $request->validate([
            'message' => 'required|string|max:255',
        ]);
        // Every perawat of all klinik gets it, so say where the dokter is (shown with the sender in the popup)
        $pengirim = Auth::user()->name;
        if ($klinik = $this->klinikDokterSaatIni($this->normalizeOptionalFilterValue($request->input('klinik_id')))) {
            $pengirim .= ' - ' . $klinik;
        }
        foreach (\App\Models\User::role('Perawat')->get() as $perawat) {
            $perawat->notify(new \App\Notifications\DokterToPerawatNotification($request->message, $pengirim));
        }
        return response()->json(['success' => true]);
    }

    /**
     * Klinik name(s) the logged-in dokter is at now: the klinik filter of the page, else the klinik of the patient in
     * the room, else the klinik of today's visits, else the klinik the dokter practises in.
     */
    private function klinikDokterSaatIni($klinikId): ?string
    {
        if ($klinikId) {
            return Klinik::whereKey($klinikId)->value('nama');
        }
        $dokter = Dokter::with('kliniks')->where('user_id', Auth::id())->first();
        if (!$dokter) {
            return null;
        }
        $hariIni = Visitation::with('klinik')->where('dokter_id', $dokter->id)
            ->whereDate('tanggal_visitation', now()->toDateString())
            ->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
            ->get();
        $diRuangan = Visitation::tracksMasukRuangan()
            ? $hariIni->where('status_kunjungan', '!=', 2)->whereNotNull('masuk_ruangan_at')->sortByDesc('masuk_ruangan_at')->first()
            : null;
        $nama = $diRuangan
            ? collect([optional($diRuangan->klinik)->nama])
            : ($hariIni->isNotEmpty() ? $hariIni->map(fn ($v) => optional($v->klinik)->nama) : $dokter->kliniks->pluck('nama'));

        return $nama->filter()->unique()->implode(' / ') ?: null;
    }

    public function sendNotifToDokter(Request $request)
    {
        if (!Auth::user()->hasRole('Perawat')) {
            return response()->json(['success' => false], 403);
        }

        $request->validate([
            'visitation_id' => 'required',
        ]);

        $visitation = Visitation::with(['pasien:id,nama', 'dokter.user:id,name'])->findOrFail($request->visitation_id);
        $dokterUser = optional($visitation->dokter)->user;

        if (!$dokterUser) {
            return response()->json([
                'success' => false,
                'message' => 'Dokter untuk kunjungan ini tidak ditemukan.',
            ], 404);
        }

        // The patient goes in after the perawat's steps and before the visit is done
        if (in_array((int) $visitation->status_kunjungan, [2, Visitation::STATUS_DIBATALKAN], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Kunjungan ini sudah selesai atau dibatalkan.',
            ], 422);
        }
        $hasScreeningVaksin = (int) $visitation->jenis_kunjungan === Visitation::TYPE_VAKSIN
            && ScreeningVaksin::where('visitation_id', $visitation->id)->exists();
        if ($missing = Visitation::perawatStepsMissing($visitation->jenis_kunjungan, $visitation->status_dokumen, $hasScreeningVaksin)) {
            return response()->json([
                'success' => false,
                'message' => 'Lengkapi dulu: ' . implode(' dan ', $missing) . '.',
            ], 422);
        }

        // First time in keeps its time; a resend (dokter missed it) only notifies again
        if (Visitation::tracksMasukRuangan() && !$visitation->masuk_ruangan_at) {
            $visitation->forceFill(['masuk_ruangan_at' => now()])->save();
        }

        $patient = $visitation->pasien;
        $patientName = optional($patient)->nama ?: 'Pasien';
        $patientId = optional($patient)->id;
        $title = trim($patientName . ($patientId ? ' (' . $patientId . ')' : '') . ' Memasuki Ruangan');
        $message = 'Pasien ' . $patientName . ' memasuki ruangan.';
        $dokumenUrl = $visitation->status_dokumen === 'cppt'
            ? route('erm.cppt.create', $visitation->id)
            : route('erm.asesmendokter.create', $visitation->id);

        $dokterUser->notify(new PerawatToDokterNotification($message, $title, $dokumenUrl));

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi berhasil dikirim ke dokter.',
            'dokter_name' => $dokterUser->name,
            'masuk_ruangan_at' => optional($visitation->masuk_ruangan_at)->format('H.i'),
        ]);
    }

    private function notificationClassesForUser($user)
    {
        if (!$user) {
            return [];
        }

        if ($user->hasRole('Perawat')) {
            return [DokterToPerawatNotification::class, RujukanNotification::class, LabPermintaanNotification::class, RadiologiPermintaanNotification::class, SuratNotification::class];
        }

        if ($user->hasRole('Dokter')) {
            // Rujukan only to the dokter tujuan (VisitationController@notifyRujukan), surat only to the dokter it is made for
            return [PerawatToDokterNotification::class, RujukanNotification::class, SuratNotification::class];
        }

        if ($user->hasRole('Pendaftaran')) {
            return [RujukanNotification::class, LabPermintaanNotification::class, RadiologiPermintaanNotification::class, SuratNotification::class];
        }

        if ($user->hasRole('Lab')) {
            return [LabPermintaanNotification::class, RadiologiPermintaanNotification::class];
        }

        return [];
    }

    private function notificationTitleForUser($user)
    {
        if (!$user) {
            return 'Notifikasi';
        }

        if ($user->hasRole('Perawat')) {
            return 'Notifikasi dari Dokter';
        }

        if ($user->hasRole('Dokter')) {
            return 'Notifikasi dari Perawat';
        }

        return 'Notifikasi';
    }

    /**
     * Poll for unread notifications for Perawat
     */
    public function getNotif(Request $request)
    {
        $user = Auth::user();
        $notificationClasses = $this->notificationClassesForUser($user);

        if (!$notificationClasses) {
            return response()->json(['new' => false, 'unread_count' => 0]);
        }

        $latestUnreadQuery = $user->unreadNotifications()
            ->whereIn('type', $notificationClasses);

        $sessionSinceMs = (int) session('rawatjalan_realtime_notification_since_ms', 0);
        if ($sessionSinceMs <= 0) {
            $sessionSinceMs = now()->valueOf();
            session(['rawatjalan_realtime_notification_since_ms' => $sessionSinceMs]);
        }

        $freshnessFloorMs = now()->subMinutes(self::REALTIME_NOTIFICATION_MAX_AGE_MINUTES)->valueOf();

        // Queue mode (erm.partials.notif-queue): every unread notification of this login, max 15 minutes old,
        // oldest first, until it is read. Nothing is marked delivered here: the browser shows each one once,
        // after any popup already open, so a notification arriving during another popup is no longer lost.
        // The client's since_ms is ignored, it could move past a notification still waiting in the queue.
        if ($request->boolean('queue')) {
            $since = Carbon::createFromTimestampMs(max($sessionSinceMs, $freshnessFloorMs), config('app.timezone'));
            $items = (clone $latestUnreadQuery)
                ->where('created_at', '>=', $since)
                ->reorder('created_at') // the notifications relation orders newest first
                ->limit(20)
                ->get()
                ->map(fn ($notif) => $this->realtimeNotificationPayload($notif, $user))
                ->values();

            return response()->json([
                'new' => $items->isNotEmpty(),
                'items' => $items,
                'unread_count' => $user->unreadNotifications()->whereIn('type', $notificationClasses)->count(),
            ]);
        }

        // Legacy single-notification mode, for pages loaded before the queue (until they are reloaded)
        $effectiveSinceMs = $sessionSinceMs;
        if ($request->filled('since_ms')) {
            try {
                $clientSinceMs = (int) $request->input('since_ms');
                if ($clientSinceMs > 0) {
                    $effectiveSinceMs = max($sessionSinceMs, $clientSinceMs);
                }
            } catch (\Throwable $e) {
                // Ignore invalid client timestamps and keep the current session baseline.
            }
        }

        $since = Carbon::createFromTimestampMs(max($effectiveSinceMs, $freshnessFloorMs), config('app.timezone'));
        $latestUnreadQuery->where('created_at', '>=', $since);

        $notif = $latestUnreadQuery
            ->latest()
            ->first();
        $deliveredNotificationIds = (array) session('rawatjalan_delivered_notification_ids', []);
        if ($notif) {
            $unreadCount = $user->unreadNotifications()
                ->whereIn('type', $notificationClasses)
                ->count();

            if (in_array($notif->id, $deliveredNotificationIds, true)) {
                return response()->json([
                    'new' => false,
                    'id' => $notif->id,
                    'unread_count' => $unreadCount,
                ]);
            }

            $deliveredNotificationIds[] = $notif->id;
            session(['rawatjalan_delivered_notification_ids' => array_values(array_unique($deliveredNotificationIds))]);

            return response()->json(['new' => true] + $this->realtimeNotificationPayload($notif, $user) + ['unread_count' => $unreadCount]);
        }
        $unreadCount = $user->unreadNotifications()
            ->whereIn('type', $notificationClasses)
            ->count();
        return response()->json(['new' => false, 'unread_count' => $unreadCount]);
    }

    /** Popup fields of a realtime notification (both getNotif modes). */
    private function realtimeNotificationPayload($notif, $user): array
    {
        return [
            'id' => $notif->id,
            'title' => $notif->data['title'] ?? $this->notificationTitleForUser($user),
            'message' => $notif->data['message'] ?? '',
            'sender' => $notif->data['sender'] ?? null,
            'dokumen_url' => $notif->data['dokumen_url'] ?? null,
            'kind' => $notif->data['kind'] ?? null,
            'multiline' => !empty($notif->data['multiline']),
        ];
    }

    public function markNotifRead(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'notification_id' => 'required|string',
        ]);

        $notificationClasses = $this->notificationClassesForUser(Auth::user());

        if (!$notificationClasses) {
            return response()->json(['message' => 'Notifikasi tidak tersedia'], 403);
        }

        $notification = Auth::user()
            ->notifications()
            ->where('id', $request->notification_id)
            ->whereIn('type', $notificationClasses)
            ->first();

        if (!$notification) {
            return response()->json(['message' => 'Notifikasi tidak ditemukan'], 404);
        }

        if (is_null($notification->read_at)) {
            Auth::user()
                ->notifications()
                ->where('id', $notification->id)
                ->update(['read_at' => now()]);
        }

        $deliveredNotificationIds = (array) session('rawatjalan_delivered_notification_ids', []);
        if (!empty($deliveredNotificationIds)) {
            session([
                'rawatjalan_delivered_notification_ids' => array_values(array_filter($deliveredNotificationIds, function ($id) use ($notification) {
                    return $id !== $notification->id;
                })),
            ]);
        }

        $unreadCount = Auth::user()
            ->unreadNotifications()
            ->whereIn('type', $notificationClasses)
            ->count();

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
        ]);
    }

    public function markAllNotifRead()
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $notificationClasses = $this->notificationClassesForUser(Auth::user());

        if (!$notificationClasses) {
            return response()->json(['message' => 'Notifikasi tidak tersedia'], 403);
        }

        $notifications = Auth::user()
            ->unreadNotifications()
            ->whereIn('type', $notificationClasses)
            ->get();

        foreach ($notifications as $notification) {
            if (is_null($notification->read_at)) {
                Auth::user()
                    ->notifications()
                    ->where('id', $notification->id)
                    ->update(['read_at' => now()]);
            }
        }

        session(['rawatjalan_delivered_notification_ids' => []]);

        return response()->json([
            'success' => true,
            'unread_count' => 0,
        ]);
    }

    public function notificationUnreadCount()
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $notificationClasses = $this->notificationClassesForUser(Auth::user());

        if (!$notificationClasses) {
            return response()->json([
                'unread_count' => 0,
            ]);
        }

        $count = Auth::user()
            ->unreadNotifications()
            ->whereIn('type', $notificationClasses)
            ->count();

        return response()->json([
            'unread_count' => $count,
        ]);
    }

    public function notificationHistory()
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $notificationClasses = $this->notificationClassesForUser(Auth::user());

        if (!$notificationClasses) {
            return response()->json([
                'data' => [],
                'unread_count' => 0,
            ]);
        }

        $notifications = Auth::user()
            ->notifications()
            ->whereIn('type', $notificationClasses)
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? 'Notifikasi',
                    'message' => $notification->data['message'] ?? '-',
                    'sender' => $notification->data['sender'] ?? '-',
                    'dokumen_url' => $notification->data['dokumen_url'] ?? null,
                    'created_at' => optional($notification->created_at)->format('d/m/Y H:i'),
                    'read_at' => optional($notification->read_at)->format('d/m/Y H:i'),
                    'is_read' => !is_null($notification->read_at),
                ];
            })
            ->values();

        return response()->json([
            'data' => $notifications,
            'unread_count' => $notifications->where('is_read', false)->count(),
        ]);
    }

    public function queueCalendar(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        $monthInput = trim((string) $request->input('month', now()->format('Y-m')));

        try {
            $month = Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth();
        } catch (\Throwable $e) {
            $month = now()->startOfMonth();
        }

        $monthEnd = $month->copy()->endOfMonth();
        $dokterFilter = $this->normalizeOptionalFilterValue($request->input('dokter_id'));

        if ($dokterFilter !== null) {
            $dokterFilter = $dokterFilter;
        } elseif ($user && $user->hasRole('Dokter')) {
            $dokter = Dokter::where('user_id', $user->id)->first();
            $dokterFilter = $dokter ? $dokter->id : null;
        }

        $klinikFilter = $this->normalizeOptionalFilterValue($request->input('klinik_id'));

        $isDokterUser = (bool) ($user && method_exists($user, 'hasRole') && $user->hasRole('Dokter'));

        $allowedVisitTypes = $isDokterUser ? [1, 7, 8, 9] : [1, 2, 3, 4, 5, 6, 7, 8, 9];
        $visitTypeMap = [
            1 => 'konsultasi',
            2 => 'produk',
            3 => 'lab',
            4 => 'event',
            5 => 'marketplace',
            6 => 'reseller',
            7 => 'slimming',
            8 => 'vaksin',
            9 => 'mcu',
        ];

        $query = DB::table('erm_visitations')
            ->selectRaw('DATE(tanggal_visitation) as visit_date, jenis_kunjungan, COUNT(*) as total')
            ->whereIn('jenis_kunjungan', $allowedVisitTypes)
            ->where('status_kunjungan', '!=', 7)
            ->whereBetween('tanggal_visitation', self::dateRange($month->toDateString(), $monthEnd->toDateString()));

        $completedQuery = DB::table('erm_visitations')
            ->selectRaw('DATE(tanggal_visitation) as visit_date, jenis_kunjungan, COUNT(*) as total')
            ->whereIn('jenis_kunjungan', $allowedVisitTypes)
            ->where('status_kunjungan', 2)
            ->whereBetween('tanggal_visitation', self::dateRange($month->toDateString(), $monthEnd->toDateString()));

        if ($dokterFilter) {
            $query->where('dokter_id', $dokterFilter);
            $completedQuery->where('dokter_id', $dokterFilter);
        }

        if ($klinikFilter) {
            $query->where('klinik_id', $klinikFilter);
            $completedQuery->where('klinik_id', $klinikFilter);
        }

        $dailyCounts = $query
            ->groupBy(DB::raw('DATE(tanggal_visitation)'))
            ->groupBy('jenis_kunjungan')
            ->orderBy('visit_date')
            ->get();

        $completedDailyCounts = $completedQuery
            ->groupBy(DB::raw('DATE(tanggal_visitation)'))
            ->groupBy('jenis_kunjungan')
            ->orderBy('visit_date')
            ->get();

        $buildDailyBreakdown = function ($rows) use ($visitTypeMap) {
            $result = [];

            foreach ($rows as $row) {
                $dateKey = (string) $row->visit_date;
                $typeKey = $visitTypeMap[(int) $row->jenis_kunjungan] ?? null;

                if (!$typeKey) {
                    continue;
                }

                if (!isset($result[$dateKey])) {
                    $result[$dateKey] = [
                        'konsultasi' => 0,
                        'produk' => 0,
                        'lab' => 0,
                        'event' => 0,
                        'marketplace' => 0,
                        'reseller' => 0,
                        'slimming' => 0,
                        'vaksin' => 0,
                        'mcu' => 0,
                    ];
                }

                $result[$dateKey][$typeKey] = (int) $row->total;
            }

            return $result;
        };

        $dailyBreakdowns = $buildDailyBreakdown($dailyCounts);
        $completedDailyBreakdowns = $buildDailyBreakdown($completedDailyCounts);

        $days = [];
        $cursor = $month->copy();
        $today = now()->toDateString();

        while ($cursor->lte($monthEnd)) {
            $dateKey = $cursor->toDateString();
            $isPast = $dateKey < $today;
            $breakdown = $isPast
                ? ($completedDailyBreakdowns[$dateKey] ?? null)
                : ($dailyBreakdowns[$dateKey] ?? null);

            $breakdown = $breakdown ?: [
                'konsultasi' => 0,
                'produk' => 0,
                'lab' => 0,
                'event' => 0,
                'marketplace' => 0,
                'reseller' => 0,
                'slimming' => 0,
                'vaksin' => 0,
                'mcu' => 0,
            ];

            $displayCount = array_sum($breakdown);

            $days[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'weekday' => $cursor->translatedFormat('D'),
                'count' => $displayCount,
                'breakdown' => $breakdown,
                'is_today' => $dateKey === $today,
                'is_past' => $isPast,
            ];

            $cursor->addDay();
        }

        $counts = array_column($days, 'count');

        return response()->json([
            'month' => [
                'value' => $month->format('Y-m'),
                'label' => $month->translatedFormat('F Y'),
                'start_date' => $month->toDateString(),
                'end_date' => $monthEnd->toDateString(),
                'starts_on' => (int) $month->dayOfWeekIso,
            ],
            'summary' => [
                'total_visits' => array_sum($counts),
                'active_days' => count(array_filter($counts, function ($count) {
                    return $count > 0;
                })),
                'max_visits' => empty($counts) ? 0 : max($counts),
            ],
            'days' => $days,
        ]);
    }

    public function restoreStatus(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
        ]);
        $visitation = Visitation::findOrFail($request->visitation_id);
        if ($visitation->status_kunjungan == 7) {
            // Back to where it was, so a finished visit (also produk / lab / marketplace) returns to Billing and E-Resep
            if ($visitation->adaKunjunganSama()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pasien sudah terdaftar lagi di dokter dan tanggal yang sama, jadi kunjungan ini tidak bisa dipulihkan. Batalkan dulu pendaftaran yang baru bila kunjungan ini yang dipakai.',
                ], 422);
            }
            $visitation->status_kunjungan = $visitation->statusSetelahDipulihkan();
            // The nomor was given up when the visit was cancelled
            if (empty($visitation->no_antrian) && $visitation->dokter_id) {
                $visitation->no_antrian = Visitation::antrianBerikutnya($visitation->dokter_id, $visitation->tanggal_visitation);
            }
            $visitation->save();
            return response()->json([
                'success' => true,
                'status_kunjungan' => $visitation->status_kunjungan,
                'no_antrian' => $visitation->no_antrian,
            ]);
        } else {
            return response()->json(['success' => false, 'message' => 'Status kunjungan bukan dibatalkan'], 400);
        }
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            // If request is AJAX and user not authenticated, respond with JSON 401 instead of redirecting
            if (!Auth::check()) {
                return response()->json(['error' => 'Unauthenticated'], 401);
            }

            try {
                $user = Auth::user();
                $visitations = Visitation::query()
                    ->select([
                        'erm_visitations.id',
                        'erm_visitations.pasien_id',
                        'erm_visitations.dokter_id',
                        'erm_visitations.klinik_id',
                        'erm_visitations.metode_bayar_id',
                        'erm_visitations.status_kunjungan',
                        'erm_visitations.status_dokumen',
                        'erm_visitations.jenis_kunjungan',
                        'erm_visitations.tanggal_visitation',
                        'erm_visitations.waktu_kunjungan',
                        'erm_visitations.no_antrian',

                        'erm_pasiens.nama as nama_pasien',
                        'erm_pasiens.id as no_rm',
                        'erm_pasiens.identity_number as identity_number',
                        'erm_pasiens.no_hp as telepon_pasien',
                        'erm_pasiens.gender as gender',
                        'erm_pasiens.tanggal_lahir as tanggal_lahir',
                        'erm_pasiens.alamat as alamat',
                        'erm_pasiens.notes as catatan_pasien',
                        'erm_pasiens.status_pasien as status_pasien',
                        'erm_pasiens.status_akses as status_akses',
                        'erm_pasiens.status_review as status_review',
                        'erm_pasiens.employee_id as employee_id',
                        'erm_visitations.referral_type as referral_type',
                        'erm_visitations.referral_detail as referral_detail',
                        'erm_visitations.referralable_type as referralable_type',
                        'erm_visitations.referralable_id as referralable_id',

                        'mb.nama as metode_bayar_nama',
                        'kl.nama as nama_klinik',
                        'kl.logo as klinik_logo',
                        'u.name as dokter_user_name',
                        's.id as spesialisasi_id',
                        's.nama as spesialisasi_nama',

                        'av.name as village_name',
                        'ad.name as district_name',
                        'ar.name as regency_name',
                        'ap2.name as province_name',
                    ])
                    ->when(Visitation::tracksHasilLabDitunggu(), fn ($q) => $q->addSelect('erm_visitations.hasil_lab_ditunggu'))
                    // include merchandise count per pasien using subquery
                    ->selectRaw('(SELECT COUNT(1) FROM erm_pasien_merchandises WHERE erm_pasien_merchandises.pasien_id = erm_pasiens.id AND erm_pasien_merchandises.cancelled_at IS NULL) as merchandise_count')
                    // avoid eager-load queries by using cheap correlated subqueries
                    ->selectRaw('EXISTS(SELECT 1 FROM erm_screening_batuk sb WHERE sb.visitation_id = erm_visitations.id) as has_screening_batuk')
                    ->selectRaw('EXISTS(SELECT 1 FROM erm_screening_vaksin sv WHERE sv.visitation_id = erm_visitations.id) as has_screening_vaksin')
                    ->selectRaw(Visitation::dokterDilewatiSql() . ' as dokter_dilewati')
                    ->selectRaw(Visitation::kurangDariDokterSql() . ' as kurang_dokter')
                    ->selectRaw(Visitation::tindakanTanpaInformConsentSql() . ' as tindakan_tanpa_ic')
                    // Isi kunjungan strip (resep / rujuk / surat diagnosa) in the Dokumen column
                    // Resep tile colour: grey = no resep yet, yellow = written (dokter / farmasi) but not submitted, green = submitted by farmasi
                    ->selectRaw(\App\Services\ERM\AlurPelayanan::hasResepSql('erm_visitations') . ' as has_resep')
                    ->selectRaw(\App\Services\ERM\AlurPelayanan::resepDoneSql('erm_visitations') . ' as resep_done')
                    // Diagnosa column (Dokter page only): the dokter's diagnosa kerja ("KODE - Nama"), joined with "||"
                    ->when(Auth::user() && Auth::user()->hasRole('Dokter'), fn ($q) => $q->selectRaw("(SELECT CONCAT_WS('||', NULLIF(dg.diagnosakerja_1, ''), NULLIF(dg.diagnosakerja_2, ''), NULLIF(dg.diagnosakerja_3, ''),
                            NULLIF(dg.diagnosakerja_4, ''), NULLIF(dg.diagnosakerja_5, ''), NULLIF(dg.diagnosakerja_6, ''))
                        FROM erm_asesmen_penunjang dg WHERE dg.visitation_id = erm_visitations.id ORDER BY dg.id DESC LIMIT 1) as diagnosa_list"))
                    // Pembayaran tile: 0 = no invoice yet, 1 = invoice made (not fully paid), 2 = paid
                    ->selectRaw("(SELECT CASE WHEN COUNT(*) = 0 THEN 0 WHEN SUM(COALESCE(fi.status, '') <> 'paid') = 0 THEN 2 ELSE 1 END
                        FROM finance_invoices fi WHERE fi.visitation_id = erm_visitations.id) as invoice_state")
                    ->selectRaw('EXISTS(SELECT 1 FROM erm_rujuks rj WHERE rj.visitation_id = erm_visitations.id) as has_rujuk')
                    ->selectRaw('EXISTS(SELECT 1 FROM erm_suratdiagnosa sd WHERE sd.visitation_id = erm_visitations.id) as has_surat_diagnosa')
                    ->selectRaw('EXISTS(SELECT 1 FROM erm_suratsehat ss WHERE ss.visitation_id = erm_visitations.id) as has_surat_sehat')
                    ->selectRaw("CASE WHEN EXISTS (
                        SELECT 1
                        FROM erm_visitations ev_prev
                        WHERE ev_prev.pasien_id = erm_visitations.pasien_id
                                                    AND ev_prev.klinik_id = erm_visitations.klinik_id
                          AND ev_prev.status_kunjungan != 7
                          AND (
                            ev_prev.tanggal_visitation < erm_visitations.tanggal_visitation
                            OR (
                                ev_prev.tanggal_visitation = erm_visitations.tanggal_visitation
                                AND COALESCE(ev_prev.waktu_kunjungan, '23:59:59') < COALESCE(erm_visitations.waktu_kunjungan, '23:59:59')
                            )
                            OR (
                                ev_prev.tanggal_visitation = erm_visitations.tanggal_visitation
                                AND COALESCE(ev_prev.waktu_kunjungan, '23:59:59') = COALESCE(erm_visitations.waktu_kunjungan, '23:59:59')
                                AND ev_prev.id < erm_visitations.id
                            )
                          )
                    ) THEN 0 ELSE 1 END as is_first_visit")
                    ->selectSub(
                        DB::table('erm_asesmen_penunjang as ap')
                            ->select('ap.created_at')
                            ->whereColumn('ap.visitation_id', 'erm_visitations.id')
                            ->limit(1),
                        'asesmen_penunjang_created_at'
                    )
                    ->selectSub(
                        DB::table('erm_cppt as c')
                            ->select('c.created_at')
                            ->whereColumn('c.visitation_id', 'erm_visitations.id')
                            ->limit(1),
                        'cppt_created_at'
                    )
                    ->tap(fn ($q) => self::selectReferralNames($q))
                    ->leftJoin('erm_pasiens', 'erm_visitations.pasien_id', '=', 'erm_pasiens.id')
                    ->leftJoin('erm_metode_bayar as mb', 'erm_visitations.metode_bayar_id', '=', 'mb.id')
                    ->leftJoin((new Klinik)->getTable() . ' as kl', 'erm_visitations.klinik_id', '=', 'kl.id')
                    ->leftJoin('erm_dokters as d', 'erm_visitations.dokter_id', '=', 'd.id')
                    ->leftJoin('users as u', 'd.user_id', '=', 'u.id')
                    ->leftJoin('erm_spesialisasis as s', 's.id', '=', Visitation::spesialisasiIdSql('d'))
                    ->leftJoin('area_villages as av', 'erm_pasiens.village_id', '=', 'av.id')
                    ->leftJoin('area_districts as ad', 'av.district_id', '=', 'ad.id')
                    ->leftJoin('area_regencies as ar', 'ad.regency_id', '=', 'ar.id')
                    ->leftJoin('area_provinces as ap2', 'ar.province_id', '=', 'ap2.id')
                    // Visit types per role (and lab-only staff), shared with the stats cards
                    ->tap(fn ($q) => $this->scopeRawatJalanVisits($q, $user))
                    ->where('erm_visitations.status_kunjungan', '!=', 7);

            if (Visitation::tracksMasukRuangan()) {
                $visitations->addSelect('erm_visitations.masuk_ruangan_at');
            }

            $dokterFilter = $this->normalizeOptionalFilterValue($request->input('dokter_id'));
            $klinikFilter = $this->normalizeOptionalFilterValue($request->input('klinik_id'));

            if ($klinikFilter) {
                $visitations->where('erm_visitations.klinik_id', $klinikFilter);
            }
            // Default behavior: if the logged-in user has role Dokter and no explicit dokter filter
            // is provided, show visitations for that logged-in dokter. This applies even if the user
            // also has the Admin role. If a dokter is selected via the filter (dokter_id), that selection wins.
            if ($user && $user->hasRole('Dokter') && !$request->has('dokter_id')) {
                $dokter = Dokter::where('user_id', $user->id)->first();
                if ($dokter) {
                    $visitations->where('erm_visitations.dokter_id', $dokter->id);
                }
            }
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $visitations->whereBetween('erm_visitations.tanggal_visitation', self::dateRange($request->start_date, $request->end_date));
            }
            if ($dokterFilter) {
                $visitations->where('erm_visitations.dokter_id', $dokterFilter);
            }

            // Jenis filter chips: count per chip under the date/dokter/klinik filters, before the jenis filter itself
            $countQuery = (clone $visitations)->toBase();
            $countQuery->columns = null;
            $countQuery->bindings['select'] = [];
            $typeCounts = $countQuery
                ->selectRaw('erm_visitations.jenis_kunjungan as jk, COUNT(*) as total')
                ->groupBy('erm_visitations.jenis_kunjungan')
                ->pluck('total', 'jk');
            $jenisFilters = Visitation::rawatJalanFilters();
            $jenisCounts = [];
            foreach ($jenisFilters as $key => $filter) {
                $jenisCounts[$key] = (int) ($filter['types']
                    ? $typeCounts->only($filter['types'])->sum()
                    : $typeCounts->sum());
            }
            $jenisFilter = (string) $request->input('jenis_filter', '');
            if (!empty($jenisFilters[$jenisFilter]['types'])) {
                $visitations->whereIn('erm_visitations.jenis_kunjungan', $jenisFilters[$jenisFilter]['types']);
            }

            $visitations->addSelect([
                'latest_surat_mondok_id' => SuratMondok::query()
                    ->select('id')
                    ->whereColumn('pasien_id', 'erm_visitations.pasien_id')
                    ->where(function ($suratMondokQuery) {
                        $suratMondokQuery->whereColumn('visitation_id', 'erm_visitations.id')
                            ->orWhere(function ($legacyQuery) {
                                $legacyQuery->whereNull('visitation_id')
                                    ->whereRaw('DATE(created_at) = DATE(erm_visitations.tanggal_visitation)');
                            });
                    })
                    ->latest('id')
                    ->limit(1),
            ]);
            // Use withCount (subqueries) for row-level indicators without extra eager-load queries
            $visitations->withCount([
                'labPermintaan as lab_permintaan_count',
                // Count only completed lab requests
                'labPermintaan as lab_permintaan_completed_count' => function($q){
                    $q->where('status','completed');
                },
                'riwayatTindakan as riwayat_tindakan_count',
                // Tindakan finished = its SPK tindakan is completed
                'riwayatTindakan as riwayat_tindakan_done_count' => function ($q) {
                    $q->whereExists(function ($sq) {
                        $sq->selectRaw('1')->from('erm_spk_tindakan as st')
                            ->whereColumn('st.riwayat_tindakan_id', 'erm_riwayat_tindakan.id')
                            ->where('st.status', 'completed');
                    });
                },
                'suratIstirahats as surat_istirahat_count' => function ($q) {
                    $q->whereRaw('DATE(created_at) = DATE(erm_visitations.tanggal_visitation)');
                },
                'suratMondoks as surat_mondok_count' => function ($q) {
                    $q->where(function ($suratMondokQuery) {
                        $suratMondokQuery->whereColumn('visitation_id', 'erm_visitations.id')
                            ->orWhere(function ($legacyQuery) {
                                $legacyQuery->whereNull('visitation_id')
                                    ->whereRaw('DATE(created_at) = DATE(erm_visitations.tanggal_visitation)');
                            });
                    });
                }
            ]);
            return datatables()->of($visitations)
                ->filterColumn('nama_pasien', function ($query, $keyword) {
                    $query->where(function ($subQuery) use ($keyword) {
                        // No RM is shown under the name, so it is searchable here too
                        $subQuery->where('erm_pasiens.nama', 'like', "%{$keyword}%")
                            ->orWhere('erm_pasiens.notes', 'like', "%{$keyword}%")
                            ->orWhere('erm_pasiens.id', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('no_rm', function ($query, $keyword) {
                    $query->where('erm_pasiens.id', 'like', "%{$keyword}%");
                })
                ->addColumn('antrian', function ($v) {
                    return '<span data-order="' . intval($v->no_antrian) . '">' . $v->no_antrian . '</span>';
                })
                ->addColumn('no_rm', function($v) { return $v->no_rm ?? '-'; })
                ->addColumn('nama_pasien', function ($v) {
                    // Only the name: flags (age, member, merchandise, review, ...) are drawn client-side
                    return $v->nama_pasien ?? '-';
                })
                ->addColumn('tanggal', function ($v) {
                    return \Carbon\Carbon::parse($v->tanggal_visitation)->translatedFormat('j F Y');
                })
                ->addColumn('referral_display', function ($v) {
                    // Type on top, who referred as a small line under it
                    [$type, $detail] = self::referralParts($v);
                    return '<div class="rj-main">' . e($type) . '</div>'
                        . ($detail ? '<div><small class="rj-sub">' . e($detail) . '</small></div>' : '');
                })
                ->addColumn('metode_bayar', function($v) { return $v->metode_bayar_nama ?? '-'; })
                ->addColumn('spesialisasi', function ($v) {
                    return $v->spesialisasi_nama ?? '-';
                })
                ->addColumn('dokter_nama', function ($v) {
                    return $v->dokter_user_name ?? '-';
                })
                ->addColumn('dokumen', function ($v) {
                    $user = Auth::user();
                    $actionButtons = [];
                    // Dokter actions wait for the perawat's asesmen (vital signs, alergi) and show greyed out until then
                    // (a visit the dokter already finished without it stays open for the rekam medis)
                    $waitingForPerawat = $user->hasRole('Dokter') && !$user->hasRole('Perawat') && empty($v->status_dokumen)
                        && (int) $v->status_kunjungan !== 2;
                    $waitingButton = function (string $icon, string $label, string $title = 'Menunggu asesmen perawat') {
                        return '<span class="btn btn-sm btn-light text-muted" style="cursor:not-allowed;" aria-disabled="true" title="' . e($title) . '"><i class="' . $icon . ' mr-1"></i>' . e($label) . '</span>';
                    };
                    // Count inside the button (not a floating corner badge, which overlapped the next button)
                    $countBadge = fn (int $n) => $n > 0 ? '<span class="rj-btn-count">' . $n . '</span>' : '';
                    $isVaksinVisit = (int) $v->jenis_kunjungan === Visitation::TYPE_VAKSIN;
                    $hasScreeningVaksin = !empty($v->has_screening_vaksin);
                    $isClinicalVisit = Visitation::isClinicalType($v->jenis_kunjungan);
                    if ($user->hasRole('Perawat') && !$isClinicalVisit) {
                        // Produk / Lab / Event / Marketplace / Reseller: no asesmen (saving one would reopen a finished
                        // visit); only old screening data stays viewable.
                        $visitationId = (string) $v->id;
                        if (!empty($v->has_screening_batuk)) {
                            $actionButtons[] = '<button class="btn btn-sm btn-outline-secondary view-screening-btn" title="Screening Batuk" data-visitation-id="' . $visitationId . '"><i class="fas fa-lungs"></i></button>';
                        }
                        if ($hasScreeningVaksin) {
                            $actionButtons[] = '<button class="btn btn-sm btn-outline-secondary view-screening-vaksin-btn" title="Screening Vaksin" data-visitation-id="' . $visitationId . '"><i class="fas fa-syringe"></i></button>';
                        }
                    } elseif ($user->hasRole('Perawat')) {
                        $visitationId = (string) $v->id;
                        if (!empty($v->has_screening_batuk)) {
                            $actionButtons[] = '<a href="' . route('erm.asesmenperawat.create', $v->id) . '" class="btn btn-sm btn-primary" title="Dokumen"><i class="fas fa-file-alt mr-1"></i>Dokumen</a>';
                            $actionButtons[] = '<button class="btn btn-sm btn-outline-secondary view-screening-btn" title="Screening Batuk" data-visitation-id="' . $visitationId . '"><i class="fas fa-lungs"></i></button>';
                        } else {
                            $actionButtons[] = '<button class="btn btn-sm btn-primary screening-btn" title="Dokumen" data-visitation-id="' . $visitationId . '"><i class="fas fa-file-alt mr-1"></i>Dokumen</button>';
                        }
                        // Screening vaksin belongs to Vaksin visits; other visits only keep a view button for old data
                        if ($hasScreeningVaksin) {
                            $actionButtons[] = '<button class="btn btn-sm btn-outline-secondary view-screening-vaksin-btn" title="Screening Vaksin" data-visitation-id="' . $visitationId . '"><i class="fas fa-syringe"></i></button>';
                        } elseif ($isVaksinVisit) {
                            $actionButtons[] = '<button class="btn btn-sm btn-outline-primary screening-vaksin-btn" title="Screening Vaksin wajib diisi sebelum vaksin" data-visitation-id="' . $visitationId . '"><i class="fas fa-syringe mr-1"></i>Screening</button>';
                        }
                        // "Tindakan saja" (asesmen dokter skipped in the asesmen perawat): the perawat records the tindakan
                        if (!empty($v->dokter_dilewati)) {
                            $tindakanCount = intval($v->riwayat_tindakan_count ?? 0);
                            $actionButtons[] = '<a href="' . route('erm.tindakan.create', $v->id) . '" class="btn btn-sm btn-outline-secondary" title="Tindakan saja (tanpa asesmen dokter)"><i class="fas fa-stethoscope mr-1"></i>Tindakan' . $countBadge($tindakanCount) . '</a>';
                        }
                    } elseif ($user->hasRole('Dokter')) {
                        $tindakanUrl = route('erm.tindakan.create', $v->id);
                        $tindakanCount = intval($v->riwayat_tindakan_count ?? 0);
                        if ($v->status_dokumen === 'asesmen' || (empty($v->status_dokumen) && !$waitingForPerawat && Visitation::isClinicalType($v->jenis_kunjungan))) {
                            $url = route('erm.asesmendokter.create', $v->id);
                            $actionButtons[] = '<a href="' . $url . '" class="btn btn-sm btn-primary" title="Asesmen"><i class="fas fa-user-md mr-1"></i>Asesmen</a>';
                        } elseif ($v->status_dokumen === 'cppt') {
                            $url = route('erm.cppt.create', $v->id);
                            $actionButtons[] = '<a href="' . $url . '" class="btn btn-sm btn-primary" title="CPPT"><i class="fas fa-notes-medical mr-1"></i>CPPT</a>';
                        } elseif ($waitingForPerawat) {
                            $actionButtons[] = $waitingButton('fas fa-user-md', 'Asesmen');
                        }
                        // Tindakan already recorded stays reachable
                        if ($waitingForPerawat && $tindakanCount === 0) {
                            $actionButtons[] = $waitingButton('fas fa-stethoscope', 'Tindakan');
                        } else {
                            $actionButtons[] = '<a href="' . $tindakanUrl . '" class="btn btn-sm btn-outline-secondary" title="Tindakan"><i class="fas fa-stethoscope mr-1"></i>Tindakan' . $countBadge($tindakanCount) . '</a>';
                        }
                    } elseif ($user->hasRole('Admin') && $isClinicalVisit) {
                        // Admin (not Perawat / Dokter): every dokumen page of the visit, e.g. for checking and testing
                        $adminLink = function (string $url, string $icon, string $label, string $class) {
                            return '<a href="' . $url . '" class="btn btn-sm ' . $class . '" title="' . e($label) . ' (akses Admin)"><i class="' . $icon . ' mr-1"></i>' . e($label) . '</a>';
                        };
                        // Admin only opens the pages to check them: one neutral style, no workflow colours
                        $actionButtons[] = $adminLink(route('erm.asesmenperawat.create', $v->id), 'fas fa-file-alt', 'As. Perawat', 'btn-outline-secondary');
                        $actionButtons[] = $adminLink(route('erm.asesmendokter.create', $v->id), 'fas fa-user-md', 'Asesmen', 'btn-outline-secondary');
                        $actionButtons[] = $adminLink(route('erm.cppt.create', $v->id), 'fas fa-notes-medical', 'CPPT', 'btn-outline-secondary');
                    }

                    // Slimming / Vaksin / MCU visit: shortcut to its own page, for every role only once the
                    // perawat's asesmen (and for Vaksin the screening vaksin) is done. The page checks it too.
                    $servicePage = Visitation::servicePage($v->jenis_kunjungan, (string) $v->id);
                    $serviceBlockers = Visitation::serviceBlockers($v->jenis_kunjungan, $v->status_dokumen, $hasScreeningVaksin);
                    if ($servicePage && $serviceBlockers) {
                        $actionButtons[] = $waitingButton($servicePage['icon'], $servicePage['label'], 'Menunggu ' . implode(' dan ', $serviceBlockers));
                    } elseif ($servicePage) {
                        $actionButtons[] ='<a href="' . $servicePage['url'] . '" class="btn btn-sm btn-outline-secondary" title="Buka halaman ' . e($servicePage['label']) . '"><i class="' . $servicePage['icon'] . ' mr-1"></i>' . e($servicePage['label']) . '</a>';
                    }

                    // Perawat "Masuk": the last perawat step. After the asesmen (and screening vaksin) the patient
                    // usually waits; the perawat presses it when the patient actually enters the dokter's room.
                    $status = (int) $v->status_kunjungan;
                    if ($user->hasRole('Perawat') && $isClinicalVisit && !in_array($status, [2, Visitation::STATUS_DIBATALKAN], true)) {
                        $masukMissing = Visitation::perawatStepsMissing($v->jenis_kunjungan, $v->status_dokumen, $hasScreeningVaksin);
                        $masukAt = !empty($v->masuk_ruangan_at) ? \Carbon\Carbon::parse($v->masuk_ruangan_at)->format('H.i') : null;
                        $masukData = ' data-visitation-id="' . e($v->id) . '" data-pasien-nama="' . e($v->nama_pasien ?? 'Pasien') . '"';
                        if ($masukMissing) {
                            $actionButtons[] = $waitingButton('fas fa-door-open', 'Masuk', 'Menunggu ' . implode(' dan ', $masukMissing));
                        } elseif ($masukAt) {
                            // Already in: shows the time; clicking only re-sends the notification
                            $actionButtons[] = '<button class="btn btn-sm btn-outline-secondary btn-notify-dokter-patient-enter" title="Pasien masuk ruangan pukul ' . $masukAt . '. Klik untuk kirim ulang notifikasi ke dokter." data-resend="1"' . $masukData . '><i class="fas fa-check mr-1"></i>Masuk ' . $masukAt . '</button>';
                        } else {
                            $actionButtons[] = '<button class="btn btn-sm btn-outline-primary btn-notify-dokter-patient-enter" title="Pasien memasuki ruangan dokter: catat & beri tahu dokter"' . $masukData . '><i class="fas fa-door-open mr-1"></i>Masuk</button>';
                        }
                    }

                    $labCount = intval($v->lab_permintaan_count ?? 0);
                    $allLabCompleted = $labCount > 0 && intval($v->lab_permintaan_completed_count ?? 0) === $labCount;
                    if ($user->hasAnyRole(['Lab', 'Admin']) && ($labCount > 0 || (int) $v->jenis_kunjungan === 3)) {
                        // Lab staff open the E-Lab page directly (replaces the old E-Lab visit list).
                        // One solid button per row at most: the next step. Status itself shows in the Status column chips.
                        // solid only while lab work is still open (the next thing to do); done / empty stays outlined
                        $labLinkClass = ($labCount > 0 && !$allLabCompleted) ? 'btn-primary' : 'btn-outline-secondary';
                        $labTitle = $labCount === 0 ? 'Buka E-Lab' : ($allLabCompleted ? 'Semua permintaan lab selesai' : 'Ada permintaan lab belum selesai');
                        $actionButtons[] = '<a href="' . route('erm.elab.create', $v->id) . '" class="btn btn-sm ' . $labLinkClass . '" title="' . e($labTitle) . '"><i class="fas fa-flask mr-1"></i>E-Lab' . $countBadge($labCount) . '</a>';
                    }
                    // Other roles: lab result and surat are opened from their chips in the Status column (one place each)

                        $buttonHtml = '';
                        if (!empty($actionButtons)) {
                            $buttonHtml .= '<div class="d-inline-flex align-items-center">';
                            $buttonHtml .= '<div class="btn-group btn-group-sm" role="group">' . implode('', $actionButtons) . '</div>';
                            $buttonHtml .= '</div>';
                        }

                        return $buttonHtml;
                    })
                // What this visit already contains (tindakan, lab, resep, rujuk, surat), so the perawat sees it at a glance
                ->addColumn('isi_kunjungan', function ($v) {
                    $isiItems = [];
                    // A no-show (clinical, day passed, never assessed) gets no grey "not yet" tiles
                    $isNoShow = Visitation::isClinicalType($v->jenis_kunjungan)
                        && (int) ($v->status_kunjungan ?? 0) === 0 && empty($v->status_dokumen)
                        && substr((string) $v->tanggal_visitation, 0, 10) < now()->toDateString();
                    $tindakanCount = intval($v->riwayat_tindakan_count ?? 0);
                    if ($tindakanCount > 0) {
                        // Yellow while running, green when every tindakan's SPK is completed
                        $tindakanDone = intval($v->riwayat_tindakan_done_count ?? 0) >= $tindakanCount;
                        $isiItems[] = ['fas fa-stethoscope', $tindakanDone ? 'Tindakan selesai' : 'Tindakan berlangsung', $tindakanCount, $tindakanDone ? 'ok' : 'warn'];
                    }
                    $tanpaInformConsent = intval($v->tindakan_tanpa_ic ?? 0);
                    $labCount = intval($v->lab_permintaan_count ?? 0);
                    if ($labCount > 0) {
                        $allLabCompleted = intval($v->lab_permintaan_completed_count ?? 0) === $labCount;
                        $isiItems[] = ['fas fa-flask', ($allLabCompleted ? 'Lab selesai' : 'Lab')
                            . ($v->hasil_lab_ditunggu === null ? '' : ($v->hasil_lab_ditunggu ? ' (hasil ditunggu)' : ' (hasil lewat telemedicine)')), $labCount, $allLabCompleted ? 'lab-done' : 'lab'];
                    }
                    if (!empty($v->resep_done)) {
                        $isiItems[] = ['fas fa-pills', 'Resep sudah disubmit farmasi', 0, 'ok'];
                    } elseif (!empty($v->has_resep)) {
                        $isiItems[] = ['fas fa-pills', 'Resep belum disubmit farmasi', 0, 'warn'];
                    } elseif (Visitation::isClinicalType($v->jenis_kunjungan) && !$isNoShow) {
                        $isiItems[] = ['fas fa-pills', 'Belum ada resep', 0, 'resep'];
                    }
                    // Pembayaran: grey = belum ada invoice, yellow = invoice dibuat (belum lunas), green = sudah dibayar
                    $invoiceState = (int) ($v->invoice_state ?? 0);
                    if ($invoiceState === 2) {
                        $isiItems[] = ['fas fa-money-bill-wave', 'Sudah dibayar', 0, 'ok'];
                    } elseif ($invoiceState === 1) {
                        $isiItems[] = ['fas fa-money-bill-wave', 'Invoice sudah dibuat, belum lunas', 0, 'warn'];
                    } elseif (!$isNoShow) {
                        $isiItems[] = ['fas fa-money-bill-wave', 'Belum transaksi', 0, 'bayar'];
                    }
                    if (!empty($v->has_rujuk)) {
                        $isiItems[] = ['fas fa-share-alt', 'Rujuk', 0, 'rujuk'];
                    }
                    $suratLabels = [];
                    if (intval($v->surat_istirahat_count ?? 0) > 0) {
                        $suratLabels[] = 'Istirahat';
                    }
                    if (intval($v->surat_mondok_count ?? 0) > 0) {
                        $suratLabels[] = 'Mondok';
                    }
                    if (!empty($v->has_surat_diagnosa)) {
                        $suratLabels[] = 'Diagnosa';
                    }
                    if (!empty($v->has_surat_sehat)) {
                        $suratLabels[] = 'Sehat';
                    }
                    if ($suratLabels) {
                        $isiItems[] = ['fas fa-envelope-open-text', 'Surat ' . implode(', ', $suratLabels), 0, 'surat'];
                    }
                    if (!$isiItems && $tanpaInformConsent === 0) {
                        return ''; // the Tahap Pelayanan line above is enough
                    }

                    // Icon only (the stage badge above carries the text); the name is in the tooltip, a count as a small number.
                    // Lab and surat are the only place for these on the row, so they open their content:
                    // lab -> popup hasil lab (.lab-icon handler), surat mondok -> the letter.
                    $suratMondokUrl = (intval($v->surat_mondok_count ?? 0) > 0 && !empty($v->latest_surat_mondok_id))
                        ? route('surat.mondok', $v->latest_surat_mondok_id) : null;
                    $html = '<div class="rj-isi-kunjungan">';
                    foreach ($isiItems as [$icon, $label, $count, $kind]) {
                        $tooltip = $label . ($count > 0 ? ': ' . $count : '') . ($kind === 'lab' ? ' (belum selesai)' : '');
                        // Lab: a second icon beside the flask tells how the hasil is discussed (jam = ditunggu, HP = telemedicine)
                        $iconHasil = in_array($kind, ['lab', 'lab-done'], true) && $v->hasil_lab_ditunggu !== null
                            ? '<i class="fas ' . ($v->hasil_lab_ditunggu ? 'fa-clock' : 'fa-mobile-alt') . '"></i>' : '';
                        $inner = '<i class="' . $icon . '"></i>' . $iconHasil . ($count > 1 ? '<b>' . $count . '</b>' : '');
                        // Colour: green = done (surat made, lab / tindakan / resep finished), yellow = running, grey = not yet
                        $cls = 'rj-isi-chip rj-isi-' . $kind . ($kind === 'surat' ? ' rj-isi-ok' : '');
                        if ($kind === 'lab' || $kind === 'lab-done') {
                            $tooltip .= '. Klik untuk lihat permintaan lab.';
                            $html .= '<button type="button" class="' . $cls . ' rj-isi-click lab-icon" data-visitation-id="' . e($v->id) . '" title="' . e($tooltip) . '" aria-label="' . e($tooltip) . '">' . $inner . '</button>';
                        } elseif ($kind === 'surat' && $suratMondokUrl) {
                            $tooltip .= '. Klik untuk buka Surat Mondok.';
                            $html .= '<a href="' . $suratMondokUrl . '" target="_blank" class="' . $cls . ' rj-isi-click js-surat-kertas" title="' . e($tooltip) . '" aria-label="' . e($tooltip) . '">' . $inner . '</a>';
                        } else {
                            $html .= '<span class="' . $cls . '" title="' . e($tooltip) . '" aria-label="' . e($tooltip) . '">' . $inner . '</span>';
                        }
                    }
                    if ($tanpaInformConsent > 0) {
                        $tooltip = $tanpaInformConsent . ' tindakan belum diisi inform consent. Klik untuk mengisi.';
                        $html .= '<a href="' . route('erm.tindakan.create', $v->id) . '" class="rj-isi-chip rj-isi-ic-warning" title="' . e($tooltip) . '" aria-label="' . e($tooltip) . '">'
                            . '<i class="fas fa-file-signature"></i>' . ($tanpaInformConsent > 1 ? '<b>' . $tanpaInformConsent . '</b>' : '') . '</a>';
                    }
                    return $html . '</div>';
                })
                // Klinik logo left of the Kunjungan cell (same as Billing / E-Resep)
                ->addColumn('klinik_logo_url', fn ($v) => Klinik::logoUrl($v->klinik_logo ?? null))
                ->addColumn('waktu_kunjungan', function ($v) {
                    return $v->waktu_kunjungan ? substr($v->waktu_kunjungan, 0, 5) : '-';
                })
                // Reduce JSON payload: keep only fields actually used by DataTables JS.
                // Values still used inside the generated HTML (e.g. WA button) are embedded in `dokumen`.
                ->removeColumn('status_dokumen')
                ->removeColumn('klinik_logo')
                ->removeColumn('metode_bayar_nama')
                ->removeColumn('dokter_user_name')
                ->removeColumn('spesialisasi_nama')
                ->removeColumn('has_screening_batuk')
                ->removeColumn('has_screening_vaksin')
                ->removeColumn('has_resep')
                ->removeColumn('has_rujuk')
                ->removeColumn('has_surat_diagnosa')
                ->removeColumn('has_surat_sehat')
                ->removeColumn('asesmen_penunjang_created_at')
                ->removeColumn('cppt_created_at')
                ->rawColumns(['antrian', 'nama_pasien', 'referral_display', 'isi_kunjungan', 'dokumen'])
                ->with('jenis_counts', $jenisCounts)
                ->make(true);
            } catch (\Exception $e) {
                Log::error('RawatJalanController@index AJAX error: ' . $e->getMessage(), ['exception' => $e]);
                return response()->json(['error' => 'Internal Server Error'], 500);
            }
        }

        // Defer statistics: keep initial page render light.
        // The stats cards will be populated via AJAX (updateStats() -> erm.rawatjalans.stats) after first paint.
        $stats = [
            'total' => '...',
            'tidak_datang' => '...',
            'belum_diperiksa' => '...',
            'sudah_diperiksa' => '...',
            'dibatalkan' => '...',
            'rujuk' => '...',
            'lab_permintaan' => '...',
        ];

        // Same lists / user values as the page script (assets/index.js), whose URL carries their hash
        $jsData = $this->assetsJsData();
        $assetsJsVersion = $this->assetsJsVersion($jsData);
        extract($jsData);

        // With logo for the Klinik filter (own cache key: 'erm_kliniks' is id + nama only elsewhere)
        $kliniks = Cache::remember('erm_kliniks_logo', 300, function() {
            return Klinik::select('id', 'nama', 'logo')->orderBy('nama')->get();
        });
        return view('erm.rawatjalans.index', compact('dokters', 'metodeBayar', 'role', 'kliniks', 'stats', 'defaultDokterId', 'isDokter', 'assetsJsVersion'));
    }

    /**
     * [from, to] as plain dates for whereBetween on tanggal_visitation (a DATE column): same rows as two
     * whereDate() calls, but without DATE() around the column, so its index is used.
     */
    private static function dateRange($from, $to): array
    {
        return [
            \Carbon\Carbon::parse($from)->toDateString(),
            \Carbon\Carbon::parse($to)->toDateString(),
        ];
    }

    /** Lab staff without a clinical / front-desk role: their list is narrowed to visits with lab work. */
    private function isLabOnlyUser($user): bool
    {
        return $user
            && $user->hasRole('Lab')
            && !$user->hasAnyRole(['Dokter', 'Perawat', 'Admin', 'Pendaftaran']);
    }

    /**
     * Get visitation statistics based on status_kunjungan
     */
    private function getVisitationStats()
    {
        // Build cache key based on date and current user/dokter restriction
        $user = Auth::user();
        $dokter = null;
        if ($user && $user->hasRole('Dokter') && !$user->hasRole('Admin')) {
            $dokter = Dokter::where('user_id', $user->id)->first();
        }

        $today = now()->format('Y-m-d');
        $cacheKey = 'visitation_stats_' . $today . '_dok_' . ($dokter ? $dokter->id : 'all');

        return Cache::remember($cacheKey, 10, function() use ($today, $dokter) {
            // Use a single aggregated query to compute counts
            $query = DB::table('erm_visitations')
                ->selectRaw(
                    "COUNT(*) as total,
                    SUM(CASE WHEN status_kunjungan = 0 THEN 1 ELSE 0 END) as tidak_datang,
                    SUM(CASE WHEN status_kunjungan = 1 THEN 1 ELSE 0 END) as belum_diperiksa,
                    SUM(CASE WHEN status_kunjungan = 2 THEN 1 ELSE 0 END) as sudah_diperiksa,
                    SUM(CASE WHEN status_kunjungan = 7 THEN 1 ELSE 0 END) as dibatalkan"
                )
                ->whereIn('jenis_kunjungan', [1, 2, 4, 5, 6, 7, 8, 9])
                ->whereDate('tanggal_visitation', $today);

            if ($dokter) {
                $query->where('dokter_id', $dokter->id);
            }

            $row = $query->first();

            $rujukQuery = Rujuk::whereHas('visitation', function($q) use ($today) {
                $q->whereDate('tanggal_visitation', $today);
            });
            if ($dokter) {
                $rujukQuery->where(function($r) use ($dokter) {
                    $r->where('dokter_pengirim_id', $dokter->id)
                      ->orWhere('dokter_tujuan_id', $dokter->id)
                      ->orWhereHas('visitation', function($v) use ($dokter) {
                          $v->where('dokter_id', $dokter->id);
                      });
                });
            }

            return [
                'total' => $row->total ?? 0,
                'tidak_datang' => $row->tidak_datang ?? 0,
                'belum_diperiksa' => $row->belum_diperiksa ?? 0,
                'sudah_diperiksa' => $row->sudah_diperiksa ?? 0,
                'dibatalkan' => $row->dibatalkan ?? 0,
                'rujuk' => $rujukQuery->count(),
            ];
        });
    }

    /**
     * Get visitation statistics via AJAX for dynamic updates
     */
    public function getStats(Request $request)
    {
        try {
            $user = Auth::user();

            $start = $request->start_date;
            $end = $request->end_date;
            if (!$start || !$end) {
                $start = $end = now()->format('Y-m-d');
            }

            // Same dokter / klinik / visit-type rules as the table, so a card equals the rows it stands for
            $dokterFilter = $this->rawatJalanDokterFilter($request);
            $klinikFilter = $this->normalizeOptionalFilterValue($request->input('klinik_id'));
            $scopeKey = ($user && $user->hasRole('Dokter') ? 'dokter' : 'all') . ($this->isLabOnlyUser($user) ? '_lab' : '');

            $cacheKey = 'getstats_v2_' . $start . '_' . $end . '_dok_' . ($dokterFilter ?? 'all') . '_klinik_' . ($klinikFilter ?? 'all') . '_' . $scopeKey;

            $stats = Cache::remember($cacheKey, 5, function () use ($user, $start, $end, $dokterFilter, $klinikFilter) {
                $query = DB::table('erm_visitations')
                    ->selectRaw(
                        "COUNT(*) as total,
                        SUM(CASE WHEN status_kunjungan = 0 THEN 1 ELSE 0 END) as tidak_datang,
                        SUM(CASE WHEN status_kunjungan = 1 THEN 1 ELSE 0 END) as belum_diperiksa,
                        SUM(CASE WHEN status_kunjungan = 2 THEN 1 ELSE 0 END) as sudah_diperiksa,
                        SUM(CASE WHEN status_kunjungan = 7 THEN 1 ELSE 0 END) as dibatalkan"
                    )
                    ->whereBetween('tanggal_visitation', self::dateRange($start, $end))
                    ->when($dokterFilter, fn ($q) => $q->where('dokter_id', $dokterFilter))
                    ->when($klinikFilter, fn ($q) => $q->where('klinik_id', $klinikFilter));
                $this->scopeRawatJalanVisits($query, $user);
                $row = $query->first();

                return [
                    'total' => $row->total ?? 0,
                    'tidak_datang' => $row->tidak_datang ?? 0,
                    'belum_diperiksa' => $row->belum_diperiksa ?? 0,
                    'sudah_diperiksa' => $row->sudah_diperiksa ?? 0,
                    'dibatalkan' => $row->dibatalkan ?? 0,
                    'rujuk' => $this->rujukStatsQuery($start, $end, $dokterFilter, $klinikFilter)->count(),
                    // Visits with a lab request (the list groups per visit), not the number of tests
                    'lab_permintaan' => $this->labStatsQuery($user, $start, $end, $dokterFilter, $klinikFilter)
                        ->distinct()->count('visitation_id'),
                ];
            });

            return response()->json($stats);
        } catch (\Exception $e) {
            Log::error('RawatJalanController@getStats error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
                'user_id' => Auth::id()
            ]);
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * Dokter filter of the Rawat Jalan page: the chosen dokter; with no dokter_id sent at all, a Dokter user
     * sees their own visits (also with the Admin role). "Semua dokter" (empty / __all__) means no filter.
     */
    private function rawatJalanDokterFilter(Request $request)
    {
        $dokterFilter = $this->normalizeOptionalFilterValue($request->input('dokter_id'));
        if ($dokterFilter) {
            return $dokterFilter;
        }

        $user = Auth::user();
        if ($user && $user->hasRole('Dokter') && !$request->has('dokter_id')) {
            return Dokter::where('user_id', $user->id)->value('id');
        }

        return null;
    }

    /**
     * Visit types the Rawat Jalan table shows to this user: a Dokter sees Konsultasi + Slimming / Vaksin / MCU,
     * others every type; Lab-only staff only visits with lab work. Shared by the table, the stats cards and their lists.
     */
    private function scopeRawatJalanVisits($query, $user, string $table = 'erm_visitations')
    {
        $query->whereIn($table . '.jenis_kunjungan', $user && $user->hasRole('Dokter') ? [1, 7, 8, 9] : [1, 2, 3, 4, 5, 6, 7, 8, 9]);

        if ($this->isLabOnlyUser($user)) {
            $query->where(function ($labQuery) use ($table) {
                $labQuery->where($table . '.jenis_kunjungan', 3)
                    ->orWhereExists(function ($sub) use ($table) {
                        $sub->select(DB::raw(1))
                            ->from('erm_lab_permintaan')
                            ->whereColumn('erm_lab_permintaan.visitation_id', $table . '.id');
                    });
            });
        }

        return $query;
    }

    /** Rujuk of visits in the date range; a dokter filter matches the pengirim, the tujuan or the visit's dokter. */
    private function rujukStatsQuery($start, $end, $dokterFilter, $klinikFilter)
    {
        return Rujuk::whereHas('visitation', function ($q) use ($start, $end, $klinikFilter) {
            $q->whereBetween('tanggal_visitation', self::dateRange($start, $end))
                ->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
                ->when($klinikFilter, fn ($v) => $v->where('klinik_id', $klinikFilter));
        })->when($dokterFilter, function ($query) use ($dokterFilter) {
            $query->where(function ($r) use ($dokterFilter) {
                $r->where('dokter_pengirim_id', $dokterFilter)
                    ->orWhere('dokter_tujuan_id', $dokterFilter)
                    ->orWhereHas('visitation', fn ($v) => $v->where('dokter_id', $dokterFilter));
            });
        });
    }

    /**
     * Lab requests of visits the table shows. The dokter filter goes through the visit's dokter:
     * erm_lab_permintaan.dokter_id holds the requesting user's id, not an erm_dokters id.
     */
    private function labStatsQuery($user, $start, $end, $dokterFilter, $klinikFilter)
    {
        return LabPermintaan::whereHas('visitation', function ($q) use ($user, $start, $end, $dokterFilter, $klinikFilter) {
            $q->whereBetween('tanggal_visitation', self::dateRange($start, $end))
                ->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
                ->when($dokterFilter, fn ($v) => $v->where('dokter_id', $dokterFilter))
                ->when($klinikFilter, fn ($v) => $v->where('klinik_id', $klinikFilter));
            $this->scopeRawatJalanVisits($q, $user);
        });
    }

    /**
     * Return list of rujuk records for AJAX modal
     */
    public function listRujuks(Request $request)
    {
        // Same rules as the Rujuk card (getStats): visit date range, klinik, dokter as pengirim / tujuan / visit dokter
        $start = $request->start_date ?: now()->format('Y-m-d');
        $end = $request->end_date ?: $start;
        $query = $this->rujukStatsQuery(
            $start,
            $end,
            $this->rawatJalanDokterFilter($request),
            $this->normalizeOptionalFilterValue($request->input('klinik_id'))
        )
            ->with(['pasien:id,nama,tanggal_lahir', 'dokterPengirim.user:id,name', 'dokterTujuan.user:id,name', 'visitation'])
            ->orderBy('created_at', 'desc');

        $rujuks = $query->get();

        return response()->json(['data' => $rujuks]);
    }

    /**
     * Surat rujukan / permintaan konsultasi as a PDF (?kertas=a4|a5), dated the day the rujuk was made and with the
     * letterhead of the dokter pengirim's klinik.
     */
    public function printRujukSurat(Request $request, $id)
    {
        $rujuk = Rujuk::with([
            'pasien', 'dokterPengirim.user', 'dokterPengirim.kliniks', 'dokterPengirim.klinik', 'dokterPengirim.spesialisasi',
            'dokterTujuan.user', 'visitation.klinik',
        ])->findOrFail($id);
        abort_if(!$rujuk->pasien, 404, 'Data pasien surat rujuk ini tidak ditemukan.');

        $tanggal = \Carbon\Carbon::parse($rujuk->created_at ?? optional($rujuk->visitation)->tanggal_visitation ?? now());
        $asal = $this->kunjunganAsalRujuk($rujuk, $tanggal);
        $pengirim = $rujuk->dokterPengirim;
        $klinikPengirim = $asal?->klinik ?? $pengirim?->kliniks->first() ?? $pengirim?->klinik ?? $rujuk->visitation?->klinik;
        // What the dokter pengirim recorded that same day (an older visit is not the reason of this rujuk)
        $catatan = null;
        if ($asal && \Carbon\Carbon::parse($asal->tanggal_visitation)->isSameDay($tanggal)) {
            $asal->load(\App\Support\ResumeMedis::relations());
            $catatan = \App\Support\ResumeMedis::alasanBelumBisa($asal) ? null : (new \App\Support\ResumeMedis($asal))->data();
        }
        [$kertas, $lebar] = \App\Support\PdfLetterhead::kertas($request->query('kertas'));
        $ttdFile = basename((string) optional($rujuk->dokterPengirim)->ttd);

        try {
            return \App\Support\PdfLetterhead::suratPdf('erm.rujuk.surat_pdf', [
                'rujuk' => $rujuk,
                'catatan' => $catatan,
                'identitas' => \App\Support\IdentitasPasien::untuk($rujuk->pasien, $tanggal),
                'kop' => \App\Support\PdfLetterhead::forKlinik($klinikPengirim),
                'kopPaper' => $lebar,
                'tanggal_surat' => $tanggal->copy()->locale('id')->translatedFormat('j F Y'),
                'nama_dokter' => $rujuk->dokterPengirim->user->name ?? '-',
                'ttd' => $ttdFile !== '' ? \App\Support\PdfLetterhead::logo('img/qr/' . $ttdFile, 300) : null,
            ], $kertas)->stream('surat_rujuk_' . $rujuk->id . '.pdf');
        } catch (\Throwable $e) {
            Log::error('Surat rujuk PDF gagal dibuat: ' . $e->getMessage(), ['id' => $id]);
            abort(500, 'PDF surat rujuk gagal dibuat.');
        }
    }

    /**
     * The visit the patient was referred from: their last one to the dokter pengirim (a rujuk only stores the new
     * visit, at the dokter tujuan).
     */
    private function kunjunganAsalRujuk(Rujuk $rujuk, \Carbon\Carbon $tanggal): ?Visitation
    {
        $pengirim = $rujuk->dokterPengirim;

        return $pengirim ? Visitation::with('klinik')
            ->where('pasien_id', $rujuk->pasien_id)->where('dokter_id', $pengirim->id)
            ->when($rujuk->visitation_id, fn ($q) => $q->where('id', '!=', $rujuk->visitation_id))
            ->where('status_kunjungan', '!=', Visitation::STATUS_DIBATALKAN)
            ->whereDate('tanggal_visitation', '<=', $tanggal->toDateString())
            ->latest('tanggal_visitation')->latest('id')->first() : null;
    }

    /**
     * Return list of Lab Permintaan (lab requests) for the stats modal
     */
    public function listLabPermintaan(Request $request)
    {
        try {
            $start = $request->start_date ?: now()->format('Y-m-d');
            $end = $request->end_date ?: $start;

            // Same rules as the Lab card (getStats)
            $query = $this->labStatsQuery(
                Auth::user(),
                $start,
                $end,
                $this->rawatJalanDokterFilter($request),
                $this->normalizeOptionalFilterValue($request->input('klinik_id'))
            )->with([
                'visitation:id,pasien_id,dokter_id,klinik_id,tanggal_visitation,no_antrian' . (Visitation::tracksHasilLabDitunggu() ? ',hasil_lab_ditunggu' : ''),
                'visitation.pasien:id,nama',
                'labTest:id,nama',
                'dokter.user:id,name'
            ]);

            $labsRaw = $query->orderBy('created_at','desc')->get();

            // Group by visitation_id
            $grouped = $labsRaw->groupBy('visitation_id')->map(function($collection) {
                $first = $collection->first();
                $tests = $collection->map(function($l){
                    // Processing duration per test
                    $processMinutes = null; $processSeconds = null; $processHuman = null;
                    if ($l->processed_at && $l->completed_at) {
                        $processSeconds = $l->completed_at->diffInSeconds($l->processed_at);
                        $processMinutes = (int) floor($processSeconds / 60);
                        // human friendly (e.g. "2m 15s" or "35s")
                        $remaining = $processSeconds % 60;
                        if ($processMinutes > 0) {
                            $processHuman = $processMinutes . 'm' . ($remaining ? ' ' . $remaining . 's' : '');
                        } else {
                            $processHuman = $remaining . 's';
                        }
                    }
                    return [
                        'name' => $l->labTest?->nama ?? '-',
                        'status' => $l->status ?? '-',
                        'processed_at' => optional($l->processed_at)->format('Y-m-d H:i:s'),
                        'completed_at' => optional($l->completed_at)->format('Y-m-d H:i:s'),
                        'process_time_minutes' => $processMinutes,
                        'process_time_seconds' => $processSeconds,
                        'process_time_human' => $processHuman,
                    ];
                })->values();
                $statuses = $collection->map(function($l){ return $l->status ?? '-'; })->unique()->values(); // kept if needed for other views

                // Aggregate earliest processed and latest completed for visitation scope (optional UI usage)
                $earliestProcessed = $collection->filter(fn($l) => $l->processed_at)->min('processed_at');
                $latestCompleted = $collection->filter(fn($l) => $l->completed_at)->max('completed_at');
                $aggregateProcessMinutes = null; $aggregateProcessSeconds = null; $aggregateProcessHuman = null;
                if ($earliestProcessed && $latestCompleted) {
                    $aggregateProcessSeconds = $latestCompleted->diffInSeconds($earliestProcessed);
                    $aggregateProcessMinutes = (int) floor($aggregateProcessSeconds / 60);
                    $remainingAgg = $aggregateProcessSeconds % 60;
                    if ($aggregateProcessMinutes > 0) {
                        $aggregateProcessHuman = $aggregateProcessMinutes . 'm' . ($remainingAgg ? ' ' . $remainingAgg . 's' : '');
                    } else {
                        $aggregateProcessHuman = $remainingAgg . 's';
                    }
                }

                return [
                    'visitation_id' => $first->visitation_id,
                    'pasien' => $first->visitation?->pasien?->nama ?? '-',
                    'lab_tests' => $tests,
                    'ditunggu' => $first->visitation?->hasil_lab_ditunggu,
                    'statuses' => $statuses, // legacy aggregate
                    'dokter' => $first->dokter?->user?->name ?? '-',
                    'tanggal' => optional($first->visitation)->tanggal_visitation,
                    'no_antrian' => optional($first->visitation)->no_antrian,
                    'created_at' => optional($first->created_at)->format('Y-m-d H:i:s'),
                    'duration_waiting' => $first->duration_waiting,
                    'duration_processing' => $first->duration_processing,
                    'duration_total' => $first->duration_total,
                    'aggregate_processed_at' => $earliestProcessed ? $earliestProcessed->format('Y-m-d H:i:s') : null,
                    'aggregate_completed_at' => $latestCompleted ? $latestCompleted->format('Y-m-d H:i:s') : null,
                    'aggregate_process_time_minutes' => $aggregateProcessMinutes,
                    'aggregate_process_time_seconds' => $aggregateProcessSeconds,
                    'aggregate_process_time_human' => $aggregateProcessHuman,
                ];
            })
                // The pasien who wait for an open hasil first; the rest stays newest first
                ->sortBy(fn ($g) => $g['ditunggu'] && $g['statuses']->diff(['completed', 'cancelled'])->isNotEmpty() ? 0 : 1)
                ->values();

            return response()->json(['data' => $grouped]);
        } catch(\Exception $e) {
            Log::error('listLabPermintaan error', ['msg'=>$e->getMessage()]);
            return response()->json(['data' => [], 'error' => 'Internal Server Error'], 500);
        }
    }

    public function patientVisitHistory($pasienId)
    {
        try {
            $visitations = Visitation::query()
                ->from('erm_visitations')
                ->leftJoin('erm_dokters as d', 'erm_visitations.dokter_id', '=', 'd.id')
                ->leftJoin('users as du', 'd.user_id', '=', 'du.id')
                ->leftJoin('erm_klinik as k', 'erm_visitations.klinik_id', '=', 'k.id')
                ->leftJoin('erm_metode_bayar as mb', 'erm_visitations.metode_bayar_id', '=', 'mb.id')
                ->where('erm_visitations.pasien_id', $pasienId)
                ->where('erm_visitations.status_kunjungan', '!=', 7)
                ->orderByDesc('erm_visitations.tanggal_visitation')
                ->orderByDesc('erm_visitations.waktu_kunjungan')
                ->orderByDesc('erm_visitations.id')
                ->limit(50)
                ->get([
                    'erm_visitations.id',
                    'erm_visitations.tanggal_visitation',
                    'erm_visitations.waktu_kunjungan',
                    'erm_visitations.no_antrian',
                    'du.name as dokter_nama',
                    'k.nama as klinik_nama',
                    'mb.nama as metode_bayar_nama',
                ])
                ->map(function ($visitation) {
                    $formattedDate = '-';
                    if ($visitation->tanggal_visitation) {
                        $formattedDate = Carbon::parse($visitation->tanggal_visitation)->translatedFormat('l, j F Y');
                        if (!empty($visitation->waktu_kunjungan)) {
                            $formattedDate .= ' - ' . substr((string) $visitation->waktu_kunjungan, 0, 5);
                        }
                    }

                    return [
                        'id' => $visitation->id,
                        'tanggal' => $formattedDate,
                        'dokter_nama' => $visitation->dokter_nama ?: '-',
                        'klinik_nama' => $visitation->klinik_nama ?: '-',
                        'no_antrian' => $visitation->no_antrian ?: '-',
                        'metode_bayar' => $visitation->metode_bayar_nama ?: '-',
                    ];
                })
                ->values();

            return response()->json(['data' => $visitations]);
        } catch (\Exception $e) {
            Log::error('patientVisitHistory error', ['pasien_id' => $pasienId, 'msg' => $e->getMessage()]);
            return response()->json(['data' => [], 'error' => 'Internal Server Error'], 500);
        }
    }

    public function cekAntrian(Request $request)
    {
        $tanggal = $request->tanggal;
        $dokter_id = $request->dokter_id;

        // Get the current max antrian number for the date and doctor
        $max = Visitation::whereDate('tanggal_visitation', $tanggal)
            ->where('dokter_id', $dokter_id)
            ->max('no_antrian');

        // Numbers to skip
        $skip = [3, 5];
        $next = ($max ?? 0) + 1;
        while (in_array($next, $skip)) {
            $next++;
        }

        return response()->json([
            'no_antrian' => $next
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'pasien_id' => 'required',
            'dokter_id' => 'required',
            'tanggal_visitation' => 'required|date',
            'no_antrian' => 'required|integer',
            'waktu_kunjungan' => 'nullable|date_format:H:i', // validate waktu_kunjungan
        ]);

        $oldVisit = $request->filled('visitation_id')
            ? Visitation::find($request->visitation_id, ['id', 'jenis_kunjungan', 'klinik_id', 'metode_bayar_id'])
            : null;

        // A rescheduled Slimming / Vaksin / MCU visit keeps its type; anything else becomes konsultasi
        $oldJenis = (int) ($oldVisit->jenis_kunjungan ?? 0);
        $jenis = in_array($oldJenis, [Visitation::TYPE_SLIMMING, Visitation::TYPE_VAKSIN, Visitation::TYPE_MCU], true)
            ? $oldJenis
            : Visitation::TYPE_KONSULTASI;

        // Duplicate rule: only ONE active visit of this type per pasien per tanggal PER DOKTER.
        // (If dokternya berbeda, boleh didaftarkan lagi.)
        $exists = Visitation::where('pasien_id', $request->pasien_id)
            ->whereDate('tanggal_visitation', $request->tanggal_visitation)
            ->where('dokter_id', $request->dokter_id)
            ->where('status_kunjungan', '!=', 7)
            ->where(function ($q) use ($jenis) {
                $q->where('jenis_kunjungan', $jenis);
                if ($jenis === Visitation::TYPE_KONSULTASI) {
                    $q->orWhereNull('jenis_kunjungan');
                }
            })
            ->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Pasien sudah didaftarkan untuk kunjungan hari ini dengan dokter yang sama.'
            ], 422);
        }

        // update kunjungan lama jadi progress 7
        if ($request->has('visitation_id')) {
            \App\Models\Finance\Invoice::assertNotLocked($request->visitation_id, 'Kunjungan ini sudah dibayar (lunas / piutang), jadi tidak dapat dijadwalkan ulang. Gunakan retur bila perlu dibatalkan.');
            Visitation::where('id', $request->visitation_id)->update([
                'status_kunjungan' => 7
            ]);
        }

        // buat kunjungan baru (same custom id + resep detail as VisitationController@store)
        $customId = now()->format('YmdHis') . str_pad(mt_rand(1, 9999999), 7, '0', STR_PAD_LEFT);
        Visitation::create([
            'id' => $customId,
            'pasien_id' => $request->pasien_id,
            'dokter_id' => $request->dokter_id,
            'klinik_id' => $oldVisit->klinik_id ?? null,
            'tanggal_visitation' => $request->tanggal_visitation,
            'waktu_kunjungan' => $request->waktu_kunjungan, // save waktu_kunjungan
            'no_antrian' => $request->no_antrian,
            'metode_bayar_id' => $request->metode_bayar_id ?? $oldVisit->metode_bayar_id ?? 1,
            'status_kunjungan' => 0,
            'jenis_kunjungan' => $jenis,
            'user_id' => Auth::id(),
        ]);
        \App\Models\ERM\ResepDetail::create([
            'visitation_id' => $customId,
            'no_resep' => 'RSP' . $customId,
            'catatan_dokter' => null,
        ]);

        return response()->json(['message' => 'Berhasil menjadwalkan ulang pasien.']);
    }

    // Batalkan kunjungan
    public function batalkan(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
        ]);
        \App\Models\Finance\Invoice::assertNotLocked($request->visitation_id, 'Kunjungan ini sudah dibayar (lunas / piutang), jadi tidak dapat dibatalkan. Gunakan retur bila perlu dibatalkan.');
        $visitation = Visitation::findOrFail($request->visitation_id);
        $visitation->status_kunjungan = 7;
        $visitation->no_antrian = null;
        $visitation->save();
        return response()->json(['success' => true]);
    }

    /**
     * Permanently delete a visitation that is in 'dibatalkan' status (7).
     * Only users with Admin or Pendaftaran role may perform this.
     */
    public function forceDestroy(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
        ]);

        $user = Auth::user();
        // Allow Admin, Pendaftaran, Perawat or Lab to perform force delete
        if (!$user || ! $user->hasAnyRole(['Admin', 'Pendaftaran', 'Perawat', 'Lab'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $visitation = Visitation::findOrFail($request->visitation_id);

        if ($visitation->status_kunjungan != 7) {
            return response()->json(['success' => false, 'message' => 'Visitation is not in dibatalkan status'], 400);
        }

        // Deleting the visit takes its invoice with it (cascade): never when money or stock moved for it
        \App\Models\Finance\Invoice::assertNotLocked($visitation->id, 'Kunjungan ini sudah dibayar (lunas / piutang), jadi tidak dapat dihapus.');

        DB::beginTransaction();
        try {
            // Delete related screening, lab requests, rujuk and other related records if present
            if ($visitation->screeningBatuk) {
                $visitation->screeningBatuk()->delete();
            }
            if ($visitation->labPermintaan()->exists()) {
                $visitation->labPermintaan()->delete();
            }
            if ($visitation->resepDokter()->exists()) {
                $visitation->resepDokter()->delete();
            }
            if ($visitation->resepFarmasi()->exists()) {
                $visitation->resepFarmasi()->delete();
            }
            if ($visitation->cppt()->exists()) {
                $visitation->cppt()->delete();
            }
            // Any rujuk records referencing this visitation
            Rujuk::where('visitation_id', $visitation->id)->delete();

            // Finally delete the visitation itself
            $visitation->delete();

            DB::commit();
            Log::info('Visitation force deleted', ['visitation_id' => $request->visitation_id, 'user_id' => $user->id]);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to force delete visitation: ' . $e->getMessage(), ['visitation_id' => $request->visitation_id, 'user_id' => $user->id]);
            return response()->json(['success' => false, 'message' => 'Internal Server Error'], 500);
        }
    }

    // Edit antrian
    public function editAntrian(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'klinik_id' => 'nullable|exists:erm_klinik,id',
            'dokter_id' => 'required|exists:erm_dokters,id',
            'spesialisasi_id' => 'nullable|exists:erm_spesialisasis,id',
            'tanggal_visitation' => 'required|date',
            'metode_bayar_id' => 'required|exists:erm_metode_bayar,id',
            'no_antrian' => 'required|integer|min:1',
            'waktu_kunjungan' => 'nullable|date_format:H:i',
        ]);

        $visitation = Visitation::findOrFail($request->visitation_id);
        if ($request->filled('klinik_id')) {
            $visitation->klinik_id = $request->klinik_id;
        }
        $visitation->dokter_id = $request->dokter_id;
        // The saving hook falls back to the dokter's first spesialisasi in the klinik when this one doesn't fit
        if (Visitation::tracksSpesialisasi() && $request->has('spesialisasi_id')) {
            $visitation->spesialisasi_id = $request->spesialisasi_id ?: null;
        }
        $visitation->tanggal_visitation = $request->tanggal_visitation;
        $visitation->metode_bayar_id = $request->metode_bayar_id;
        $visitation->no_antrian = $request->no_antrian;
        if ($request->has('waktu_kunjungan')) {
            $visitation->waktu_kunjungan = $request->waktu_kunjungan;
        }
        // The paid invoice, omset and jasa medis follow the dokter / klinik / tanggal: fixed once paid
        // (filling one that was still empty, as on old visits, is fine)
        $diubah = array_filter(
            ['dokter_id', 'klinik_id', 'spesialisasi_id', 'tanggal_visitation'],
            fn ($kolom) => $visitation->isDirty($kolom) && !empty($visitation->getOriginal($kolom)) && !empty($visitation->$kolom)
        );
        if ($diubah) {
            \App\Models\Finance\Invoice::assertNotLocked($visitation->id, 'Kunjungan ini sudah dibayar (lunas / piutang), jadi dokter, klinik dan tanggalnya tidak dapat diubah. Batalkan pembayarannya dulu bila memang salah.');
        }

        // Another dokter / tanggal (compared as dates: the form and the column may hold a different format)
        $gantiDokter = (int) $visitation->getOriginal('dokter_id') !== (int) $visitation->dokter_id;
        $gantiTanggal = Carbon::parse($visitation->getOriginal('tanggal_visitation'))->toDateString() !== Carbon::parse($visitation->tanggal_visitation)->toDateString();
        $pesan = null;
        if ($gantiDokter || $gantiTanggal) {
            if ((int) $visitation->status_kunjungan !== Visitation::STATUS_DIBATALKAN && $visitation->adaKunjunganSama()) {
                return response()->json(['success' => false, 'message' => 'Pasien sudah punya kunjungan lain dengan dokter dan tanggal yang sama.'], 422);
            }
            // The rekam medis and the biaya konsultasi belong to the dokter who wrote them
            if ($gantiDokter && !empty($visitation->getOriginal('dokter_id')) && $visitation->rekamMedisDokterAda()) {
                if (!Auth::user()->hasRole('Admin')) {
                    return response()->json(['success' => false, 'message' => 'Dokter sebelumnya sudah mengisi rekam medis kunjungan ini, jadi dokternya hanya bisa diganti oleh Admin.'], 422);
                }
                $pesan = 'Dokter diganti setelah rekam medis diisi. Cek lagi biaya konsultasi di tagihan, karena masih dari dokter sebelumnya.';
            }
            // Not examined yet: the patient has to go into the new dokter's room, and Masuk tells that dokter
            if ((int) $visitation->status_kunjungan !== 2 && Visitation::tracksMasukRuangan() && $visitation->masuk_ruangan_at) {
                $visitation->masuk_ruangan_at = null;
                $pesan = 'Pasien kembali ke Menunggu Dokter. Perawat perlu menekan Masuk lagi supaya dokter mendapat notifikasi.';
            }
        }
        $visitation->save();
        return response()->json(['success' => true, 'pesan' => $pesan]);
    }

    /**
     * Update metode bayar for a visitation (AJAX)
     */
    public function updateMetodeBayar(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'metode_bayar_id' => 'required|exists:erm_metode_bayar,id',
        ]);

        try {
            $visitation = Visitation::findOrFail($request->visitation_id);
            $visitation->metode_bayar_id = $request->metode_bayar_id;
            $visitation->save();

            $metodeName = null;
            if ($visitation->metodeBayar) {
                $metodeName = $visitation->metodeBayar->nama;
            } else {
                $m = MetodeBayar::find($request->metode_bayar_id);
                $metodeName = $m ? $m->nama : null;
            }

            // Optionally clear related caches
            Cache::forget('visitation_stats_' . now()->format('Y-m-d') . '_dok_all');

            return response()->json(['success' => true, 'metode' => $metodeName]);
        } catch (\Exception $e) {
            Log::error('updateMetodeBayar error: ' . $e->getMessage(), ['request' => $request->all()]);
            return response()->json(['success' => false, 'message' => 'Internal Server Error'], 500);
        }
    }

    public function updateReferral(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'visitation_id' => 'required|exists:erm_visitations,id',
            ] + Pasien::referralInputRules());

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi update referral gagal.',
                    'stage' => 'validation',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $visitation = Visitation::findOrFail($request->visitation_id);
            $pasien = Pasien::findOrFail($visitation->pasien_id);

            try {
                $referralValues = Pasien::resolveReferralInput($request->all());
            } catch (\Illuminate\Validation\ValidationException $e) {
                return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
            }

            DB::transaction(function () use ($visitation, $pasien, $referralValues) {
                // Visit referral = transaction referral for this visit only.
                $visitation->forceFill($referralValues)->save();

                // The first visit defines the patient's source referral.
                if ($visitation->isFirstVisitOfPasien()) {
                    $pasien->forceFill($referralValues)->save();
                }
            });

            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            Log::error('updateReferral error: ' . $e->getMessage(), [
                'request' => $request->all(),
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan perubahan referral.',
                'stage' => 'update-referral',
                'error_detail' => $e->getMessage(),
                'exception_class' => get_class($e),
            ], 500);
        }
    }

    // Store Screening Batuk
    public function storeScreeningBatuk(Request $request)
    {
        // Debug: Log the request data
        Log::info('Screening Batuk Request Data:', $request->all());
        
        $request->validate([
            'visitation_id' => 'required|string',
            // Sesi Gejala
            'demam_badan_panas' => 'required|in:ya,tidak',
            'batuk_pilek' => 'required|in:ya,tidak',
            'sesak_nafas' => 'required|in:ya,tidak',
            'kontak_covid' => 'required|in:ya,tidak',
            'perjalanan_luar_negeri' => 'required|in:ya,tidak',
            // Sesi Faktor Resiko
            'riwayat_perjalanan' => 'required|in:ya,tidak',
            'kontak_erat_covid' => 'required|in:ya,tidak',
            'faskes_covid' => 'required|in:ya,tidak',
            'kontak_hewan' => 'required|in:ya,tidak',
            'riwayat_demam' => 'required|in:ya,tidak',
            'riwayat_kontak_luar_negeri' => 'required|in:ya,tidak',
            // Sesi Tools Screening Batuk
            'riwayat_pengobatan_tb' => 'required|in:ya,tidak',
            'sedang_pengobatan_tb' => 'required|in:ya,tidak',
            'batuk_demam' => 'required|in:ya,tidak',
            'nafsu_makan_menurun' => 'required|in:ya,tidak',
            'bb_turun' => 'required|in:ya,tidak',
            'keringat_malam' => 'required|in:ya,tidak',
            'sesak_nafas_tb' => 'required|in:ya,tidak',
            'kontak_erat_tb' => 'required|in:ya,tidak',
            'hasil_rontgen' => 'required|in:ya,tidak',
            // Others
            'catatan' => 'nullable|string|max:1000'
        ]);

        try {
            // Check if visitation exists
            $visitation = Visitation::find($request->visitation_id);
            Log::info('Looking for visitation with ID: ' . $request->visitation_id);
            Log::info('Visitation found: ' . ($visitation ? 'Yes' : 'No'));
            
            if (!$visitation) {
                // Let's also try to see if there are any similar IDs in the database
                $similarVisitations = Visitation::where('id', 'LIKE', '%' . substr($request->visitation_id, -10) . '%')->limit(5)->get(['id']);
                Log::info('Similar visitations found: ', $similarVisitations->toArray());
                
                return response()->json([
                    'success' => false,
                    'message' => 'Kunjungan tidak ditemukan dengan ID: ' . $request->visitation_id
                ], 404);
            }

            // Check if screening already exists for this visitation
            $existingScreening = ScreeningBatuk::where('visitation_id', $request->visitation_id)->first();
            
            if ($existingScreening) {
                // Update existing screening
                $existingScreening->update([
                    // Sesi Gejala
                    'demam_badan_panas' => $request->demam_badan_panas,
                    'batuk_pilek' => $request->batuk_pilek,
                    'sesak_nafas' => $request->sesak_nafas,
                    'kontak_covid' => $request->kontak_covid,
                    'perjalanan_luar_negeri' => $request->perjalanan_luar_negeri,
                    // Sesi Faktor Resiko
                    'riwayat_perjalanan' => $request->riwayat_perjalanan,
                    'kontak_erat_covid' => $request->kontak_erat_covid,
                    'faskes_covid' => $request->faskes_covid,
                    'kontak_hewan' => $request->kontak_hewan,
                    'riwayat_demam' => $request->riwayat_demam,
                    'riwayat_kontak_luar_negeri' => $request->riwayat_kontak_luar_negeri,
                    // Sesi Tools Screening Batuk
                    'riwayat_pengobatan_tb' => $request->riwayat_pengobatan_tb,
                    'sedang_pengobatan_tb' => $request->sedang_pengobatan_tb,
                    'batuk_demam' => $request->batuk_demam,
                    'nafsu_makan_menurun' => $request->nafsu_makan_menurun,
                    'bb_turun' => $request->bb_turun,
                    'keringat_malam' => $request->keringat_malam,
                    'sesak_nafas_tb' => $request->sesak_nafas_tb,
                    'kontak_erat_tb' => $request->kontak_erat_tb,
                    'hasil_rontgen' => $request->hasil_rontgen,
                    // Others
                    'catatan' => $request->catatan,
                    'created_by' => Auth::id()
                ]);
            } else {
                // Create new screening record
                ScreeningBatuk::create([
                    'visitation_id' => $request->visitation_id,
                    // Sesi Gejala
                    'demam_badan_panas' => $request->demam_badan_panas,
                    'batuk_pilek' => $request->batuk_pilek,
                    'sesak_nafas' => $request->sesak_nafas,
                    'kontak_covid' => $request->kontak_covid,
                    'perjalanan_luar_negeri' => $request->perjalanan_luar_negeri,
                    // Sesi Faktor Resiko
                    'riwayat_perjalanan' => $request->riwayat_perjalanan,
                    'kontak_erat_covid' => $request->kontak_erat_covid,
                    'faskes_covid' => $request->faskes_covid,
                    'kontak_hewan' => $request->kontak_hewan,
                    'riwayat_demam' => $request->riwayat_demam,
                    'riwayat_kontak_luar_negeri' => $request->riwayat_kontak_luar_negeri,
                    // Sesi Tools Screening Batuk
                    'riwayat_pengobatan_tb' => $request->riwayat_pengobatan_tb,
                    'sedang_pengobatan_tb' => $request->sedang_pengobatan_tb,
                    'batuk_demam' => $request->batuk_demam,
                    'nafsu_makan_menurun' => $request->nafsu_makan_menurun,
                    'bb_turun' => $request->bb_turun,
                    'keringat_malam' => $request->keringat_malam,
                    'sesak_nafas_tb' => $request->sesak_nafas_tb,
                    'kontak_erat_tb' => $request->kontak_erat_tb,
                    'hasil_rontgen' => $request->hasil_rontgen,
                    // Others
                    'catatan' => $request->catatan,
                    'created_by' => Auth::id()
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data screening batuk berhasil disimpan.'
            ]);

        } catch (\Exception $e) {
            Log::error('Screening Batuk Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getScreeningBatuk($visitationId)
    {
        try {
            $screening = ScreeningBatuk::where('visitation_id', $visitationId)->first();
            
            if (!$screening) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data screening batuk tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $screening
            ]);

        } catch (\Exception $e) {
            Log::error('Get Screening Batuk Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Return list of merchandises received by a patient (AJAX)
     */
    public function getPasienMerchandises($pasienId)
    {
        try {
            $items = PasienMerchandise::with(['merchandise', 'pasien:id,nama', 'givenBy:id,name', 'cancelledBy:id,name'])
                ->where('pasien_id', $pasienId)
                ->orderBy('given_at', 'desc')
                ->get()
                ->map(function($m) {
                    return [
                        'id' => $m->id,
                        'nama' => $m->merchandise->name ?? '-',
                        'description' => $m->merchandise->description ?? null,
                        'kode' => $m->merchandise->kode ?? null,
                        'image_url' => $m->merchandise->image_url ?? null,
                        'quantity' => $m->quantity,
                        'notes' => $m->notes,
                        'given_by' => $m->givenBy->name ?? null,
                        'given_at' => $m->given_at ? (is_string($m->given_at) ? $m->given_at : $m->given_at->format('Y-m-d H:i')) : null,
                        'cancelled_at' => optional($m->cancelled_at)->format('Y-m-d H:i'),
                        'cancelled_by' => $m->cancelledBy->name ?? null,
                        'cancel_reason' => $m->cancel_reason,
                    ];
                });

            return response()->json(['data' => $items]);
        } catch (\Exception $e) {
            Log::error('getPasienMerchandises error: ' . $e->getMessage());
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    public function updateScreeningBatuk(Request $request, $id)
    {
        // Debug: Log the request data
        Log::info('Update Screening Batuk Request Data:', $request->all());
        Log::info('Screening ID:', [$id]);
        
        $request->validate([
            'visitation_id' => 'required|string',
            // Sesi Gejala
            'demam_badan_panas' => 'required|in:ya,tidak',
            'batuk_pilek' => 'required|in:ya,tidak',
            'sesak_nafas' => 'required|in:ya,tidak',
            'kontak_covid' => 'required|in:ya,tidak',
            'perjalanan_luar_negeri' => 'required|in:ya,tidak',
            // Sesi Faktor Resiko
            'riwayat_perjalanan' => 'required|in:ya,tidak',
            'kontak_erat_covid' => 'required|in:ya,tidak',
            'faskes_covid' => 'required|in:ya,tidak',
            'kontak_hewan' => 'required|in:ya,tidak',
            'riwayat_demam' => 'required|in:ya,tidak',
            'riwayat_kontak_luar_negeri' => 'required|in:ya,tidak',
            // Sesi Tools Screening Batuk
            'riwayat_pengobatan_tb' => 'required|in:ya,tidak',
            'sedang_pengobatan_tb' => 'required|in:ya,tidak',
            'batuk_demam' => 'required|in:ya,tidak',
            'nafsu_makan_menurun' => 'required|in:ya,tidak',
            'bb_turun' => 'required|in:ya,tidak',
            'keringat_malam' => 'required|in:ya,tidak',
            'sesak_nafas_tb' => 'required|in:ya,tidak',
            'kontak_erat_tb' => 'required|in:ya,tidak',
            'hasil_rontgen' => 'required|in:ya,tidak',
            // Others
            'catatan' => 'nullable|string|max:1000'
        ]);

        try {
            // Find the screening record
            $screening = ScreeningBatuk::find($id);
            
            if (!$screening) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data screening batuk tidak ditemukan'
                ], 404);
            }

            // Update the screening data
            $screening->update([
                'visitation_id' => $request->visitation_id,
                // Sesi Gejala
                'demam_badan_panas' => $request->demam_badan_panas,
                'batuk_pilek' => $request->batuk_pilek,
                'sesak_nafas' => $request->sesak_nafas,
                'kontak_covid' => $request->kontak_covid,
                'perjalanan_luar_negeri' => $request->perjalanan_luar_negeri,
                // Sesi Faktor Resiko
                'riwayat_perjalanan' => $request->riwayat_perjalanan,
                'kontak_erat_covid' => $request->kontak_erat_covid,
                'faskes_covid' => $request->faskes_covid,
                'kontak_hewan' => $request->kontak_hewan,
                'riwayat_demam' => $request->riwayat_demam,
                'riwayat_kontak_luar_negeri' => $request->riwayat_kontak_luar_negeri,
                // Sesi Tools Screening Batuk
                'riwayat_pengobatan_tb' => $request->riwayat_pengobatan_tb,
                'sedang_pengobatan_tb' => $request->sedang_pengobatan_tb,
                'batuk_demam' => $request->batuk_demam,
                'nafsu_makan_menurun' => $request->nafsu_makan_menurun,
                'bb_turun' => $request->bb_turun,
                'keringat_malam' => $request->keringat_malam,
                'sesak_nafas_tb' => $request->sesak_nafas_tb,
                'kontak_erat_tb' => $request->kontak_erat_tb,
                'hasil_rontgen' => $request->hasil_rontgen,
                // Others
                'catatan' => $request->catatan,
                'created_by' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data screening batuk berhasil diperbarui.',
                'data' => $screening
            ]);

        } catch (\Exception $e) {
            Log::error('Update Screening Batuk Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function storeScreeningVaksin(Request $request)
    {
        Log::info('Screening Vaksin Request Data:', $request->all());

        $request->validate([
            'visitation_id' => 'required|string',
            'sakit_hari_ini' => 'required|in:ya,tidak',
            'alergi_obat_makanan_vaksin' => 'required|in:ya,tidak',
            'efek_samping_vaksin_berat' => 'required|in:ya,tidak',
            'gangguan_kekebalan_tubuh' => 'required|in:ya,tidak',
            'obat_steroid_atau_terapi' => 'required|in:ya,tidak',
            'transfusi_darah_atau_imunoglobulin' => 'required|in:ya,tidak',
            'hamil_atau_rencana_hamil' => 'required|in:ya,tidak',
            'vaksinasi_4_minggu_terakhir' => 'required|in:ya,tidak',
            'rencana_vaksin' => 'required|string|max:255',
            'catatan' => 'nullable|string|max:1000',
        ]);

        try {
            $visitation = Visitation::find($request->visitation_id);

            if (!$visitation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kunjungan tidak ditemukan dengan ID: ' . $request->visitation_id,
                ], 404);
            }

            $payload = [
                'visitation_id' => $request->visitation_id,
                'sakit_hari_ini' => $request->sakit_hari_ini,
                'alergi_obat_makanan_vaksin' => $request->alergi_obat_makanan_vaksin,
                'efek_samping_vaksin_berat' => $request->efek_samping_vaksin_berat,
                'gangguan_kekebalan_tubuh' => $request->gangguan_kekebalan_tubuh,
                'obat_steroid_atau_terapi' => $request->obat_steroid_atau_terapi,
                'transfusi_darah_atau_imunoglobulin' => $request->transfusi_darah_atau_imunoglobulin,
                'hamil_atau_rencana_hamil' => $request->hamil_atau_rencana_hamil,
                'vaksinasi_4_minggu_terakhir' => $request->vaksinasi_4_minggu_terakhir,
                'rencana_vaksin' => $request->rencana_vaksin,
                'catatan' => $request->catatan,
                'created_by' => Auth::id(),
            ];

            $existingScreening = ScreeningVaksin::where('visitation_id', $request->visitation_id)->first();

            if ($existingScreening) {
                $existingScreening->update($payload);
            } else {
                ScreeningVaksin::create($payload);
            }

            // Vaksin visit: continue to the next step (asesmen perawat if still missing, else the Vaksin page)
            $nextUrl = null;
            $nextLabel = null;
            $visitation = Visitation::find($request->visitation_id);
            if ($visitation && (int) $visitation->jenis_kunjungan === Visitation::TYPE_VAKSIN) {
                if (empty($visitation->status_dokumen)) {
                    $nextUrl = route('erm.asesmenperawat.create', $visitation->id);
                    $nextLabel = 'asesmen perawat';
                } else {
                    $nextUrl = route('erm.vaksin.create', $visitation->id);
                    $nextLabel = 'halaman vaksin';
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Data screening vaksin berhasil disimpan.',
                'next_url' => $nextUrl,
                'next_label' => $nextLabel,
            ]);
        } catch (\Exception $e) {
            Log::error('Screening Vaksin Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getScreeningVaksin($visitationId)
    {
        try {
            $screening = ScreeningVaksin::where('visitation_id', $visitationId)->first();

            if (!$screening) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data screening vaksin tidak ditemukan',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $screening,
            ]);
        } catch (\Exception $e) {
            Log::error('Get Screening Vaksin Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function updateScreeningVaksin(Request $request, $id)
    {
        Log::info('Update Screening Vaksin Request Data:', $request->all());
        Log::info('Screening Vaksin ID:', [$id]);

        $request->validate([
            'visitation_id' => 'required|string',
            'sakit_hari_ini' => 'required|in:ya,tidak',
            'alergi_obat_makanan_vaksin' => 'required|in:ya,tidak',
            'efek_samping_vaksin_berat' => 'required|in:ya,tidak',
            'gangguan_kekebalan_tubuh' => 'required|in:ya,tidak',
            'obat_steroid_atau_terapi' => 'required|in:ya,tidak',
            'transfusi_darah_atau_imunoglobulin' => 'required|in:ya,tidak',
            'hamil_atau_rencana_hamil' => 'required|in:ya,tidak',
            'vaksinasi_4_minggu_terakhir' => 'required|in:ya,tidak',
            'rencana_vaksin' => 'required|string|max:255',
            'catatan' => 'nullable|string|max:1000',
        ]);

        try {
            $screening = ScreeningVaksin::find($id);

            if (!$screening) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data screening vaksin tidak ditemukan',
                ], 404);
            }

            $screening->update([
                'visitation_id' => $request->visitation_id,
                'sakit_hari_ini' => $request->sakit_hari_ini,
                'alergi_obat_makanan_vaksin' => $request->alergi_obat_makanan_vaksin,
                'efek_samping_vaksin_berat' => $request->efek_samping_vaksin_berat,
                'gangguan_kekebalan_tubuh' => $request->gangguan_kekebalan_tubuh,
                'obat_steroid_atau_terapi' => $request->obat_steroid_atau_terapi,
                'transfusi_darah_atau_imunoglobulin' => $request->transfusi_darah_atau_imunoglobulin,
                'hamil_atau_rencana_hamil' => $request->hamil_atau_rencana_hamil,
                'vaksinasi_4_minggu_terakhir' => $request->vaksinasi_4_minggu_terakhir,
                'rencana_vaksin' => $request->rencana_vaksin,
                'catatan' => $request->catatan,
                'created_by' => Auth::id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data screening vaksin berhasil diperbarui.',
                'data' => $screening,
            ]);
        } catch (\Exception $e) {
            Log::error('Update Screening Vaksin Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage(),
            ], 500);
        }
    }
        /**
     * AJAX: Get list of visitations by status for stats modal
     */
    public function listByStatus(Request $request)
    {
        $status = $request->input('status');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        // Same dokter / visit-type rules as the table and the stats cards
        $dokterId = $this->rawatJalanDokterFilter($request);
        $klinikId = $this->normalizeOptionalFilterValue($request->input('klinik_id'));

        $query = Visitation::query()->with(['pasien', 'dokter']);
        $this->scopeRawatJalanVisits($query, Auth::user());

        // Status filter
        if ($status && $status !== 'total') {
            $map = [
                'tidak_datang' => 0,
                'belum_diperiksa' => 1,
                'sudah_diperiksa' => 2,
                'dibatalkan' => 7
            ];
            if (isset($map[$status])) {
                $query->where('status_kunjungan', $map[$status]);
            }
        }


        // Date range filter
        if ($startDate && $endDate) {
            $query->whereBetween('tanggal_visitation', self::dateRange($startDate, $endDate));
        }

        if ($dokterId) {
            $query->where('dokter_id', $dokterId);
        }

        // Klinik filter
        if ($klinikId) {
            $query->where('klinik_id', $klinikId);
        }

        $visitations = $query->orderBy('tanggal_visitation', 'desc')->limit(100)->get();

        $data = $visitations->map(function($v) {
            return [
                'id' => $v->id,
                'pasien_nama' => $v->pasien ? $v->pasien->nama : '-',
                'dokter_nama' => $v->dokter ? ($v->dokter->user->name ?? '-') : '-',
                'tanggal_visitation' => $v->tanggal_visitation,
                'no_antrian' => $v->no_antrian,
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * Return lab permintaan (tests) for a single visitation id, flattened per test with durations.
     */
    public function labPermintaanByVisitation($visitationId)
    {
        try {
            $vid = (string) $visitationId; // visitation_id stored as string in migration
            $labs = LabPermintaan::with(['labTest:id,nama','visitation:id,pasien_id,no_antrian','visitation.pasien:id,nama'])
                ->where('visitation_id', $vid)
                ->orderBy('created_at','asc')
                ->get();
            Log::info('labPermintaanByVisitation fetch', ['visitation_id'=>$vid, 'count'=>$labs->count()]);
            $data = $labs->map(function($l){
                $processSeconds = null; $processMinutes = null; $processHuman = null;
                if ($l->processed_at && $l->completed_at) {
                    $processSeconds = $l->completed_at->diffInSeconds($l->processed_at);
                    $processMinutes = (int) floor($processSeconds / 60);
                    $remaining = $processSeconds % 60;
                    $processHuman = $processMinutes > 0 ? ($processMinutes.'m'.($remaining? ' '.$remaining.'s':'')) : ($remaining.'s');
                }
                return [
                    'id' => $l->id,
                    'lab_test' => $l->labTest?->nama ?? '-',
                    'status' => $l->status,
                    'requested_at' => optional($l->requested_at)->format('Y-m-d H:i:s'),
                    'processed_at' => optional($l->processed_at)->format('Y-m-d H:i:s'),
                    'completed_at' => optional($l->completed_at)->format('Y-m-d H:i:s'),
                    'process_time_seconds' => $processSeconds,
                    'process_time_human' => $processHuman,
                ];
            })->values();
            return response()->json([
                'data' => $data,
                'meta' => [
                    'visitation_id' => $vid,
                    'count' => $data->count(),
                    'ditunggu' => Visitation::tracksHasilLabDitunggu() ? Visitation::find($vid)?->hasil_lab_ditunggu : null,
                ]
            ]);
        } catch(\Exception $e) {
            Log::error('labPermintaanByVisitation error', ['msg'=>$e->getMessage(),'visitation_id'=>$visitationId]);
            return response()->json(['data'=>[],'error'=>'Internal Server Error','meta'=>['visitation_id'=>(string)$visitationId]],500);
        }
    }

}
