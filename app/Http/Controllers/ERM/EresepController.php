<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ERM\Helper\PasienHelperController;
use App\Http\Controllers\ERM\Helper\KunjunganHelperController;
use App\Models\Finance\Billing;
use Illuminate\Http\Request;
use App\Models\ERM\Visitation;
use App\Models\ERM\Obat;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\ERM\ResepDokter;
use Illuminate\Support\Facades\Auth;
use App\Models\ERM\MetodeBayar;
use App\Models\ERM\Dokter;
use App\Models\ERM\EdukasiObat;
use App\Models\ERM\JasaFarmasi;
use App\Models\ERM\ResepFarmasi;
use App\Models\ERM\WadahObat;
use App\Models\User;
use Illuminate\Support\Str;
// use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use App\Models\ERM\ResepDetail;
use App\Models\ERM\PaketRacikan;
use App\Models\ERM\PaketRacikanDetail;
use App\Exceptions\InvoiceLockedException;
use Illuminate\Validation\ValidationException;



class EresepController extends Controller
{
    /** Relations for showing / printing a resep: the obat also when it was made nonaktif after the resep was written. */
    private function denganObat(): array
    {
        return ['obat' => fn ($q) => $q->withInactive(), 'wadah'];
    }

    /** 422 when one of these obat is nonaktif or gone: it has no selling price and cannot be prescribed anymore. */
    private function pastikanObatAktif(array $obatIds): void
    {
        $obatIds = array_values(array_unique(array_filter($obatIds)));
        $aktif = Obat::whereIn('id', $obatIds)->pluck('id')->map(fn ($id) => (string) $id)->all();
        $tidak = array_values(array_filter($obatIds, fn ($id) => !in_array((string) $id, $aktif, true)));
        if ($tidak) {
            $nama = Obat::withInactive()->whereIn('id', $tidak)->pluck('nama')->implode(', ');
            throw ValidationException::withMessages([
                'obat_id' => $nama !== '' ? "Obat sudah nonaktif: {$nama}. Pilih obat lain." : 'Obat tidak ditemukan. Pilih ulang dari daftar.',
            ]);
        }
    }

    /**
     * The patient is allergic to one of these obat: 409 with their names, so the page asks to confirm and sends the
     * request again with abaikan_alergi=1. Null when there is nothing to confirm.
     */
    private function konfirmasiAlergi(Request $request, $visitationId, array $obatIds)
    {
        if ($request->boolean('abaikan_alergi')) {
            return null;
        }
        $alergi = $this->allergicObats($visitationId, $obatIds);

        return !$alergi ? null : response()->json([
            'success' => false,
            'alergi_confirm' => true,
            'obat' => array_values($alergi),
            'message' => 'Pasien alergi terhadap kandungan ' . implode(', ', $alergi) . '.',
        ], 409);
    }

    /**
     * Obat added after the submit are not on the bill yet: the resep goes back to "belum disubmit" so farmasi
     * submits it again. True when it was submitted before.
     */
    private function perluSubmitUlang($visitationId): bool
    {
        return ResepDetail::where('visitation_id', $visitationId)->where('status', 1)->update(['status' => 0]) > 0;
    }

    /**
     * Resep dokter written after farmasi already worked on this visit's resep and that farmasi does not have yet
     * ("obat tambahan"): non racikan by obat, racikan by isi. A row farmasi took over and then deleted does not come
     * back, but the same obat written again by the dokter does.
     */
    private function resepDokterTambahan($visitationId): \Illuminate\Support\Collection
    {
        $farmasi = ResepFarmasi::withTrashed()->where('visitation_id', $visitationId)
            ->get(['id', 'obat_id', 'dosis', 'racikan_ke', 'created_at', 'deleted_at']);
        if ($farmasi->whereNull('deleted_at')->isEmpty()) {
            return collect(); // not copied yet: farmasi copies the whole resep
        }
        $mulai = $farmasi->min('created_at');
        $dokter = ResepDokter::where('visitation_id', $visitationId)->with($this->denganObat())->orderBy('created_at')->get();

        // Farmasi has it: a row that is still there, or one deleted after the dokter wrote this
        $punya = fn ($baris, $dibuat) => $baris->contains(fn ($r) => !$r->deleted_at || $r->created_at >= $dibuat);

        $nonRacikan = $dokter->whereNull('racikan_ke')->filter(fn ($r) => $r->created_at > $mulai
            && !$punya($farmasi->whereNull('racikan_ke')->where('obat_id', $r->obat_id), $r->created_at));

        $isiFarmasi = $farmasi->whereNotNull('racikan_ke')->groupBy('racikan_ke')
            ->flatMap(fn ($rows) => array_filter([
                ['isi' => PaketRacikan::compositionKey($rows), 'baris' => $rows],
                $rows->whereNull('deleted_at')->isNotEmpty() ? ['isi' => PaketRacikan::compositionKey($rows->whereNull('deleted_at')), 'baris' => $rows] : null,
            ]));
        $racikan = $dokter->whereNotNull('racikan_ke')->groupBy('racikan_ke')
            ->filter(fn ($rows) => $rows->max('created_at') > $mulai
                && !$isiFarmasi->contains(fn ($x) => $x['isi'] === PaketRacikan::compositionKey($rows) && $punya($x['baris'], $rows->max('created_at'))))
            ->flatten(1);

        return $nonRacikan->concat($racikan)->values();
    }

    /**
     * After the dokter's resep changed: the visit reaches farmasi and kasir (selesaiKarenaLayananDokter), and when
     * farmasi already has this resep they are told, as their copy does not follow it. Obat added after the submit also
     * put the resep back to "belum disubmit". One unread notification per visit collects the changes.
     */
    private function setelahResepDokterBerubah($visitationId, string $aksi, array $obatIds, bool $ditambah = false): void
    {
        if ($ditambah) {
            Visitation::selesaiKarenaLayananDokter($visitationId);
        }
        if (!$obatIds || !ResepFarmasi::where('visitation_id', $visitationId)->exists()) {
            return;
        }
        if ($ditambah) {
            $this->perluSubmitUlang($visitationId);
        }

        try {
            $visitation = Visitation::with('pasien:id,nama')->find($visitationId);
            $nama = Obat::withInactive()->whereIn('id', array_unique($obatIds))->pluck('nama')->implode(', ');
            $kepala = 'Pasien: ' . \App\Support\ErmStaffNotifications::pasienLabel(optional($visitation)->pasien);
            $baris = $aksi . ': ' . $nama;
            foreach (User::role('Farmasi')->where('id', '!=', Auth::id())->get() as $farmasi) {
                $lama = $farmasi->unreadNotifications()->where('type', \App\Notifications\ResepDokterBerubahNotification::class)
                    ->where('data', 'like', '%' . $visitationId . '%')->get();
                $isi = $lama->pluck('data.message')->flatMap(fn ($m) => array_slice(explode("\n", (string) $m), 1))
                    ->reject(fn ($b) => str_starts_with($b, 'Dokter: '))
                    ->push($baris)->unique()->values()->all();
                $lama->each->delete();
                $farmasi->notify(new \App\Notifications\ResepDokterBerubahNotification(
                    implode("\n", array_merge([$kepala], $isi)), optional(Auth::user())->name, $visitationId
                ));
            }
        } catch (\Throwable $e) {
            // Never fails the dokter's save
            Log::error('Notifikasi perubahan resep dokter gagal: ' . $e->getMessage(), ['visitation_id' => $visitationId]);
        }
    }

    /** Nama shown for a racikan: its paket (stored on the rows, or the paket with exactly this isi), null for a custom one. */
    private function racikanNama(string $resepModel, $visitationId, $racikanKe): ?string
    {
        $rows = $resepModel::where('visitation_id', $visitationId)->where('racikan_ke', $racikanKe)->get(['obat_id', 'dosis', 'paket_racikan_nama']);

        return $rows->isEmpty() ? null : PaketRacikan::racikanNameResolver()($rows);
    }

    /**
     * Stok check before submit. Need per obat = non racikan jumlah + racikan stock reduction (same numbers payment
     * takes out). Payment takes resep stok from the resep gudang, usable batches first and expired ones last, so:
     *  - 'mutasi': the resep gudang is short but the other gudangs (not the gudang ED) have the rest: transfer it first;
     *  - 'kosong': not enough in all gudangs together;
     *  - 'ed': the resep gudang has enough only by also taking expired batches (warning, the user may go on).
     * Expired batches count everywhere and are named in the lines. All empty when no resep gudang is mapped.
     */
    private function stokKurangUntukResep($visitationId): array
    {
        return $this->stokKurangBatch([$visitationId])[$visitationId];
    }

    /**
     * stokKurangUntukResep() for several visits at once (stok read once), keyed by visitation id. Each visit is judged
     * on its own against the current stok. $termasukDokter: a visit farmasi has not copied yet is judged on the
     * dokter's resep, so farmasi sees what to transfer as soon as the resep comes in ('sumber' = farmasi|dokter|null).
     */
    private function stokKurangBatch(array $visitationIds, bool $termasukDokter = false, bool $hanyaDokter = false): array
    {
        // $hanyaDokter (dokter page): judge the dokter's own resep, even when farmasi already has different rows
        $hasil = [];
        foreach ($visitationIds as $id) {
            $hasil[$id] = ['mutasi' => [], 'kosong' => [], 'ed' => [], 'gudang_resep' => null, 'sumber' => null];
        }
        $gudangId = (int) \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');
        if (!$gudangId || !$visitationIds) {
            return $hasil;
        }

        $with = ['obat' => fn ($q) => $q->withInactive(), 'wadah'];
        $resepPerVisit = [];
        if (!$hanyaDokter) {
            foreach (ResepFarmasi::whereIn('visitation_id', $visitationIds)->with($with)->get()->groupBy('visitation_id') as $id => $rows) {
                $resepPerVisit[$id] = $rows;
                $hasil[$id]['sumber'] = 'farmasi';
            }
        }
        if ($termasukDokter || $hanyaDokter) {
            $belumDisalin = array_values(array_filter($visitationIds, fn ($id) => !isset($resepPerVisit[$id])));
            if ($belumDisalin) {
                foreach (ResepDokter::whereIn('visitation_id', $belumDisalin)->with($with)->get()->groupBy('visitation_id') as $id => $rows) {
                    $resepPerVisit[$id] = $rows;
                    $hasil[$id]['sumber'] = 'dokter';
                }
            }
        }

        $butuhPerVisit = [];
        $nama = [];
        foreach ($resepPerVisit as $id => $reseps) {
            $butuh = [];
            foreach ($reseps as $resep) {
                $jumlah = $resep->racikan_ke ? $this->calculateRacikanStockReduction($resep) : (float) ($resep->jumlah ?? 0);
                $butuh[$resep->obat_id] = ($butuh[$resep->obat_id] ?? 0) + $jumlah;
                $nama[$resep->obat_id] = optional($resep->obat)->nama ?? 'Obat #' . $resep->obat_id;
            }
            $butuh = array_filter($butuh, fn ($jumlah) => $jumlah > 0);
            if ($butuh) {
                $butuhPerVisit[$id] = $butuh;
            }
        }
        if (!$butuhPerVisit) {
            return $hasil;
        }

        // Stok per obat per gudang (all batches, the expired part separately), the gudang ED left out
        $gudangEd = app(\App\Services\ERM\GudangExpiredService::class)->gudangId();
        $stok = \App\Models\ERM\ObatStokGudang::whereIn('obat_id', array_keys($nama))
            ->when($gudangEd, fn ($q) => $q->where('gudang_id', '!=', $gudangEd))
            ->where('stok', '>', 0)
            ->selectRaw('obat_id, gudang_id, SUM(stok) as stok, SUM(stok * ' . \App\Models\ERM\ObatStokGudang::sqlSudahEd() . ') as stok_ed')
            ->groupBy('obat_id', 'gudang_id')
            ->get()
            ->groupBy('obat_id');
        $namaGudang = \App\Models\ERM\Gudang::pluck('nama', 'id');
        $gudangResep = $namaGudang[$gudangId] ?? 'gudang resep';

        $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
        $denganEd = fn ($total, $ed) => $fmt($total) . ($ed > 0 ? ' (' . $fmt($ed) . ' sudah ED)' : '');
        foreach ($butuhPerVisit as $id => $butuh) {
            $hasil[$id]['gudang_resep'] = $gudangResep;
            foreach ($butuh as $obatId => $jumlah) {
                $rows = collect($stok->get($obatId, []))->keyBy(fn ($r) => (int) $r->gudang_id);
                $resepRow = $rows->get($gudangId);
                $total = (float) ($resepRow->stok ?? 0);
                $ed = (float) ($resepRow->stok_ed ?? 0);

                if (round($total, 4) >= round($jumlah, 4)) {
                    $dariEd = $jumlah - ($total - $ed);
                    if ($dariEd > 0.0001) {
                        $hasil[$id]['ed'][] = "{$nama[$obatId]}: butuh {$fmt($jumlah)}, layak pakai {$fmt($total - $ed)}; {$fmt($dariEd)} diambil dari batch yang sudah ED";
                    }
                    continue;
                }

                $kurang = $jumlah - $total;
                $lain = $rows->except($gudangId)->filter(fn ($r) => (float) $r->stok > 0);
                $baris = "{$nama[$obatId]}: butuh {$fmt($jumlah)}, stok {$gudangResep} {$denganEd($total, $ed)}";
                if (round((float) $lain->sum('stok'), 4) >= round($kurang, 4)) {
                    $hasil[$id]['mutasi'][] = $baris . "; mutasikan {$fmt($kurang)} dari "
                        . $lain->map(fn ($r, $gid) => ($namaGudang[$gid] ?? "Gudang #{$gid}") . ' ' . $denganEd((float) $r->stok, (float) $r->stok_ed))->implode(', ');
                } else {
                    $hasil[$id]['kosong'][] = $baris . ($lain->isNotEmpty() ? '; gudang lain total ' . $fmt($lain->sum('stok')) : '; tidak ada di gudang lain');
                }
            }
        }

        return $hasil;
    }

    /**
     * Farmasi page: what this visit's resep still lacks in the resep gudang, known before submit
     * (the dokter's resep when farmasi has not copied it yet). Same lines the submit check shows.
     */
    public function cekStokResep(Request $request, $visitationId)
    {
        // sumber=dokter: the dokter page checks the dokter's own resep
        $hanyaDokter = $request->get('sumber') === 'dokter';
        // Once the invoice is transacted the stok has already been taken out: comparing the resep with what is
        // left would report a shortage that is not there
        $cek = $this->isInvoiceLockedForVisitation((string) $visitationId)
            ? ['mutasi' => [], 'kosong' => [], 'ed' => [], 'gudang_resep' => null, 'sumber' => null]
            : $this->stokKurangBatch([$visitationId], true, $hanyaDokter)[$visitationId];

        return response()->json($cek + ['url_mutasi' => url('/erm/mutasi-gudang')]);
    }

    /**
     * Dokter page: ask farmasi to transfer the obat of this resep that are short in the resep gudang while another
     * gudang still has them. One database notification per Farmasi user (their popup shows it); a user who still
     * has the same request unread is not notified again.
     */
    public function mintaTransferStok($visitationId)
    {
        if ($resp = $this->guardInvoiceNotLocked((string) $visitationId)) return $resp;

        $cek = $this->stokKurangBatch([$visitationId], true, true)[$visitationId];
        if (!$cek['mutasi']) {
            return response()->json(['success' => false, 'message' => 'Tidak ada obat yang perlu ditransfer dari gudang lain.'], 422);
        }

        $visitation = Visitation::with('pasien:id,nama')->find($visitationId);
        $pasien = optional(optional($visitation)->pasien);
        $message = 'Mohon transfer stok ke ' . $cek['gudang_resep'] . ' untuk resep pasien '
            . ($pasien->nama ?: '-') . ($pasien->id ? ' (RM ' . $pasien->id . ')' : '') . ":\n"
            . implode("\n", array_map(fn ($baris) => '- ' . $baris, $cek['mutasi']))
            . "\n\nDari: " . Auth::user()->name;

        $terkirim = 0;
        foreach (User::role('Farmasi')->get() as $farmasi) {
            if ($farmasi->unreadNotifications()->where('type', \App\Notifications\MintaTransferStokNotification::class)->get()
                ->contains(fn ($n) => ($n->data['message'] ?? null) === $message)) {
                continue;
            }
            $farmasi->notify(new \App\Notifications\MintaTransferStokNotification($message, Auth::user()->name, $visitationId));
            $terkirim++;
        }

        return response()->json([
            'success' => true,
            'message' => $terkirim > 0
                ? 'Permintaan transfer ' . count($cek['mutasi']) . ' obat dikirim ke farmasi.'
                : 'Permintaan yang sama sudah dikirim dan belum dibaca farmasi.',
        ]);
    }

    /** ResepFarmasi or ResepDokter row of a racikan: same columns (dosis, bungkus, obat, wadah) */
    private function calculateRacikanStockReduction($resep): float
    {
        // One formula for submit, the stok checks and Saran Isi Ulang
        return \App\Services\ERM\StokResepService::stokDikurangiRacikan($resep);
    }

    private function getInvoicePaymentMethodForVisitation(string $visitationId): ?string
    {
        $visitation = Visitation::with(['invoice:id,visitation_id,payment_method'])
            ->select('id')
            ->find($visitationId);

        $paymentMethod = optional($visitation?->invoice)->payment_method;
        $paymentMethod = is_null($paymentMethod) ? null : trim((string) $paymentMethod);
        if ($paymentMethod === '') $paymentMethod = null;

        return $paymentMethod;
    }

    private function isInvoiceLockedForVisitation(string $visitationId): bool
    {
        $paymentMethod = $this->getInvoicePaymentMethodForVisitation($visitationId);
        return !is_null($paymentMethod);
    }

    private function guardInvoiceNotLocked(?string $visitationId)
    {
        if (!$visitationId) return null;

        Visitation::pastikanTidakDibatalkan($visitationId, 'resep');

        if (!$this->isInvoiceLockedForVisitation($visitationId)) return null;

        $message = 'Resep dikunci karena Invoice sudah ditransaksikan.';

        if (request()->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 423);
        }

        abort(423, $message);
    }

    public function invoiceLockStatus(string $visitationId)
    {
        $isLocked = $this->isInvoiceLockedForVisitation($visitationId);
        $paymentMethod = $this->getInvoicePaymentMethodForVisitation($visitationId);

        return response()->json([
            'success' => true,
            'visitation_id' => $visitationId,
            'is_locked' => $isLocked,
            'payment_method' => $paymentMethod,
        ]);
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            // Lean page query: only filters, joins and sorting, so MySQL can cut to the current page fast.
            // Heavier per-row data (resep, alergi, invoice, asesmen, first visit) is loaded afterwards
            // for the page's rows only, see enrichFarmasiRows().
            $visitations = Visitation::query()
                ->select([
                    'erm_visitations.id',
                    'erm_visitations.pasien_id',
                    'erm_visitations.klinik_id',
                    'erm_visitations.status_kunjungan',
                    'erm_visitations.jenis_kunjungan',
                    'erm_visitations.tanggal_visitation',
                    'erm_visitations.waktu_kunjungan',

                    'erm_pasiens.nama as nama_pasien',
                    'erm_pasiens.id as no_rm',
                    'erm_pasiens.identity_number',
                    'erm_pasiens.no_hp as telepon_pasien',
                    'erm_pasiens.gender',
                    'erm_pasiens.tanggal_lahir',
                    'erm_pasiens.alamat',
                    'erm_pasiens.notes as catatan_pasien',
                    'erm_pasiens.status_pasien',
                    'erm_pasiens.status_akses',
                    'erm_pasiens.status_review',
                    'erm_pasiens.employee_id',

                    'mb.nama as metode_bayar',
                    'u.name as dokter_nama',
                    's.nama as spesialisasi',
                    'k.nama as nama_klinik',
                    'k.logo as klinik_logo',

                    'av.name as village_name',
                    'ad.name as district_name',
                    'ar.name as regency_name',
                    'ap2.name as province_name',
                ])
                ->leftJoin('erm_pasiens', 'erm_visitations.pasien_id', '=', 'erm_pasiens.id')
                ->leftJoin('erm_metode_bayar as mb', 'erm_visitations.metode_bayar_id', '=', 'mb.id')
                ->leftJoin('erm_dokters as d', 'erm_visitations.dokter_id', '=', 'd.id')
                ->leftJoin('users as u', 'd.user_id', '=', 'u.id')
                ->leftJoin('erm_spesialisasis as s', 's.id', '=', \App\Models\ERM\Visitation::spesialisasiIdSql('d'))
                ->leftJoin('erm_klinik as k', 'erm_visitations.klinik_id', '=', 'k.id')
                ->leftJoin('area_villages as av', 'erm_pasiens.village_id', '=', 'av.id')
                ->leftJoin('area_districts as ad', 'av.district_id', '=', 'ad.id')
                ->leftJoin('area_regencies as ar', 'ad.regency_id', '=', 'ar.id')
                ->leftJoin('area_provinces as ap2', 'ar.province_id', '=', 'ap2.id')
                ->whereIn('erm_visitations.jenis_kunjungan', [1, 2, 5, 6, 7, 8, 9])
                ->where('erm_visitations.status_kunjungan', '!=', 7);

            if ($request->tanggal_mulai && $request->tanggal_selesai) {
                // tanggal_visitation is a DATE column: compare directly so the (status, tanggal) index is used
                $visitations->whereBetween('erm_visitations.tanggal_visitation', [$request->tanggal_mulai, $request->tanggal_selesai]);
            }
            if ($request->dokter_id) {
                $visitations->where('erm_visitations.dokter_id', $request->dokter_id);
            }
            if ($request->klinik_id) {
                $visitations->where('erm_visitations.klinik_id', $request->klinik_id);
            }

            $user = Auth::user();
            if ($user->hasRole('Farmasi')) {
                $visitations->where('erm_visitations.status_kunjungan', 2);
            }

            if ($request->status_resep !== null && $request->status_resep !== '') {
                // Filter visitations that have a resepdetail with the selected status
                $visitations->whereExists(function($query) use ($request) {
                    $query->select(DB::raw(1))
                        ->from('erm_resepdetail')
                        ->whereColumn('erm_resepdetail.visitation_id', 'erm_visitations.id')
                        ->where('erm_resepdetail.status', $request->status_resep);
                });
            }

            $payload = datatables()->of($visitations)
                ->filterColumn('nama_pasien', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('erm_pasiens.nama', 'like', "%{$keyword}%")
                          ->orWhere('erm_pasiens.id', 'like', "%{$keyword}%")
                          ->orWhere('erm_pasiens.notes', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('no_resep', function($query, $keyword) {
                    $query->whereExists(function($q) use ($keyword) {
                        $q->select(DB::raw(1))
                          ->from('erm_resepdetail')
                          ->whereColumn('erm_resepdetail.visitation_id', 'erm_visitations.id')
                          ->where('erm_resepdetail.no_resep', 'like', "%$keyword%");
                    });
                })
                ->make(true)
                ->getData(true);

            $payload['data'] = $this->enrichFarmasiRows($payload['data'] ?? []);

            return response()->json($payload);
        }

        $kliniks = \App\Models\ERM\Klinik::all();
        $dokters = Dokter::with('user', 'spesialisasi')->get();
        $metodeBayar = MetodeBayar::all();
        return view('erm.eresep.index', compact('dokters', 'metodeBayar', 'kliniks'));
    }

    /**
     * Add the per-row data of the E-Resep Farmasi table for the current page only
     * (a handful of WHERE IN queries instead of correlated subqueries over every matching visit).
     */
    private function enrichFarmasiRows(array $rows): array
    {
        if (empty($rows)) {
            return $rows;
        }

        $visitationIds = array_values(array_unique(array_column($rows, 'id')));
        $pasienIds = array_values(array_unique(array_filter(array_column($rows, 'pasien_id'))));

        $resepDetails = DB::table('erm_resepdetail')
            ->whereIn('visitation_id', $visitationIds)
            ->orderBy('id')
            ->get(['visitation_id', 'no_resep', 'status'])
            ->unique('visitation_id')
            ->keyBy('visitation_id');

        $alergiByPasien = DB::table('erm_alergi')
            ->join('erm_zataktif', 'erm_alergi.zataktif_id', '=', 'erm_zataktif.id')
            ->whereIn('erm_alergi.pasien_id', $pasienIds)
            ->orderBy('erm_zataktif.nama')
            ->get(['erm_alergi.pasien_id', 'erm_zataktif.nama'])
            ->groupBy('pasien_id')
            ->map(fn ($items) => $items->pluck('nama')->unique()->values()->all());

        // Latest invoice per visit (a visit can have more than one) + its first piutang
        $invoices = DB::table('finance_invoices')
            ->whereIn('visitation_id', $visitationIds)
            ->orderByDesc('id')
            ->get(['id', 'visitation_id', 'status', 'payment_method', 'amount_paid', 'total_amount'])
            ->unique('visitation_id')
            ->keyBy('visitation_id');
        $piutangStatusByInvoice = DB::table('finance_piutangs')
            ->whereIn('invoice_id', $invoices->pluck('id')->all())
            ->orderBy('id')
            ->get(['invoice_id', 'payment_status'])
            ->unique('invoice_id')
            ->pluck('payment_status', 'invoice_id');

        $billingCounts = DB::table('finance_billing')
            ->whereIn('visitation_id', $visitationIds)
            ->groupBy('visitation_id')
            ->selectRaw('visitation_id, COUNT(*) as total, SUM(deleted_at IS NOT NULL) as trashed')
            ->get()
            ->keyBy('visitation_id');

        $asesmenPenunjangAt = DB::table('erm_asesmen_penunjang')
            ->whereIn('visitation_id', $visitationIds)
            ->groupBy('visitation_id')
            ->selectRaw('visitation_id, MIN(created_at) as at')
            ->pluck('at', 'visitation_id');
        $cpptAt = DB::table('erm_cppt')
            ->whereIn('visitation_id', $visitationIds)
            ->groupBy('visitation_id')
            ->selectRaw('visitation_id, MIN(created_at) as at')
            ->pluck('at', 'visitation_id');

        // First visit of the patient at that klinik (same rule as the Rawat Jalan "NEW" badge)
        $firstVisitByPasienKlinik = DB::table('erm_visitations')
            ->whereIn('pasien_id', $pasienIds)
            ->where('status_kunjungan', '!=', 7)
            ->orderBy('tanggal_visitation')
            ->orderByRaw("COALESCE(waktu_kunjungan, '23:59:59')")
            ->orderBy('id')
            ->get(['id', 'pasien_id', 'klinik_id'])
            ->unique(fn ($v) => $v->pasien_id . '|' . $v->klinik_id)
            ->mapWithKeys(fn ($v) => [$v->pasien_id . '|' . $v->klinik_id => $v->id]);

        // Stok still to transfer into the resep gudang, for visits whose invoice is not transacted yet
        // (payment is what takes the stok out); judged on the dokter's resep until farmasi copies it
        $belumBayar = array_values(array_filter($visitationIds, fn ($id) => trim((string) (optional($invoices->get($id))->payment_method ?? '')) === ''));
        $stokKurang = $this->stokKurangBatch($belumBayar, true);
        $kurangDokter = Visitation::kurangDariDokter($visitationIds);

        foreach ($rows as &$row) {
            $id = $row['id'];
            $resep = $resepDetails->get($id);
            $invoice = $invoices->get($id);
            $billing = $billingCounts->get($id);

            $row['stok_perlu_mutasi'] = count($stokKurang[$id]['mutasi'] ?? []);
            $row['stok_kosong'] = count($stokKurang[$id]['kosong'] ?? []);
            $row['stok_kurang_detail'] = array_merge($stokKurang[$id]['mutasi'] ?? [], $stokKurang[$id]['kosong'] ?? []);

            $row['kurang_dokter'] = $kurangDokter[$id] ?? '';
            $row['no_resep'] = $resep->no_resep ?? null;
            $row['alergi'] = $alergiByPasien->get($row['pasien_id'], []);
            $row['is_first_visit'] = (string) ($firstVisitByPasienKlinik->get($row['pasien_id'] . '|' . $row['klinik_id']) ?? '') === (string) $id ? 1 : 0;
            $row['klinik_logo_url'] = !empty($row['klinik_logo']) ? asset('storage/' . $row['klinik_logo']) : null;
            unset($row['klinik_logo']);

            $asesmenAt = $asesmenPenunjangAt->get($id) ?? $cpptAt->get($id);
            $row['asesmen_selesai'] = $asesmenAt ? Carbon::parse($asesmenAt)->format('H:i') : '-';
            $row['waktu_kunjungan'] = $row['waktu_kunjungan'] ? substr($row['waktu_kunjungan'], 0, 5) : '-';

            // Invoice status: same labels/rules as the Billing page
            $invoiceModel = null;
            if ($invoice) {
                $invoiceModel = (new \App\Models\Finance\Invoice())->forceFill((array) $invoice);
                $piutangStatus = $piutangStatusByInvoice->get($invoice->id);
                $invoiceModel->setRelation('piutangs', collect($piutangStatus ? [(object) ['payment_status' => $piutangStatus]] : []));
            }
            $row['invoice_status'] = \App\Services\Finance\BillingRowFormatter::statusLabel(
                $invoiceModel,
                (int) ($billing->total ?? 0),
                (int) ($billing->trashed ?? 0)
            );

            // Action buttons: Selesai only when the invoice was transacted but the resep is not yet served
            $buttons = '<a href="' . route('erm.eresepfarmasi.create', $id) . '" class="btn btn-sm btn-primary" style="font-weight:bold;" target="_blank" title="Buka resep">'
                . '<i class="fas fa-pills mr-1"></i>Resep</a>';
            if (trim((string) ($invoice->payment_method ?? '')) !== '' && (int) ($resep->status ?? 0) === 0) {
                $buttons .= '<button type="button" class="btn btn-sm btn-success btn-selesai-resep" style="font-weight:bold;" data-url="' . route('erm.eresepfarmasi.selesai', ['visitation_id' => $id]) . '" title="Tandai resep selesai">'
                    . '<i class="fas fa-check mr-1"></i>Selesai</button>';
            }
            $row['dokumen'] = '<div class="btn-group btn-group-sm" role="group">' . $buttons . '</div>';
        }
        unset($row);

        return $rows;
    }

    public function markResepFarmasiSelesai(Request $request, string $visitationId)
    {
        $visitation = Visitation::with(['invoice:id,visitation_id,payment_method'])->findOrFail($visitationId);

        $paymentMethod = optional($visitation->invoice)->payment_method;
        $paymentMethod = is_null($paymentMethod) ? null : trim((string) $paymentMethod);
        if ($paymentMethod === '') $paymentMethod = null;

        if (is_null($paymentMethod)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak bisa diselesaikan: Invoice belum ditransaksikan.',
            ], 422);
        }

        ResepDetail::updateOrCreate(
            ['visitation_id' => $visitationId],
            ['status' => 1, 'submitted_at' => now()]
        );

        return response()->json([
            'success' => true,
            'message' => 'Resep ditandai selesai.',
            'visitation_id' => $visitationId,
        ]);
    }

    // ERESEP DOKTER

    public function create($visitationId)
    {
        $visitation = Visitation::with('invoice')->findOrFail($visitationId);
        $invoicePaymentMethod = is_null(optional($visitation->invoice)->payment_method)
            ? null
            : trim((string) $visitation->invoice->payment_method);
        if ($invoicePaymentMethod === '') $invoicePaymentMethod = null;

        $isInvoiceLocked = !is_null($invoicePaymentMethod);
        $pasienData = PasienHelperController::getDataPasien($visitationId);
        $createKunjunganData = KunjunganHelperController::getCreateKunjungan($visitationId);

        // Obat are picked through the obat.search endpoint (allergy + metode bayar filtered there), so the
        // page does not load the whole obat list.

        // Ambil semua resep berdasarkan visitation_id
        $reseps = ResepDokter::where('visitation_id', $visitationId)->with($this->denganObat())->get();

        // Kelompokkan racikan berdasarkan racikan_ke
        $racikans = $reseps->whereNotNull('racikan_ke')->groupBy('racikan_ke');

        // Ambil non-racikan
        $nonRacikans = $reseps->whereNull('racikan_ke');

        // Get medications that exist in both doctor and pharmacy prescriptions
        $farmasiObatIds = ResepFarmasi::where('visitation_id', $visitationId)
            ->whereNull('racikan_ke')
            ->pluck('obat_id')
            ->toArray();

        // Get racikan medications that exist in both doctor and pharmacy prescriptions
        $farmasiRacikanObatIds = ResepFarmasi::where('visitation_id', $visitationId)
            ->whereNotNull('racikan_ke')
            ->pluck('obat_id')
            ->toArray();

        // Hitung nilai racikan_ke terakhir dari database
        $lastRacikanKe = $reseps->whereNotNull('racikan_ke')->max('racikan_ke') ?? 0;
        // Card title: paket name of each racikan (null = custom racikan, shown as "Racikan N")
        $resolveNama = PaketRacikan::racikanNameResolver();
        $racikanNames = $racikans->map(fn ($items) => $resolveNama($items));

        $catatan_resep = ResepDetail::where('visitation_id', $visitationId)->value('catatan_dokter');

        return view('erm.eresep.create', array_merge([
            'visitation' => $visitation,
            'invoicePaymentMethod' => $invoicePaymentMethod,
            'isInvoiceLocked' => $isInvoiceLocked,
            'nonRacikans' => $nonRacikans,
            'racikans' => $racikans,
            'lastRacikanKe' => $lastRacikanKe,
            'racikanNames' => $racikanNames,
            'catatan_resep' => $catatan_resep,
            'farmasiObatIds' => $farmasiObatIds,
            'farmasiRacikanObatIds' => $farmasiRacikanObatIds,
        ], $pasienData, $createKunjunganData));
    }
    public function storeNonRacikan(Request $request)
    {
        if ($resp = $this->guardInvoiceNotLocked($request->input('visitation_id'))) return $resp;

        $validated = $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'obat_id' => 'required',
            'jumlah' => 'required|integer|min:1',
            'aturan_pakai' => 'required|string|max:191',
        ]);
        $this->pastikanObatAktif([$validated['obat_id']]);
        if ($resp = $this->konfirmasiAlergi($request, $validated['visitation_id'], [$validated['obat_id']])) return $resp;
        $customId = now()->format('YmdHis') . strtoupper(Str::random(7));

        $resep = ResepDokter::create([
            'id' => $customId,
            'created_at' => Carbon::now(),
            'visitation_id' => $validated['visitation_id'],
            'obat_id' => $validated['obat_id'],
            'jumlah' => $validated['jumlah'],
            'aturan_pakai' => $validated['aturan_pakai'],
            'user_id' => Auth::id(),
        ]);
        $this->setelahResepDokterBerubah($validated['visitation_id'], 'Ditambah', [$validated['obat_id']], true);

    $resep->load('obat'); // ✅ load the obat relation here
    // Get mapped gudang for resep
    $gudangId = \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');
    // Guard: $resep->obat may be null (relation missing or Obat inactive). Fall back to 0.
    $stokGudang = ($gudangId && $resep->obat) ? $resep->obat->getStokByGudang($gudangId) : 0;
        // Add stok_gudang to obat data
        $obatData = $resep->obat->toArray();
        $obatData['stok_gudang'] = (int) $stokGudang;

        $responseData = $resep->toArray();
        $responseData['obat'] = $obatData;

        return response()->json([
            'success' => true,
            'message' => 'Obat non-racikan berhasil disimpan.',
            'data' => $responseData
        ]);
    }

    public function storeRacikan(Request $request)
    {
        if ($resp = $this->guardInvoiceNotLocked($request->input('visitation_id'))) return $resp;
        $validated = $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'racikan_ke' => 'required|integer',
            'wadah' => 'required',
            'bungkus' => 'required|integer|min:1',
            'aturan_pakai' => 'required|string|max:191',
            'obats' => 'required|array|min:1',
            'obats.*.obat_id' => 'required',
            'obats.*.dosis' => 'required|string|max:191',
        ]);
        $obatIds = array_column($validated['obats'], 'obat_id');
        $this->pastikanObatAktif($obatIds);
        if ($resp = $this->konfirmasiAlergi($request, $validated['visitation_id'], $obatIds)) return $resp;

        $racikanKe = DB::transaction(function () use ($validated) {
            // The client numbers its cards; take the next free number if this one is already used (other tab, paket applied meanwhile)
            $racikanKe = PaketRacikan::freeRacikanKe(ResepDokter::class, $validated['visitation_id'], $validated['racikan_ke']);

            foreach ($validated['obats'] as $obat) {
                Obat::findOrFail($obat['obat_id']);

                do {
                    $customId = now()->format('YmdHis') . strtoupper(Str::random(7));
                } while (ResepDokter::where('id', $customId)->exists());

                ResepDokter::create([
                    'id' => $customId,
                    'visitation_id' => $validated['visitation_id'],
                    'obat_id' => $obat['obat_id'],
                    'aturan_pakai' => $validated['aturan_pakai'],
                    'racikan_ke' => $racikanKe,
                    'wadah_id' => $validated['wadah'],
                    'bungkus' => $validated['bungkus'],
                    'dosis' => $obat['dosis'],
                    'created_at' => now(),
                    'user_id' => Auth::id(),
                ]);
            }

            return $racikanKe;
        });
        $this->setelahResepDokterBerubah($validated['visitation_id'], 'Racikan ditambah', $obatIds, true);

        return response()->json([
            'success' => true,
            'message' => 'Racikan berhasil disimpan.',
            'racikan_ke' => $racikanKe,
            'racikan_nama' => $this->racikanNama(ResepDokter::class, $validated['visitation_id'], $racikanKe),
        ]);
    }

    public function destroyNonRacikan($id)
    {
        $resep = ResepDokter::findOrFail($id);
        if ($resp = $this->guardInvoiceNotLocked($resep->visitation_id)) return $resp;
        $resep->delete();
        PaketRacikan::syncRacikanLink(ResepDokter::class, $resep->visitation_id, $resep->racikan_ke);
        $this->setelahResepDokterBerubah($resep->visitation_id, 'Dihapus dokter', [$resep->obat_id]);

        return response()->json(['message' => 'Resep berhasil dihapus']);
    }

    public function destroyRacikan($racikanKe, Request $request)
    {
        $visitationId = $request->visitation_id;
        if ($resp = $this->guardInvoiceNotLocked($visitationId)) return $resp;

        $obatDihapus = ResepDokter::where('racikan_ke', $racikanKe)->where('visitation_id', $visitationId)->pluck('obat_id')->all();

        // Delete ALL records with matching racikan_ke and visitation_id
        $deleted = ResepDokter::where('racikan_ke', $racikanKe)
            ->where('visitation_id', $visitationId)
            ->delete();

        if ($deleted) {
            $this->setelahResepDokterBerubah($visitationId, 'Racikan dihapus dokter', $obatDihapus);

            return response()->json(['message' => 'Racikan berhasil dihapus']);
        } else {
            return response()->json(['message' => 'Racikan tidak ditemukan'], 404);
        }
    }

    public function updateNonRacikan(Request $request, $id)
    {
        $resep = ResepDokter::findOrFail($id);
        if ($resp = $this->guardInvoiceNotLocked($resep->visitation_id)) return $resp;

        $data = $request->validate([
            'jumlah'       => 'required|integer|min:1',
            'aturan_pakai' => 'required|string|max:191',
        ]);
        $resep->update($data);
        if ($resep->wasChanged(['jumlah', 'aturan_pakai'])) {
            $this->setelahResepDokterBerubah($resep->visitation_id, "Diubah dokter ({$resep->jumlah}, {$resep->aturan_pakai})", [$resep->obat_id]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Resep berhasil diubah',
            'data'    => $resep,
        ]);
    }

    public function updateRacikan(Request $request, $racikanKe)
    {
        if ($resp = $this->guardInvoiceNotLocked($request->input('visitation_id'))) return $resp;
        $validated = $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'wadah' => 'required',
            'bungkus' => 'required|integer|min:1',
            'aturan_pakai' => 'required|string|max:191',
            'obats' => 'required|array|min:1',
            'obats.*.id' => 'nullable',
            'obats.*.obat_id' => 'required',
            'obats.*.dosis' => 'nullable|string|max:191',
            'obats.*.jumlah' => 'nullable',
        ]);
        // Only the obat that are new in this racikan: the others were checked when they were added
        $obatBaru = array_diff(
            array_map('strval', array_column($validated['obats'], 'obat_id')),
            ResepDokter::where('visitation_id', $validated['visitation_id'])->where('racikan_ke', $racikanKe)->pluck('obat_id')->map(fn ($id) => (string) $id)->all()
        );
        $this->pastikanObatAktif($obatBaru);
        if ($resp = $this->konfirmasiAlergi($request, $validated['visitation_id'], $obatBaru)) return $resp;

        $transaksiMulai = false;
        try {
            $visitationId = $validated['visitation_id'];
            $wadahId = $validated['wadah'];
            $bungkus = $validated['bungkus'];
            $aturanPakai = $validated['aturan_pakai'];
            $obats = $validated['obats'];

            DB::beginTransaction();
            $transaksiMulai = true;
            $linkBefore = PaketRacikan::racikanLink(ResepDokter::class, $visitationId, $racikanKe);

            // Get all resep rows for this racikan_ke and visitation
            $existingReseps = \App\Models\ERM\ResepDokter::where('visitation_id', $visitationId)
                ->where('racikan_ke', $racikanKe)
                ->get();
            $existingById = $existingReseps->keyBy('id');

            // Which saved row each obat is: by its id, else by its obat (the ids of an old tab may be gone).
            // The ids are matched first, so an obat without id never takes the row another one points to.
            $barisUntuk = [];
            foreach ($obats as $i => $obatData) {
                if (!empty($obatData['id']) && $existingById->has($obatData['id'])) {
                    $barisUntuk[$i] = $existingById->get($obatData['id']);
                }
            }
            foreach ($obats as $i => $obatData) {
                if (isset($barisUntuk[$i])) continue;
                $terpakai = array_map(fn ($r) => $r->id, $barisUntuk);
                $cocok = $existingReseps->first(fn ($r) => !in_array($r->id, $terpakai, true) && (string) $r->obat_id === (string) $obatData['obat_id']);
                if ($cocok) $barisUntuk[$i] = $cocok;
            }

            // Delete resep rows that are not present in the incoming obats
            $dipakai = array_map(fn ($r) => $r->id, $barisUntuk);
            foreach ($existingReseps as $resep) {
                if (!in_array($resep->id, $dipakai, true)) {
                    $resep->delete();
                }
            }

            // Update or create resep rows for each obat
            foreach ($obats as $i => $obatData) {
                if (isset($barisUntuk[$i])) {
                    $barisUntuk[$i]->update([
                        'obat_id' => $obatData['obat_id'],
                        'dosis' => $obatData['dosis'] ?? '',
                        'jumlah' => $obatData['jumlah'] ?? 1,
                        'wadah_id' => $wadahId,
                        'bungkus' => $bungkus,
                        'aturan_pakai' => $aturanPakai,
                    ]);
                } else {
                    // Create new
                    do {
                        $customId = now()->format('YmdHis') . strtoupper(Str::random(7));
                    } while (\App\Models\ERM\ResepDokter::where('id', $customId)->exists());
                    \App\Models\ERM\ResepDokter::create([
                        'id' => $customId,
                        'visitation_id' => $visitationId,
                        'obat_id' => $obatData['obat_id'],
                        'dosis' => $obatData['dosis'] ?? '',
                        'jumlah' => $obatData['jumlah'] ?? 1,
                        'racikan_ke' => $racikanKe,
                        'wadah_id' => $wadahId,
                        'bungkus' => $bungkus,
                        'aturan_pakai' => $aturanPakai,
                        'user_id' => Auth::id(),
                        'created_at' => now(),
                    ]);
                }
            }

            PaketRacikan::syncRacikanLink(ResepDokter::class, $visitationId, $racikanKe, $linkBefore);
            DB::commit();
            $transaksiMulai = false;
            $this->setelahResepDokterBerubah($visitationId, 'Racikan diubah dokter', array_column($obats, 'obat_id'), (bool) $obatBaru);

            // After update/create, return the current rows for this racikan so client can sync
            $gudangId = \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');

            $updatedRows = ResepDokter::with($this->denganObat())
                ->where('visitation_id', $visitationId)
                ->where('racikan_ke', $racikanKe)
                ->get()
                ->map(function($r) use ($gudangId) {
                    // Guard against missing obat relation
                    $stokGudang = ($gudangId && $r->obat) ? $r->obat->getStokByGudang($gudangId) : 0;
                    return [
                        'id' => $r->id,
                        'obat_id' => $r->obat_id,
                        'dosis' => $r->dosis,
                        'jumlah' => $r->jumlah ?? 1,
                        'obat_nama' => $r->obat->nama ?? '',
                        'stok_gudang' => (int) $stokGudang
                    ];
                });

            return response()->json([
                'success' => true,
                'message' => 'Racikan berhasil diupdate',
                'racikan_nama' => $this->racikanNama(ResepDokter::class, $visitationId, $racikanKe),
                'created_ids' => $createdIds ?? [],
                'updated_ids' => $updatedIds ?? [],
                'obats' => $updatedRows
            ]);
        } catch (\Exception $e) {
            // Only the transaction started here
            if ($transaksiMulai) {
                DB::rollBack();
            }
            if ($e instanceof ValidationException || $e instanceof InvoiceLockedException) {
                throw $e;
            }
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate racikan: ' . $e->getMessage()
            ], 500);
        }
    }

    // ERESEP FARMASI

    public function farmasicreate($visitationId)
    {
        $visitation = Visitation::with('invoice')->findOrFail($visitationId);
        $invoicePaymentMethod = is_null(optional($visitation->invoice)->payment_method)
            ? null
            : trim((string) $visitation->invoice->payment_method);
        if ($invoicePaymentMethod === '') $invoicePaymentMethod = null;

        $isInvoiceLocked = !is_null($invoicePaymentMethod);
        $pasienData = PasienHelperController::getDataPasien($visitationId);
        $createKunjunganData = KunjunganHelperController::getCreateKunjungan($visitationId);

        // Obat are picked through the obat.search endpoint (allergy filtered there by visitation_id)

        // Ambil semua resep berdasarkan visitation_id
        $reseps = ResepFarmasi::where('visitation_id', $visitationId)->with($this->denganObat())->get();

        // Submitted before, then obat were added: part of the resep is on the bill, the rest waits for a new submit
        $perluSubmitUlang = !$isInvoiceLocked && $reseps->isNotEmpty()
            && !ResepDetail::where('visitation_id', $visitationId)->where('status', 1)->exists()
            && Billing::where('visitation_id', $visitationId)->where('billable_type', ResepFarmasi::class)->exists();

        // Kelompokkan racikan berdasarkan racikan_ke
        $racikans = $reseps->whereNotNull('racikan_ke')->groupBy('racikan_ke');

        // Ambil non-racikan
        $nonRacikans = $reseps->whereNull('racikan_ke');

        // Hitung nilai racikan_ke terakhir dari database
        $lastRacikanKe = $reseps->whereNotNull('racikan_ke')->max('racikan_ke') ?? 0;
        // Card title: paket name of each racikan (null = custom racikan, shown as "Racikan N")
        $resolveNama = PaketRacikan::racikanNameResolver();
        $racikanNames = $racikans->map(fn ($items) => $resolveNama($items));

        // Ambil catatan resep dari erm_resepdetail
        $catatan_resep = ResepDetail::where('visitation_id', $visitationId)->value('catatan_dokter');

        return view('erm.eresep.farmasi.create', array_merge([
            'visitation' => $visitation,
            'invoicePaymentMethod' => $invoicePaymentMethod,
            'isInvoiceLocked' => $isInvoiceLocked,
            'nonRacikans' => $nonRacikans,
            'racikans' => $racikans,
            'lastRacikanKe' => $lastRacikanKe,
            'racikanNames' => $racikanNames,
            'catatan_resep' => $catatan_resep,
            'perluSubmitUlang' => $perluSubmitUlang,
            'resepTambahan' => $isInvoiceLocked ? collect() : $this->resepDokterTambahan($visitationId),
        ], $pasienData, $createKunjunganData));
    }

    /**
     * The visit's dokter resep into its farmasi resep: the same copy as "Salin" in the riwayat. When farmasi already
     * has a resep, only the obat the dokter added afterwards (resepDokterTambahan).
     */
    public function copyFromDokter(Request $request, $visitationId)
    {
        if ($resp = $this->guardInvoiceNotLocked($visitationId)) return $resp;
        $hanyaIds = null;
        if (ResepFarmasi::where('visitation_id', $visitationId)->exists()) {
            $hanyaIds = $this->resepDokterTambahan($visitationId)->pluck('id')->all();
            if (!$hanyaIds) {
                return response()->json(['status' => 'info', 'message' => 'Resep sudah pernah disalin ke Farmasi.']);
            }
        }

        $request->merge([
            'source_visitation_id' => $visitationId,
            'target_visitation_id' => $visitationId,
            'source_type' => 'dokter',
        ]);

        return $this->copyResepFromHistory($request, ResepFarmasi::class, $hanyaIds);
    }

    public function getFarmasiResepJson($visitationId)
    {
        $reseps = ResepFarmasi::with($this->denganObat())
            ->where('visitation_id', $visitationId)
            ->get();

        // Stok in the resep gudang per obat (one query), for the farmasi page that rebuilds its racikan cards
        $gudangId = \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');
        if ($gudangId && $reseps->isNotEmpty()) {
            $stokByObat = \App\Models\ERM\ObatStokGudang::selectRaw('obat_id, SUM(stok) as stok_sum')
                ->layakPakai()
                ->whereIn('obat_id', $reseps->pluck('obat_id')->unique()->all())
                ->where('gudang_id', $gudangId)
                ->groupBy('obat_id')
                ->pluck('stok_sum', 'obat_id');
            foreach ($reseps as $resep) {
                $resep->obat?->setAttribute('stok_gudang', (int) ($stokByObat[$resep->obat_id] ?? 0));
            }
        }

        // values(): keys become 0..n, so each item carries its own racikan_ke
        $racikans = $reseps->whereNotNull('racikan_ke')->groupBy('racikan_ke')->values();
        $nonRacikans = $reseps->whereNull('racikan_ke')->values();

        return response()->json([
            'nonRacikans' => $nonRacikans,
            'racikans' => $racikans,
        ]);
    }

    public function farmasistoreNonRacikan(Request $request)
    {
        if ($resp = $this->guardInvoiceNotLocked($request->input('visitation_id'))) return $resp;

        $validated = $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'obat_id' => 'required',
            'jumlah' => 'required|integer|min:1',
            'aturan_pakai' => 'required|string|max:191',
        ]);
        $this->pastikanObatAktif([$validated['obat_id']]);
        if ($resp = $this->konfirmasiAlergi($request, $validated['visitation_id'], [$validated['obat_id']])) return $resp;

        // The price comes from the master, not from the page
        $harga = Obat::whereKey($validated['obat_id'])->value('harga_nonfornas');
        if ($harga === null) {
            throw ValidationException::withMessages(['obat_id' => 'Obat ini belum punya harga jual. Atur harga jual di master obat dulu.']);
        }
        $customId = now()->format('YmdHis') . strtoupper(Str::random(7));

        $resep = ResepFarmasi::create([
            'id' => $customId,
            'created_at' => Carbon::now(),
            'visitation_id' => $validated['visitation_id'],
            'obat_id' => $validated['obat_id'],
            'jumlah' => $validated['jumlah'],
            'aturan_pakai' => $validated['aturan_pakai'],
            'diskon' => 0,
            'harga' => $harga,
            'user_id' => Auth::id(),
        ]);
        $perluSubmit = $this->perluSubmitUlang($validated['visitation_id']);

    // Load relasi obat agar bisa diakses dari JS
    $resep->load('obat');
    // Get mapped gudang for resep
    $gudangId = \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');
    // Guard against missing obat relation
    $stokGudang = ($gudangId && $resep->obat) ? $resep->obat->getStokByGudang($gudangId) : 0;
        // Add stok_gudang to obat data
        $obatData = $resep->obat->toArray();
        $obatData['stok_gudang'] = (int) $stokGudang;

        $responseData = $resep->toArray();
        $responseData['obat'] = $obatData;

        return response()->json([
            'success' => true,
            'message' => 'Obat non-racikan berhasil disimpan.',
            'perlu_submit' => $perluSubmit,
            'data' => $responseData
        ]);
    }

   public function farmasistoreRacikan(Request $request)
{
    if ($resp = $this->guardInvoiceNotLocked($request->input('visitation_id'))) return $resp;
    $validated = $request->validate([
        'visitation_id' => 'required|exists:erm_visitations,id',
        'racikan_ke' => 'required|integer',
        'wadah' => 'required',
        'bungkus' => 'required|integer|min:1',
        'aturan_pakai' => 'required|string|max:191',
        'obats' => 'required|array|min:1',
        'obats.*.obat_id' => 'required',
        'obats.*.dosis' => 'required|string|max:191',
    ]);
    $obatIds = array_column($validated['obats'], 'obat_id');
    $this->pastikanObatAktif($obatIds);
    if ($resp = $this->konfirmasiAlergi($request, $validated['visitation_id'], $obatIds)) return $resp;

    [$racikanKe, $createdObats] = DB::transaction(function () use ($validated) {
        $createdRows = [];
        // The client numbers its cards; take the next free number if this one is already used (other tab, paket applied meanwhile)
        $racikanKe = PaketRacikan::freeRacikanKe(ResepFarmasi::class, $validated['visitation_id'], $validated['racikan_ke']);

        foreach ($validated['obats'] as $obat) {
            do {
                $customId = now()->format('YmdHis') . strtoupper(Str::random(7));
            } while (ResepFarmasi::where('id', $customId)->exists());

            $obatModel = Obat::findOrFail($obat['obat_id']);
            $harga = ResepFarmasi::hargaRacikan($obatModel, $obat['dosis']);
            $gudangId = \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');
            $stokGudang = $gudangId ? $obatModel->getStokByGudang($gudangId) : 0;
            $created = ResepFarmasi::create([
                'id' => $customId,
                'visitation_id' => $validated['visitation_id'],
                'obat_id' => $obat['obat_id'],
                'aturan_pakai' => $validated['aturan_pakai'],
                'racikan_ke' => $racikanKe,
                'wadah_id' => $validated['wadah'],
                'bungkus' => $validated['bungkus'],
                'dosis' => $obat['dosis'],
                'harga' => $harga,
                'created_at' => now(),
                'user_id' => Auth::id(),
            ]);
            $createdRows[] = [
                'id' => $created->id,
                'obat_id' => $created->obat_id,
                'dosis' => $created->dosis,
                'jumlah' => $created->jumlah ?? 1,
                'stok_gudang' => (int) $stokGudang
            ];
        }

        return [$racikanKe, $createdRows];
    });
    return response()->json([
        'success' => true,
        'message' => 'Racikan berhasil disimpan.',
        'racikan_ke' => $racikanKe,
        'racikan_nama' => $this->racikanNama(ResepFarmasi::class, $validated['visitation_id'], $racikanKe),
        'perlu_submit' => $this->perluSubmitUlang($validated['visitation_id']),
        'obats' => $createdObats
    ]);
}

    public function farmasidestroyNonRacikan($id)
    {
        $resep = ResepFarmasi::findOrFail($id);
        if ($resp = $this->guardInvoiceNotLocked($resep->visitation_id)) return $resp;

        Billing::where('visitation_id', $resep->visitation_id)
            ->where('billable_type', ResepFarmasi::class)
            ->where('billable_id', $resep->id)
            ->delete();

        $resep->delete();
        PaketRacikan::syncRacikanLink(ResepFarmasi::class, $resep->visitation_id, $resep->racikan_ke);

        return response()->json(['message' => 'Resep berhasil dihapus']);
    }

    public function farmasidestroyRacikan($racikanKe, Request $request)
    {
        $visitationId = $request->visitation_id;
        if ($resp = $this->guardInvoiceNotLocked($visitationId)) return $resp;

        // Delete ALL records with matching racikan_ke and visitation_id
        $reseps = ResepFarmasi::where('racikan_ke', $racikanKe)
            ->where('visitation_id', $visitationId)
            ->get();

        if ($reseps->isEmpty()) {
            return response()->json(['message' => 'Racikan tidak ditemukan'], 404);
        }

        // Delete each model instance so model events (observers) run and keep billing/invoice in sync
        foreach ($reseps as $r) {
            try {
                Billing::where('visitation_id', $r->visitation_id)
                    ->where('billable_type', ResepFarmasi::class)
                    ->where('billable_id', $r->id)
                    ->delete();

                $r->delete();
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Failed deleting resep id '.$r->id.': '.$e->getMessage());
            }
        }

        return response()->json(['message' => 'Racikan berhasil dihapus']);
    }

    public function farmasiupdateNonRacikan(Request $request, $id)
    {
        $resep = ResepFarmasi::findOrFail($id);

        // In invoice-locked state, allow editing ONLY aturan_pakai
        if ($this->isInvoiceLockedForVisitation((string) $resep->visitation_id)) {
            $data = $request->validate([
                'aturan_pakai' => 'required|string|max:191',
            ]);

            $resep->update([
                'aturan_pakai' => $data['aturan_pakai'],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Aturan pakai berhasil diubah',
                'data'    => $resep,
            ]);
        }

        if ($resp = $this->guardInvoiceNotLocked($resep->visitation_id)) return $resp;

        $data = $request->validate([
            'jumlah'       => 'required|integer|min:1',
            'aturan_pakai' => 'required|string|max:191',
        ]);

        // harga stays: it is per unit, and a diskon is given in Billing
        $resep->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Resep berhasil diubah',
            'data'    => $resep,
        ]);
    }

    public function farmasiupdateRacikan(Request $request, $racikanKe)
    {
        $visitationIdInput = (string) $request->input('visitation_id');

        // In invoice-locked state, allow editing ONLY aturan_pakai (no item changes)
        if ($visitationIdInput !== '' && $this->isInvoiceLockedForVisitation($visitationIdInput)) {
            $validatedLocked = $request->validate([
                'visitation_id' => 'required',
                'aturan_pakai' => 'required|string|max:191',
            ]);

            ResepFarmasi::where('visitation_id', $validatedLocked['visitation_id'])
                ->where('racikan_ke', $racikanKe)
                ->update([
                    'aturan_pakai' => $validatedLocked['aturan_pakai'],
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Aturan pakai racikan berhasil diupdate',
            ]);
        }

        $validated = $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'wadah' => 'nullable',
            'bungkus' => 'required|integer|min:1',
            'aturan_pakai' => 'required|string|max:191',
            'obats' => 'required|array|min:1',
            'obats.*.id' => 'nullable',
            'obats.*.obat_id' => 'required',
            'obats.*.dosis' => 'nullable|string|max:191',
            'obats.*.jumlah' => 'nullable',
        ]);
        // Only the obat that are new in this racikan: the others were checked when they were added
        $obatBaru = array_diff(
            array_map('strval', array_column($validated['obats'], 'obat_id')),
            ResepFarmasi::where('visitation_id', $validated['visitation_id'])->where('racikan_ke', $racikanKe)->pluck('obat_id')->map(fn ($id) => (string) $id)->all()
        );
        $this->pastikanObatAktif($obatBaru);
        if ($resp = $this->konfirmasiAlergi($request, $validated['visitation_id'], $obatBaru)) return $resp;

        $transaksiMulai = false;
        try {
            $visitationId = $validated['visitation_id'];
            $wadahId = $validated['wadah'] ?? null;
            $bungkus = $validated['bungkus'];
            $aturanPakai = $validated['aturan_pakai'];
            $obats = $validated['obats'];

            DB::beginTransaction();
            $transaksiMulai = true;
            $linkBefore = PaketRacikan::racikanLink(ResepFarmasi::class, $visitationId, $racikanKe);
            // Get all resep rows for this racikan_ke and visitation
            $existingReseps = \App\Models\ERM\ResepFarmasi::where('visitation_id', $visitationId)
                ->where('racikan_ke', $racikanKe)
                ->get();

            $existingById = $existingReseps->keyBy('id');
            $matchedExistingIds = [];

            $createdIds = [];
            $updatedIds = [];

            // Update or create resep rows for each obat.
            // Fallback matching by obat_id protects signa-only updates when the client payload
            // lacks the persisted resep row ids.
            foreach ($obats as $obatData) {
                $resep = null;
                $incomingId = $obatData['id'] ?? null;

                if (!empty($incomingId) && $existingById->has($incomingId)) {
                    $resep = $existingById->get($incomingId);
                } elseif (!empty($obatData['obat_id'])) {
                    $resep = $existingReseps->first(function ($existing) use ($obatData, $matchedExistingIds) {
                        return !in_array($existing->id, $matchedExistingIds, true)
                            && (string) $existing->obat_id === (string) $obatData['obat_id'];
                    });
                }

                if ($resep) {
                    $changes = [
                        'obat_id' => $obatData['obat_id'],
                        'dosis' => $obatData['dosis'] ?? '',
                        'jumlah' => $obatData['jumlah'] ?? 1,
                        'wadah_id' => $wadahId,
                        'bungkus' => $bungkus,
                        'aturan_pakai' => $aturanPakai,
                    ];
                    // harga is per dosis: recalc when obat or dosis changed, otherwise billing keeps the old price
                    if ((string) $resep->obat_id !== (string) $changes['obat_id'] || (string) $resep->dosis !== (string) $changes['dosis'] || $resep->harga === null) {
                        $changes['harga'] = ResepFarmasi::hargaRacikan(Obat::withInactive()->find($changes['obat_id']), $changes['dosis']);
                    }
                    $resep->update($changes);
                    $matchedExistingIds[] = $resep->id;
                    $updatedIds[] = $resep->id;
                } elseif (!empty($obatData['obat_id'])) {
                    do {
                        $customId = now()->format('YmdHis') . strtoupper(\Illuminate\Support\Str::random(7));
                    } while (\App\Models\ERM\ResepFarmasi::where('id', $customId)->exists());
                    $new = \App\Models\ERM\ResepFarmasi::create([
                        'id' => $customId,
                        'visitation_id' => $visitationId,
                        'obat_id' => $obatData['obat_id'],
                        'dosis' => $obatData['dosis'] ?? '',
                        'harga' => ResepFarmasi::hargaRacikan(Obat::find($obatData['obat_id']), $obatData['dosis'] ?? ''),
                        'jumlah' => $obatData['jumlah'] ?? 1,
                        'racikan_ke' => $racikanKe,
                        'wadah_id' => $wadahId,
                        'bungkus' => $bungkus,
                        'aturan_pakai' => $aturanPakai,
                        'user_id' => Auth::id(),
                        'created_at' => now(),
                    ]);
                    $matchedExistingIds[] = $new->id;
                    $createdIds[] = $new->id;
                    \Illuminate\Support\Facades\Log::info('Created resep', ['id' => $new->id, 'obat_id' => $new->obat_id]);
                }
            }

            foreach ($existingReseps as $resep) {
                if (!in_array($resep->id, $matchedExistingIds, true)) {
                    \Illuminate\Support\Facades\Log::info('Deleting resep', ['id' => $resep->id]);
                    $resep->delete();
                }
            }

            PaketRacikan::syncRacikanLink(ResepFarmasi::class, $visitationId, $racikanKe, $linkBefore);
            $perluSubmit = $createdIds && $this->perluSubmitUlang($visitationId);

            DB::commit();
            $transaksiMulai = false;

            // Current rows of this racikan (ids + stok) so the page can sync without reloading
            $gudangId = \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');
            $rows = ResepFarmasi::with($this->denganObat())
                ->where('visitation_id', $visitationId)
                ->where('racikan_ke', $racikanKe)
                ->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'obat_id' => $r->obat_id,
                    'obat_nama' => $r->obat->nama ?? '',
                    'obat_dosis' => $r->obat->dosis ?? '',
                    'dosis' => $r->dosis,
                    'jumlah' => $r->jumlah ?? 1,
                    'stok_gudang' => ($gudangId && $r->obat) ? (int) $r->obat->getStokByGudang($gudangId) : 0,
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Racikan berhasil diupdate',
                'racikan_nama' => $this->racikanNama(ResepFarmasi::class, $visitationId, $racikanKe),
                'perlu_submit' => $perluSubmit,
                'obats' => $rows,
            ]);
        } catch (\Exception $e) {
            // Only the transaction started here
            if ($transaksiMulai) {
                DB::rollBack();
            }
            if ($e instanceof ValidationException || $e instanceof InvoiceLockedException) {
                throw $e;
            }
            \Illuminate\Support\Facades\Log::error('Error updating racikan: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // SUBMIT RESEP

    public function submitResep(Request $request)
{
    $visitationId = $request->input('visitation_id');
    $force = $request->input('force', false);

        if ($resp = $this->guardInvoiceNotLocked($visitationId)) return $resp;

    $obatIds = ResepFarmasi::where('visitation_id', $visitationId)->pluck('obat_id')->unique()->all();
    if (!$obatIds) {
        return response()->json(['status' => 'error', 'message' => 'Resep masih kosong. Tambahkan obat atau salin dari Riwayat Dokter dulu.']);
    }

    // Payment takes the stok out of the resep gudang and fails when it is short, so check here: stok that is only in
    // another gudang must be transferred first, not enough anywhere stops the submit; taking expired batches is a
    // warning to confirm (abaikan_stok=1)
    $cek = $this->stokKurangUntukResep($visitationId);
    $daftar = fn (array $baris) => '<ul style="text-align:left;margin:6px 0 10px 18px;">'
        . implode('', array_map(fn ($b) => '<li>' . e($b) . '</li>', $baris)) . '</ul>';
    if ($cek['mutasi'] || $cek['kosong']) {
        $html = '';
        if ($cek['mutasi']) {
            $html .= '<div style="text-align:left"><strong>Mutasikan stok dulu ke ' . e($cek['gudang_resep']) . '</strong> lewat Transfer Antar Gudang, lalu submit lagi:</div>'
                . $daftar($cek['mutasi'])
                . '<div style="margin-bottom:10px"><a href="' . e(url('/erm/mutasi-gudang')) . '" target="_blank" class="btn btn-sm btn-primary">Buka Transfer Antar Gudang</a></div>';
        }
        if ($cek['kosong']) {
            $html .= '<div style="text-align:left"><strong>Stok tidak cukup di semua gudang:</strong></div>' . $daftar($cek['kosong']);
        }
        if ($cek['ed']) {
            $html .= '<div style="text-align:left"><strong>Memakai stok ED:</strong></div>' . $daftar($cek['ed']);
        }

        return response()->json(['status' => 'error', 'message' => $html]);
    }
    if ($cek['ed'] && !$request->boolean('abaikan_stok')) {
        return response()->json([
            'status' => 'warning',
            'stok_warning' => true,
            'message' => '<div style="text-align:left">Stok layak pakai di ' . e($cek['gudang_resep']) . ' tidak cukup, sebagian akan diambil dari <strong>batch yang sudah ED</strong> saat pembayaran:</div>'
                . $daftar($cek['ed']) . '<div>Tetap submit?</div>',
        ]);
    }

    // Last check before the obat go to the patient: the allergy may have been recorded after the resep was written
    if (!$request->boolean('abaikan_alergi') && ($alergi = $this->allergicObats($visitationId, $obatIds))) {
        return response()->json([
            'status' => 'warning',
            'alergi_confirm' => true,
            'message' => '<div style="text-align:left">Pasien tercatat <strong>alergi</strong> terhadap kandungan obat ini:</div>'
                . $daftar(array_values($alergi)) . '<div>Pastikan ke dokter dulu. Tetap submit?</div>',
        ]);
    }

    // Check if resep already submitted
    $resepDetail = \App\Models\ERM\ResepDetail::where('visitation_id', $visitationId)->first();
    if ($resepDetail && $resepDetail->status == 1 && !$force) {
        return response()->json([
            'status' => 'warning',
            'message' => 'Resep sudah pernah disubmit. Lanjutkan dan timpa billing lama?',
            'need_confirm' => true
        ], 200);
    }

    DB::beginTransaction();
    
    try {
        // Fetch all related prescriptions
        $reseps = ResepFarmasi::where('visitation_id', $visitationId)->with($this->denganObat())->get();

        // Always re-sync billing rows for resep farmasi on submit: rows of deleted resep, deleted rows and duplicates go.
        // The row of an obat that is still in the resep stays (updated below), with the diskon the kasir gave it.
        $resepIds = $reseps->pluck('id')->map(fn ($id) => (string) $id)->all();
        $adaBilling = $buang = [];
        foreach (Billing::withTrashed()->where('visitation_id', $visitationId)->where('billable_type', ResepFarmasi::class)
            ->orderBy('id')->get(['id', 'billable_id', 'deleted_at']) as $row) {
            $resepId = (string) $row->billable_id;
            if ($row->deleted_at || !in_array($resepId, $resepIds, true) || isset($adaBilling[$resepId])) {
                $buang[] = $row->id;
            } else {
                $adaBilling[$resepId] = true;
            }
        }
        Billing::withTrashed()->whereIn('id', $buang)->forceDelete();

        // For racikan entries, compute stok dikurangi and persist to `jumlah_racikan` so billing/stock reduction
        // can use this value per component while invoice qty remains as `bungkus`.
        foreach ($reseps as $r) {
            if ($r->racikan_ke && $r->racikan_ke > 0) {
                $stokDikurangi = $this->calculateRacikanStockReduction($r);
                // Only update if different to avoid unnecessary writes
                if (abs((float) $r->jumlah_racikan - (float) $stokDikurangi) > 0.0001) {
                    $r->jumlah_racikan = $stokDikurangi;
                    try { $r->save(); } catch (\Exception $ex) { Log::warning('Failed to save stokDikurangi for resep id '.$r->id.': '.$ex->getMessage()); }
                }
            }
        }
        
        // Update resepdetail status to 1
        \App\Models\ERM\ResepDetail::updateOrCreate(
            ['visitation_id' => $visitationId],
            ['status' => 1, 'submitted_at' => now()]
        );

        // Create billing records (NO STOCK REDUCTION HERE)
        foreach ($reseps as $resep) {
            // Ensure harga is present; some legacy/create paths may not set it (e.g., paket-copy, update create)
            if ($resep->harga === null) {
                $resep->harga = $resep->racikan_ke
                    ? ResepFarmasi::hargaRacikan($resep->obat, $resep->dosis)
                    : (float) ($resep->obat->harga_nonfornas ?? 0);
                try { $resep->save(); } catch (\Exception $ex) {
                    Log::warning('Failed to backfill harga for resep id '.$resep->id.': '.$ex->getMessage());
                }
            }

            $qty = $resep->racikan_ke ? ($resep->bungkus ?? 1) : ($resep->jumlah ?? 1);
            
            Billing::updateOrCreate(
                [
                    'visitation_id' => $resep->visitation_id,
                    'billable_id' => $resep->id,
                    'billable_type' => ResepFarmasi::class,
                ],
                [
                    'visitation_id' => $resep->visitation_id,
                    'qty' => $qty,
                    'jumlah' => $resep->harga ?? 0,
                    'keterangan' => 'Obat: ' . ($resep->obat->nama ?? 'Tanpa Nama') . 
                                    ($resep->racikan_ke ? ' (Racikan #' . $resep->racikan_ke . ')' : ''),
                ]
            );
        }
        
        DB::commit();

        // Resolve patient name for better UX in notifications/popups
        $visitation = Visitation::with('pasien')->find($visitationId);
        $pasienNama = ($visitation && $visitation->pasien) ? $visitation->pasien->nama : null;
        $pasienSuffix = $pasienNama ? " (" . $pasienNama . ")" : "";
        
        // Notify Kasir users that resep has been submitted
        try {
            $message = "Resep{$pasienSuffix} untuk kunjungan ID: {$visitationId} telah disubmit ke billing.";
            $kasirs = \App\Models\User::role('Kasir')->get();
            foreach ($kasirs as $kasir) {
                // avoid duplicate DB notifications check is omitted for brevity
                $kasir->notify(new \App\Notifications\FarmasiToKasirNotification($message));
            }
        } catch (\Exception $e) {
            // Log and continue - notification failure shouldn't block response
            \Illuminate\Support\Facades\Log::error('Failed notifying Kasir after submitResep: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => $pasienNama
                ? "Resep pasien: {$pasienNama} (Kunjungan ID: {$visitationId}) berhasil disubmit ke billing!"
                : 'Resep berhasil disubmit ke billing!',
            'patient_name' => $pasienNama,
            'visitation_id' => $visitationId,
        ]);
        
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error submitting resep', [
            'visitation_id' => $visitationId,
            'error' => $e->getMessage()
        ]);
        
        return response()->json([
            'status' => 'error',
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}

    // RIWAYAT DOKTER & FARMASI

    public function getRiwayatDokter(Request $request, $pasienId)
    {
        return $this->riwayatResep($request, ResepDokter::class, 'dokter', $pasienId);
    }

    public function getRiwayatFarmasi(Request $request, $pasienId)
    {
        return $this->riwayatResep($request, ResepFarmasi::class, 'farmasi', $pasienId);
    }

    /**
     * Riwayat resep of a patient, newest visit first, RIWAYAT_PER_PAGE visits at a time (?page=2 ... for
     * "Muat lebih banyak"). ?current=<visitation_id> marks the open visit; ?target=dokter|farmasi is the resep the
     * page copies into. The open visit gets no "Salin" only when source and target are the same resep (it would
     * copy into itself); farmasi may copy the dokter resep of the open visit.
     *
     * @param class-string<\Illuminate\Database\Eloquent\Model> $model ResepDokter or ResepFarmasi
     */
    private function riwayatResep(Request $request, string $model, string $source, $pasienId)
    {
        $perPage = 8;
        $page = max(1, (int) $request->query('page', 1));
        $table = (new $model)->getTable();

        // Visits with a resep of this kind: one cheap query on ids, the rows are loaded for this page only
        $visits = DB::table($table . ' as r')
            ->join('erm_visitations as v', 'v.id', '=', 'r.visitation_id')
            ->where('v.pasien_id', $pasienId)
            ->groupBy('v.id', 'v.tanggal_visitation')
            ->orderByDesc('v.tanggal_visitation')
            ->orderByDesc('v.id')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage + 1)
            ->get(['v.id', 'v.tanggal_visitation']);
        $hasMore = $visits->count() > $perPage;
        $visitIds = $visits->take($perPage)->pluck('id')->all();

        $rows = $model::with([
            // withInactive: an obat made nonaktif later must show as "nonaktif", not as deleted
            'obat' => fn ($q) => $q->withInactive(),
            'visitation.dokter.user',
            'visitation.dokter.spesialisasi',
            'wadah',
        ])->whereIn('visitation_id', $visitIds)->orderBy('created_at')->get()->groupBy('visitation_id');

        // keep the visit order of the id query
        $reseps = collect($visitIds)->mapWithKeys(fn ($id) => [$id => $rows->get($id, collect())]);

        return view('erm.partials.resep-riwayat', [
            'reseps' => $reseps,
            'racikanPaketNames' => $this->racikanPaketNames($reseps),
            'source' => $source,
            'currentVisitationId' => $request->query('current'),
            // Resep the page copies into (dokter / farmasi); the open visit can be copied only into the other one
            'target' => in_array($request->query('target'), ['dokter', 'farmasi'], true) ? $request->query('target') : $source,
            'page' => $page,
            // relative: fullUrlWithQuery() keeps the raw request scheme (http behind the proxy), which an https page blocks
            'nextUrl' => $hasMore
                ? $request->getBaseUrl() . $request->getPathInfo() . '?' . \Illuminate\Support\Arr::query(array_merge($request->query(), ['page' => $page + 1]))
                : null,
            'totalVisits' => $page === 1
                ? DB::table($table . ' as r')->join('erm_visitations as v', 'v.id', '=', 'r.visitation_id')
                    ->where('v.pasien_id', $pasienId)->distinct()->count('v.id')
                : null,
        ]);
    }

    /**
     * [visitation_id][racikan_ke] => paket name for resep rows grouped by visitation:
     * the paket stored on the racikan, otherwise the paket with exactly its isi.
     */
    private function racikanPaketNames($resepsByVisitation): array
    {
        $resolve = PaketRacikan::racikanNameResolver();
        $names = [];
        foreach ($resepsByVisitation as $visitationId => $group) {
            foreach ($group->whereNotNull('racikan_ke')->groupBy('racikan_ke') as $ke => $items) {
                if ($name = $resolve($items)) {
                    $names[$visitationId][$ke] = $name;
                }
            }
        }

        return $names;
    }

    //Wadah Obat
    public function search(Request $request)
    {
        $query = $request->get('q', '');
        $wadahs = WadahObat::where('nama', 'like', '%' . $query . '%')->get();

        return response()->json($wadahs->map(function ($wadah) {
            return [
                'id' => $wadah->id,
                'text' => $wadah->nama . ' ' . $wadah->harga,
            ];
        }));
    }

    public function getResepDokterByVisitation($visitationId)
    {
        $nonRacikans = ResepDokter::with($this->denganObat())
            ->where('visitation_id', $visitationId)
            ->whereNull('racikan_ke')
            ->get();

        $racikans = ResepDokter::with($this->denganObat())
            ->where('visitation_id', $visitationId)
            ->whereNotNull('racikan_ke')
            ->get()
            ->groupBy('racikan_ke');

        return response()->json([
            'success' => true,
            'non_racikans' => $nonRacikans,
            'racikans' => $racikans
        ]);
    }

    public function getResepFarmasiByVisitation($visitationId)
    {
        $nonRacikans = ResepFarmasi::with($this->denganObat())
            ->where('visitation_id', $visitationId)
            ->whereNull('racikan_ke')
            ->get();

        $racikans = ResepFarmasi::with($this->denganObat())
            ->where('visitation_id', $visitationId)
            ->whereNotNull('racikan_ke')
            ->get()
            ->groupBy('racikan_ke');

        return response()->json([
            'success' => true,
            'nonRacikans' => $nonRacikans,
            'racikans' => $racikans
        ]);
    }

    public function printResep($visitationId)
    {
        // Get the visitation data with all necessary relations
        $visitation = Visitation::with(['pasien', 'dokter.user', 'metodeBayar', 'klinik'])->findOrFail($visitationId);

        // Get prescription items
        $reseps = ResepFarmasi::where('visitation_id', $visitationId)
            ->with($this->denganObat())
            ->get();

        // Separate racikan and non-racikan
        $nonRacikans = $reseps->whereNull('racikan_ke');
        $racikans = $reseps->whereNotNull('racikan_ke')->groupBy('racikan_ke');

        // Get patient allergies
        $alergis = DB::table('erm_alergi')
            ->join('erm_zataktif', 'erm_alergi.zataktif_id', '=', 'erm_zataktif.id')
            ->where('erm_alergi.pasien_id', $visitation->pasien_id)
            ->select('erm_zataktif.nama as zataktif_nama', 'erm_alergi.katakunci')
            ->get();

        // Get asesmen penunjang data for diagnoses and follow-up
        $asesmenPenunjang = DB::table('erm_asesmen_penunjang')
            ->where('visitation_id', $visitationId)
            ->first();

        // Get no_resep from ResepDetail
        $noResep = \App\Models\ERM\ResepDetail::where('visitation_id', $visitationId)->value('no_resep');

        // Generate PDF view
        $pdf = PDF::loadView('erm.eresep.farmasi.print', [
            'visitation' => $visitation,
            // Logo / name / address of the visit's klinik
            'kop' => \App\Support\PdfLetterhead::forVisitation($visitation),
            'nonRacikans' => $nonRacikans,
            'racikans' => $racikans,
            'alergis' => $alergis,
            'asesmenPenunjang' => $asesmenPenunjang,
            'noResep' => $noResep,
        ]);

        // Set PDF options for A4 landscape
        $pdf->setPaper('a4', 'landscape');
        $pdf->setOption('margin-top', 10);
        $pdf->setOption('margin-right', 10);
        $pdf->setOption('margin-bottom', 10);
        $pdf->setOption('margin-left', 10);

        // Return the PDF for download or inline display
        return $pdf->stream('resep-' . $visitation->id . '.pdf');
    }

    public function getApotekers()
    {
        $apotekers = User::role('Farmasi')->get(['id', 'name']);
        return response()->json($apotekers);
    }

    public function storeEdukasiObat(Request $request)
    {
        $validated = $request->validate([
            'visitation_id' => 'required',
            'simpan_etiket_label' => 'boolean',
            'simpan_suhu_kulkas' => 'boolean',
            'simpan_tempat_kering' => 'boolean',
            'hindarkan_jangkauan_anak' => 'boolean',
            'insulin_brosur' => 'nullable|string',
            'inhalasi_brosur' => 'nullable|string',
            'apoteker_id' => 'required',
            // 'total_pembayaran' => 'nullable|numeric',
        ]);

        // Create or update edukasi
        $edukasi = EdukasiObat::updateOrCreate(
            ['visitation_id' => $validated['visitation_id']],
            $validated
        );

        return response()->json([
            'success' => true,
            'message' => 'Edukasi obat berhasil disimpan',
            'data' => $edukasi
        ]);
    }

    /** The visit's saved edukasi obat (null when none), to fill the form again */
    public function getEdukasiObat($visitationId)
    {
        return response()->json(EdukasiObat::where('visitation_id', $visitationId)->first());
    }

    public function printEdukasiObat($visitationId)
    {
        // Get the visitation data with all necessary relations
        $visitation = Visitation::with(['pasien', 'dokter.user', 'metodeBayar', 'klinik'])
            ->findOrFail($visitationId);

        // Get edukasi data
        $edukasi = EdukasiObat::with('apoteker')
            ->where('visitation_id', $visitationId)
            ->first();

        if (!$edukasi) {
            // The page prints it in place (fetch), so an answer it can show, not a redirect
            return response()->json(['message' => 'Edukasi obat belum diisi. Isi dan simpan dulu di form Edukasi.'], 404);
        }

        // Get prescription items
        $reseps = ResepFarmasi::where('visitation_id', $visitationId)
            ->with($this->denganObat())
            ->get();

        // Separate racikan and non-racikan
        $nonRacikans = $reseps->whereNull('racikan_ke');
        $racikans = $reseps->whereNotNull('racikan_ke')->groupBy('racikan_ke');

        // Get patient allergies
        $alergis = DB::table('erm_alergi')
            ->join('erm_zataktif', 'erm_alergi.zataktif_id', '=', 'erm_zataktif.id')
            ->where('erm_alergi.pasien_id', $visitation->pasien_id)
            ->select('erm_zataktif.nama as zataktif_nama')
            ->get();

        // Get no_resep from ResepDetail
        $noResep = \App\Models\ERM\ResepDetail::where('visitation_id', $visitationId)->value('no_resep');

        // Generate QR code data for apoteker and pasien
        $apotekerQr = 'APOTEKER|' .
            ($edukasi->apoteker->id ?? '-') . '|' .
            ($edukasi->apoteker->name ?? '-') . '|' .
            now()->format('Y-m-d H:i:s');

        $pasienQr = 'PASIEN|' .
            ($visitation->pasien->id ?? '-') . '|' .
            ($visitation->pasien->nama ?? '-') . '|' .
            now()->format('Y-m-d H:i:s');

        // Generate PDF view
        $pdf = PDF::loadView('erm.eresep.farmasi.edukasi-print', [
            'visitation' => $visitation,
            // Logo / name / address of the visit's klinik
            'kop' => \App\Support\PdfLetterhead::forVisitation($visitation),
            'edukasi' => $edukasi,
            'nonRacikans' => $nonRacikans,
            'racikans' => $racikans,
            'alergis' => $alergis,
            'noResep' => $noResep,
            'apotekerQr' => $apotekerQr,
            'pasienQr' => $pasienQr,
        ]);

        // Set PDF options
        $pdf->setPaper('a4', 'portrait');

        // Return the PDF for download or inline display
        return $pdf->stream('edukasi-obat-' . $visitationId . '.pdf');
    }

    public function printEtiket($visitationId)
    {
        // Get the visitation data with all necessary relations
        $visitation = Visitation::with(['pasien', 'dokter.user', 'metodeBayar', 'klinik'])->findOrFail($visitationId);

        // Get all prescription items
        $reseps = ResepFarmasi::where('visitation_id', $visitationId)
            ->with($this->denganObat())
            ->get();

        $nonRacikans = $reseps->whereNull('racikan_ke');
        $racikans = $reseps->whereNotNull('racikan_ke')->groupBy('racikan_ke');

        if ($reseps->isEmpty()) {
            return response()->json(['message' => 'Tidak ada obat untuk dicetak etiket.'], 422);
        }

        // Generate PDF view
        $pdf = PDF::loadView('erm.eresep.farmasi.etiket-print', [
            'visitation' => $visitation,
            'nonRacikans' => $nonRacikans,
            'racikans' => $racikans,
        ]);

        // Set PDF options for 78x60mm (7.8cm x 6cm) landscape format
        // Convert to points: 1cm = 28.35 points
        $height = 78 * 2.835; // 221.13 points
        $width= 60 * 2.835; // 170.1 points
        
        $pdf->setPaper([0, 0, $width, $height], 'landscape');
        $pdf->setOption('margin-top', 5);
        $pdf->setOption('margin-right', 5);
        $pdf->setOption('margin-bottom', 5);
        $pdf->setOption('margin-left', 5);

        // Return the PDF for download or inline display
        return $pdf->stream('etiket-' . $visitation->id . '.pdf');
    }

    public function copyFromHistory(Request $request)
    {
        return $this->copyResepFromHistory($request, ResepDokter::class);
    }

    public function copyFromHistoryFarmasi(Request $request)
    {
        return $this->copyResepFromHistory($request, ResepFarmasi::class);
    }

    /**
     * Copy a past visit's resep (dokter or farmasi) into the current visit's resep dokter / farmasi, next to
     * what is already there: non racikan rows are added, every racikan becomes a new racikan (next free number).
     * Skips obat that are nonaktif / deleted now (no price) or that the patient is allergic to, and says which.
     *
     * Obat (non racikan) or racikan (same isi) the current resep already has: without on_duplicate the answer is
     * status "confirm" with their names and nothing is written; on_duplicate=skip leaves them out, include copies them too.
     * The created rows come back ("added") so the page can show them without reloading.
     *
     * @param class-string<\Illuminate\Database\Eloquent\Model> $targetModel ResepDokter or ResepFarmasi
     * @param string[]|null $hanyaIds copy only these rows of the source resep
     */
    private function copyResepFromHistory(Request $request, string $targetModel, ?array $hanyaIds = null)
    {
        $validated = $request->validate([
            'source_visitation_id' => 'required',
            'target_visitation_id' => 'required',
            'source_type' => 'required|in:dokter,farmasi',
            'on_duplicate' => 'nullable|in:skip,include',
        ]);

        $targetVisitationId = $validated['target_visitation_id'];
        if ($resp = $this->guardInvoiceNotLocked($targetVisitationId)) return $resp;

        $sourceModel = $validated['source_type'] === 'dokter' ? ResepDokter::class : ResepFarmasi::class;
        $sourceReseps = $sourceModel::where('visitation_id', $validated['source_visitation_id'])
            ->when($hanyaIds !== null, fn ($q) => $q->whereIn('id', $hanyaIds))->get();
        if ($sourceReseps->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada resep yang ditemukan untuk disalin.'
            ]);
        }

        $obatIds = $sourceReseps->pluck('obat_id')->unique()->all();
        $obats = Obat::whereIn('id', $obatIds)->get()->keyBy('id'); // active only (global scope)
        $allergic = $this->allergicObats($targetVisitationId, $obatIds);
        $namaObat = Obat::withInactive()->whereIn('id', $obatIds)->pluck('nama', 'id');
        $toFarmasi = $targetModel === ResepFarmasi::class;

        // What can be copied at all (active, not allergic), per non racikan row / per racikan
        $skipped = [];
        $copyable = function ($resep) use ($obats, $allergic, $namaObat, &$skipped) {
            $obat = $obats->get($resep->obat_id);
            if ($obat && !isset($allergic[$resep->obat_id])) {
                return true;
            }
            $skipped[] = ($namaObat[$resep->obat_id] ?? 'Obat dihapus') . ($obat ? ' (alergi pasien)' : ' (nonaktif)');
            return false;
        };
        $nonRacikans = $sourceReseps->whereNull('racikan_ke')->filter($copyable)->values();
        $racikans = $sourceReseps->whereNotNull('racikan_ke')->groupBy('racikan_ke')
            ->map(fn ($items) => $items->filter($copyable)->values())
            ->filter(fn ($items) => $items->isNotEmpty());

        // Already in the current resep: same obat (non racikan) / same isi (racikan)
        $existing = $targetModel::where('visitation_id', $targetVisitationId)->get(['obat_id', 'dosis', 'racikan_ke']);
        $existingObat = $existing->whereNull('racikan_ke')->pluck('obat_id')->map(fn ($id) => (string) $id)->all();
        $existingIsi = $existing->whereNotNull('racikan_ke')->groupBy('racikan_ke')
            ->map(fn ($items) => PaketRacikan::compositionKey($items))->values()->all();
        $dupNonRacikan = $nonRacikans->filter(fn ($r) => in_array((string) $r->obat_id, $existingObat, true));
        $dupRacikan = $racikans->filter(fn ($items) => in_array(PaketRacikan::compositionKey($items), $existingIsi, true));

        if (($dupNonRacikan->isNotEmpty() || $dupRacikan->isNotEmpty()) && empty($validated['on_duplicate'])) {
            $racikanNames = PaketRacikan::racikanNameResolver();
            return response()->json([
                'status' => 'confirm',
                'message' => 'Sebagian obat sudah ada di resep saat ini.',
                // toBase: names, not models (an empty Eloquent collection would stay one and break unique())
                'duplicates' => $dupNonRacikan->toBase()->map(fn ($r) => $namaObat[$r->obat_id] ?? 'Obat')
                    ->concat($dupRacikan->map(fn ($items) => 'Racikan: ' . ($racikanNames($items) ?: $items->map(fn ($r) => $namaObat[$r->obat_id] ?? 'Obat')->implode(' + '))))
                    ->unique()->values(),
                'new_count' => ($nonRacikans->count() - $dupNonRacikan->count()) + ($racikans->count() - $dupRacikan->count()),
            ]);
        }
        if (($validated['on_duplicate'] ?? null) === 'skip') {
            $dupIds = $dupNonRacikan->pluck('id')->all();
            $nonRacikans = $nonRacikans->reject(fn ($r) => in_array($r->id, $dupIds, true));
            $racikans = $racikans->diffKeys($dupRacikan);
        }

        $skippedText = $skipped ? ' Tidak disalin: ' . implode(', ', array_unique($skipped)) . '.' : '';
        if ($nonRacikans->isEmpty() && $racikans->isEmpty()) {
            return response()->json([
                'status' => 'info',
                'message' => ($dupNonRacikan->isNotEmpty() || $dupRacikan->isNotEmpty() ? 'Semua obat dari resep ini sudah ada di resep saat ini.' : 'Tidak ada obat yang bisa disalin.') . $skippedText,
            ]);
        }

        $makeRow = function ($resep, $racikanKe) use ($obats, $toFarmasi, $targetVisitationId) {
            $obat = $obats->get($resep->obat_id);
            $row = [
                'visitation_id' => $targetVisitationId,
                'obat_id' => $resep->obat_id,
                'jumlah' => $resep->jumlah,
                'dosis' => $resep->dosis,
                'bungkus' => $resep->bungkus,
                'racikan_ke' => $racikanKe,
                'paket_racikan_id' => $racikanKe ? $resep->paket_racikan_id : null,
                'paket_racikan_nama' => $racikanKe ? $resep->paket_racikan_nama : null,
                'aturan_pakai' => $resep->aturan_pakai,
                'wadah_id' => $resep->wadah_id,
                'created_at' => now(),
                'user_id' => Auth::id(),
            ];
            if ($toFarmasi) {
                // racikan dosis carries the satuan on the farmasi side ("500 mg"); non racikan has no dosis
                if ($racikanKe && $resep->dosis !== null && $obat->satuan && !str_contains((string) $resep->dosis, $obat->satuan)) {
                    $row['dosis'] = $resep->dosis . ' ' . $obat->satuan;
                }
                // same pricing as copyFromDokter: racikan prorated by dosis, non racikan the harga jual
                $row['harga'] = $racikanKe ? ResepFarmasi::hargaRacikan($obat, $resep->dosis) : (float) $obat->harga_nonfornas;
                $row['diskon'] = 0;
                $row['total'] = $row['harga'] * ($resep->jumlah ?? 1);
            }
            return $row;
        };

        [$createdIds, $newRacikanKes] = DB::transaction(function () use ($nonRacikans, $racikans, $makeRow, $targetModel, $targetVisitationId) {
            $createdIds = [];
            $create = function (array $row) use ($targetModel, &$createdIds) {
                do {
                    $row['id'] = now()->format('YmdHis') . strtoupper(Str::random(7));
                } while ($targetModel::where('id', $row['id'])->exists());
                $targetModel::create($row);
                $createdIds[] = $row['id'];
            };

            foreach ($nonRacikans as $resep) {
                $create($makeRow($resep, null));
            }
            $newRacikanKes = [];
            foreach ($racikans as $items) {
                // a new racikan next to the ones already in the resep
                $ke = PaketRacikan::freeRacikanKe($targetModel, $targetVisitationId);
                foreach ($items as $resep) {
                    $create($makeRow($resep, $ke));
                }
                // keeps the paket name only while the isi is still the whole paket (a component may have been skipped)
                PaketRacikan::syncRacikanLink($targetModel, $targetVisitationId, $ke);
                $newRacikanKes[] = $ke;
            }

            return [$createdIds, $newRacikanKes];
        });

        $count = count($createdIds);
        if (!$toFarmasi) {
            $this->setelahResepDokterBerubah($targetVisitationId, 'Ditambah', ResepDokter::whereIn('id', $createdIds)->pluck('obat_id')->all(), true);
        }

        return response()->json([
            'status' => 'success',
            'message' => "{$count} obat disalin ke " . ($toFarmasi ? 'resep farmasi' : 'resep dokter') . '.' . $skippedText,
            'skipped' => array_values(array_unique($skipped)),
            'perlu_submit' => $toFarmasi && $this->perluSubmitUlang($targetVisitationId),
            'added' => $this->copiedResepPayload($targetModel, $targetVisitationId, $createdIds, $newRacikanKes),
        ]);
    }

    /** Rows just copied, shaped for the e-resep pages to render (obat info + stok of the resep gudang). */
    private function copiedResepPayload(string $targetModel, $visitationId, array $ids, array $racikanKes): array
    {
        $rows = $targetModel::with(['obat' => fn ($q) => $q->withInactive(), 'wadah'])->whereIn('id', $ids)->get();
        $gudangId = \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');
        $stok = $gudangId
            ? \App\Models\ERM\ObatStokGudang::where('gudang_id', $gudangId)->whereIn('obat_id', $rows->pluck('obat_id')->unique()->all())
                ->groupBy('obat_id')->selectRaw('obat_id, SUM(stok) as stok_sum')->pluck('stok_sum', 'obat_id')
            : collect();

        $item = fn ($r) => [
            'id' => $r->id,
            'obat_id' => $r->obat_id,
            'obat_nama' => $r->obat->nama ?? '-',
            'obat_dosis' => $r->obat->dosis ?? '',
            'harga_nonfornas' => (float) ($r->obat->harga_nonfornas ?? 0),
            'stok_gudang' => (int) ($stok[$r->obat_id] ?? 0),
            'jumlah' => $r->jumlah,
            'dosis' => $r->dosis,
            'aturan_pakai' => $r->aturan_pakai,
            'harga' => $r->harga ?? null,
            'diskon' => $r->diskon ?? 0,
        ];

        return [
            'non_racikan' => $rows->whereNull('racikan_ke')->map($item)->values(),
            'racikans' => collect($racikanKes)->map(function ($ke) use ($rows, $item, $targetModel, $visitationId) {
                $items = $rows->where('racikan_ke', $ke);
                $first = $items->first();
                return [
                    'racikan_ke' => $ke,
                    'nama' => $this->racikanNama($targetModel, $visitationId, $ke),
                    'wadah_id' => $first->wadah_id,
                    'wadah_nama' => $first->wadah->nama ?? '',
                    'bungkus' => $first->bungkus,
                    'aturan_pakai' => $first->aturan_pakai,
                    'items' => $items->map($item)->values(),
                ];
            })->values(),
        ];
    }

    /** [obat_id => nama] of the given obat that contain a zat aktif the visit's patient is allergic to. */
    private function allergicObats($visitationId, array $obatIds): array
    {
        $pasienId = $visitationId ? Visitation::whereKey($visitationId)->value('pasien_id') : null;
        if (!$pasienId || empty($obatIds)) {
            return [];
        }
        $zatAlergi = DB::table('erm_alergi')->where('pasien_id', $pasienId)->whereNotNull('zataktif_id')->pluck('zataktif_id');
        if ($zatAlergi->isEmpty()) {
            return [];
        }
        $ids = DB::table('erm_kandungan_obat')->whereIn('obat_id', $obatIds)->whereIn('zataktif_id', $zatAlergi)->pluck('obat_id')->unique()->all();

        return empty($ids) ? [] : Obat::withInactive()->whereIn('id', $ids)->pluck('nama', 'id')->all();
    }

    /** 422 when a paket holds obat the patient is allergic to (the obat search hides those, a paket must not slip them in). */
    private function paketAllergyBlock(PaketRacikan $paket, $visitationId)
    {
        $allergic = $this->allergicObats($visitationId, $paket->details->pluck('obat_id')->all());
        if (empty($allergic)) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => "Paket racikan '{$paket->nama_paket}' tidak bisa dipakai: pasien alergi terhadap kandungan " . implode(', ', $allergic) . '.',
        ], 422);
    }

    // PAKET RACIKAN METHODS
    public function getPaketRacikanList(\Illuminate\Http\Request $request)
    {
        $q = trim($request->input('q', ''));
        $paketRacikans = PaketRacikan::with(['details.obat', 'wadah'])
            ->where('is_active', true)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama_paket', 'like', "%$q%")
                        ->orWhereHas('details.obat', function ($obatQ) use ($q) {
                            $obatQ->where('nama', 'like', "%$q%");
                        });
                });
            })
            ->orderBy('nama_paket')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $paketRacikans
        ]);
    }

    public function copyFromPaketRacikan(Request $request)
    {
        $validated = $request->validate([
            'paket_racikan_id' => 'required|exists:erm_paket_racikan,id',
            'visitation_id' => 'required',
            'bungkus' => 'required|integer|min:1',
            'aturan_pakai' => 'required|string|max:191',
        ]);

        if ($resp = $this->guardInvoiceNotLocked($validated['visitation_id'] ?? null)) {
            return $resp;
        }

        $paketRacikan = PaketRacikan::with(['details.obat', 'wadah'])
            ->findOrFail($validated['paket_racikan_id']);
        if ($resp = $this->paketNotApplicable($paketRacikan) ?? $this->paketAllergyBlock($paketRacikan, $validated['visitation_id'])) {
            return $resp;
        }

        $visitationId = $validated['visitation_id'];
        $bungkus = $validated['bungkus'];
        $aturanPakai = $validated['aturan_pakai'];

        $newRacikanKe = DB::transaction(function () use ($paketRacikan, $visitationId, $bungkus, $aturanPakai) {
            // Lock sequence allocation so concurrent racikan creates do not reuse the same racikan_ke.
            $newRacikanKe = PaketRacikan::freeRacikanKe(ResepDokter::class, $visitationId);

            foreach ($paketRacikan->details as $detail) {
                do {
                    $customId = now()->format('YmdHis') . strtoupper(Str::random(7));
                } while (ResepDokter::where('id', $customId)->exists());

                ResepDokter::create([
                    'id' => $customId,
                    'visitation_id' => $visitationId,
                    'obat_id' => $detail->obat_id,
                    'jumlah' => 1,
                    'aturan_pakai' => $aturanPakai, // Gunakan aturan pakai dari modal
                    'racikan_ke' => $newRacikanKe,
                    'paket_racikan_id' => $paketRacikan->id,
                    'paket_racikan_nama' => $paketRacikan->nama_paket,
                    'wadah_id' => $paketRacikan->wadah_id,
                    'bungkus' => $bungkus, // Gunakan bungkus dari modal
                    'dosis' => $detail->dosis,
                    'user_id' => Auth::id(),
                    'created_at' => now(),
                ]);
            }

            return $newRacikanKe;
        });
        $this->setelahResepDokterBerubah($visitationId, 'Racikan ditambah', $paketRacikan->details->pluck('obat_id')->all(), true);

        // Return created rows with stok_gudang so client can display correct stock immediately
        $gudangId = \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');
        $createdRows = ResepDokter::with('obat')
            ->where('visitation_id', $visitationId)
            ->where('racikan_ke', $newRacikanKe)
            ->get()
            ->map(function ($r) use ($gudangId) {
                $stokGudang = ($gudangId && $r->obat) ? $r->obat->getStokByGudang($gudangId) : 0;
                return [
                    'id' => $r->id,
                    'obat_id' => $r->obat_id,
                    'dosis' => $r->dosis,
                    'jumlah' => $r->jumlah ?? 1,
                    'obat_nama' => $r->obat->nama ?? '',
                    'stok_gudang' => (int) $stokGudang,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => "Paket racikan '{$paketRacikan->nama_paket}' berhasil ditambahkan dengan {$bungkus} bungkus.",
            'racikan_ke' => $newRacikanKe,
            'obats' => $createdRows,
        ]);
    }

    /**
     * 422 response when a paket cannot be applied to a resep: it is nonaktif, or holds obat that are
     * nonaktif/deleted in Master Obat (they would be added without a price). Null when it can be applied.
     */
    private function paketNotApplicable(PaketRacikan $paket)
    {
        if (!$paket->is_active) {
            return response()->json(['success' => false, 'message' => "Paket racikan '{$paket->nama_paket}' sedang nonaktif."], 422);
        }
        // details.obat is loaded with the active-only scope, so a missing obat is nonaktif or deleted
        $missing = $paket->details->filter(fn ($d) => !$d->obat);
        if ($missing->isNotEmpty()) {
            $names = Obat::withInactive()->whereIn('id', $missing->pluck('obat_id'))->pluck('nama')->implode(', ') ?: 'obat yang sudah dihapus';

            return response()->json([
                'success' => false,
                'message' => "Paket racikan '{$paket->nama_paket}' berisi obat nonaktif ({$names}). Perbarui paket di Master Data > Paket Racikan.",
            ], 422);
        }

        return null;
    }

    // New: copy paket racikan into resep farmasi (used by Farmasi page)
    public function copyFromPaketRacikanToFarmasi(Request $request)
    {
        $validated = $request->validate([
            'paket_racikan_id' => 'required|exists:erm_paket_racikan,id',
            'visitation_id' => 'required',
            'bungkus' => 'required|integer|min:1',
            'aturan_pakai' => 'required|string|max:191',
        ]);

        if ($resp = $this->guardInvoiceNotLocked($validated['visitation_id'] ?? null)) {
            return $resp;
        }

        $paketRacikan = PaketRacikan::with(['details.obat', 'wadah'])
            ->findOrFail($validated['paket_racikan_id']);
        if ($resp = $this->paketNotApplicable($paketRacikan) ?? $this->paketAllergyBlock($paketRacikan, $validated['visitation_id'])) {
            return $resp;
        }

        $visitationId = $validated['visitation_id'];
        $bungkus = $validated['bungkus'];
        $aturanPakai = $validated['aturan_pakai'];

        [$newRacikanKe, $createdRows] = DB::transaction(function () use ($paketRacikan, $visitationId, $bungkus, $aturanPakai) {
            // Lock sequence allocation so concurrent racikan creates do not reuse the same racikan_ke.
            $newRacikanKe = PaketRacikan::freeRacikanKe(ResepFarmasi::class, $visitationId);

            foreach ($paketRacikan->details as $detail) {
                do {
                    $customId = now()->format('YmdHis') . strtoupper(Str::random(7));
                } while (ResepFarmasi::where('id', $customId)->exists());

                $harga = ResepFarmasi::hargaRacikan($detail->obat, $detail->dosis);

                ResepFarmasi::create([
                    'id' => $customId,
                    'visitation_id' => $visitationId,
                    'obat_id' => $detail->obat_id,
                    'jumlah' => 1,
                    'diskon' => 0,
                    'aturan_pakai' => $aturanPakai,
                    'racikan_ke' => $newRacikanKe,
                    'paket_racikan_id' => $paketRacikan->id,
                    'paket_racikan_nama' => $paketRacikan->nama_paket,
                    'wadah_id' => $paketRacikan->wadah_id,
                    'bungkus' => $bungkus,
                    'dosis' => $detail->dosis,
                    'harga' => $harga,
                    'user_id' => Auth::id(),
                    'created_at' => now(),
                ]);
            }

            $gudangId = \App\Models\ERM\GudangMapping::getDefaultGudangId('resep');
            $createdRows = ResepFarmasi::with('obat')
                ->where('visitation_id', $visitationId)
                ->where('racikan_ke', $newRacikanKe)
                ->get()
                ->map(function ($r) use ($gudangId) {
                    $stokGudang = ($gudangId && $r->obat) ? $r->obat->getStokByGudang($gudangId) : 0;
                    return [
                        'id' => $r->id,
                        'obat_id' => $r->obat_id,
                        'dosis' => $r->dosis,
                        'jumlah' => $r->jumlah ?? 1,
                        'obat_nama' => $r->obat->nama ?? '',
                        'stok_gudang' => (int) $stokGudang,
                    ];
                })
                ->values();

            return [$newRacikanKe, $createdRows];
        });

        return response()->json([
            'success' => true,
            'message' => "Paket racikan '{$paketRacikan->nama_paket}' berhasil diterapkan ke Farmasi dengan {$bungkus} bungkus.",
            'perlu_submit' => $this->perluSubmitUlang($visitationId),
            'racikan_ke' => $newRacikanKe,
            'obats' => $createdRows,
        ]);
    }

    /**
     * Paket racikan saved from the e-resep modal: same rules as Master Data > Paket Racikan (active obat only,
     * numeric dosis, no obat twice, unique isi, one transaction), so both screens store the same kind of paket.
     */
    public function storePaketRacikan(Request $request)
    {
        return app(PaketRacikanController::class)->store($this->paketModalRequest($request));
    }

    public function updatePaketRacikan(Request $request, $id)
    {
        $paket = PaketRacikan::findOrFail($id);

        return app(PaketRacikanController::class)->update($this->paketModalRequest($request, $paket), $paket->id);
    }

    /** The modal sends dosis as typed ("500 mg") and the farmasi modal no deskripsi: adapt to the master's rules. */
    private function paketModalRequest(Request $request, ?PaketRacikan $paket = null): Request
    {
        $obats = collect($request->input('obats', []))->map(fn ($o) => [
            'obat_id' => $o['obat_id'] ?? null,
            'dosis' => PaketRacikanDetail::normalizeDosis($o['dosis'] ?? ''),
        ])->values()->all();
        $request->merge(['obats' => $obats]);
        if ($paket && !$request->has('deskripsi')) {
            $request->merge(['deskripsi' => $paket->deskripsi]);
        }

        return $request;
    }

    public function deletePaketRacikan($id)
    {
        $paketRacikan = PaketRacikan::findOrFail($id);
        $paketRacikan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Paket racikan berhasil dihapus.'
        ]);
    }

    // ETIKET BIRU METHODS
    
    /**
     * Get obat list for current visitation (for Etiket Biru modal)
     */
    public function getVisitationObat($visitationId)
    {
        try {
            $resepFarmasi = ResepFarmasi::with($this->denganObat())
                ->where('visitation_id', $visitationId)
                ->get();

            // stored paket of the racikan, or the paket with exactly this isi (ResepFarmasi::paket_racikan_name)
            $resolvePaketName = fn ($racikanGroup) => $racikanGroup->first()->paket_racikan_name ?? null;

            $nonRacikan = $resepFarmasi
                ->filter(function ($resep) {
                    return empty($resep->racikan_ke);
                })
                ->unique('obat_id')
                ->map(function ($resep) {
                    return [
                        'obat_id' => $resep->obat_id,
                        'obat_nama' => $resep->obat->nama ?? 'Unknown',
                        'racikan_ke' => null,
                        'dosis' => $resep->dosis,
                        'aturan_pakai' => $resep->aturan_pakai,
                        'paket_racikan_name' => null,
                    ];
                });

            $racikan = $resepFarmasi
                ->filter(function ($resep) {
                    return !empty($resep->racikan_ke);
                })
                ->groupBy('racikan_ke')
                ->flatMap(function ($racikanGroup) use ($resolvePaketName) {
                    $paketName = $resolvePaketName($racikanGroup);

                    return $racikanGroup->map(function ($resep) use ($paketName) {
                        return [
                            'obat_id' => $resep->obat_id,
                            'obat_nama' => $resep->obat->nama ?? 'Unknown',
                            'racikan_ke' => $resep->racikan_ke,
                            'dosis' => $resep->dosis,
                            'aturan_pakai' => $resep->aturan_pakai,
                            'paket_racikan_name' => $paketName,
                        ];
                    });
                });

            $result = $nonRacikan->concat($racikan)->values()->map(function ($resep) {
                return [
                    'obat_id' => $resep['obat_id'],
                    'obat_nama' => $resep['obat_nama'],
                    'racikan_ke' => $resep['racikan_ke'],
                    'dosis' => $resep['dosis'],
                    'aturan_pakai' => $resep['aturan_pakai'],
                    'paket_racikan_name' => $resep['paket_racikan_name'],
                ];
            });

            return response()->json($result->all());
        } catch (\Exception $e) {
            Log::error('Error getting visitation obat: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    /**
     * Print Etiket Biru PDF
     */
    public function printEtiketBiru(Request $request)
    {
        try {
            // Accept either a single obat_id OR a racikan_ke (group) selection
            $validated = $request->validate([
                'visitation_id' => 'required|string',
                'obat_id' => 'nullable|integer',
                'racikan_ke' => 'nullable|integer',
                'label_name' => 'nullable|string|max:191',
                'expire_date' => 'required|date',
                'pagi' => 'nullable|in:0,1',
                'siang' => 'nullable|in:0,1',
                'sore' => 'nullable|in:0,1',
                'malam' => 'nullable|in:0,1',
            ]);

            // Ensure at least one of obat_id or racikan_ke is provided
            if (empty($validated['obat_id']) && empty($validated['racikan_ke'])) {
                return response()->json(['success' => false, 'message' => 'Pilih obat atau racikan.'], 422);
            }

            $visitation = Visitation::with(['pasien', 'dokter.user'])->findOrFail($validated['visitation_id']);

            $obat = null;
            $resepFarmasi = null;
            // If racikan_ke is provided, fetch the first item of that racikan to use as context,
            // and create a synthetic obat name like "Racikan 1" to show on the label.
            if (!empty($validated['racikan_ke'])) {
                $racikanKe = $validated['racikan_ke'];
                // Get all items in the racikan group (may be used by the view if needed)
                $resepGroup = ResepFarmasi::where('visitation_id', $validated['visitation_id'])
                    ->where('racikan_ke', $racikanKe)
                    ->with('obat')
                    ->get();

                // Use a synthetic obat object for naming purposes
                $obat = (object) ['nama' => 'Racikan ' . $racikanKe];
                // Provide first resep item for dosis/aturan lookup if needed
                $resepFarmasi = $resepGroup->first();
            } else {
                // Single obat selected
                $obat = Obat::withInactive()->findOrFail($validated['obat_id']);
                // Get the resep details for this obat in this visitation
                $resepFarmasi = ResepFarmasi::where('visitation_id', $validated['visitation_id'])
                    ->where('obat_id', $validated['obat_id'])
                    ->first();
            }

            $data = [
                'pasien' => $visitation->pasien,
                'obat' => $obat,
                'expire_date' => Carbon::parse($validated['expire_date']),
                'resep' => $resepFarmasi,
                'visitation' => $visitation,
                'print_date' => now()->format('d/m/Y')
            ];
            // If a custom label was provided, pass it to the view
            $data['label_name'] = $validated['label_name'] ?? null;
            // Include checkbox flags (convert to boolean)
            $data['pagi'] = isset($validated['pagi']) && $validated['pagi'] == 1;
            $data['siang'] = isset($validated['siang']) && $validated['siang'] == 1;
            $data['sore'] = isset($validated['sore']) && $validated['sore'] == 1;
            $data['malam'] = isset($validated['malam']) && $validated['malam'] == 1;

            $html = view('erm.eresep.farmasi.etiket-biru-print', $data)->render();

            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
            ]);
            $mpdf->SetAutoPageBreak(false);
            $mpdf->WriteHTML($html);
            // Output inline PDF
            // Ensure filename is safe and readable even for racikan groups
            // Prefer explicit label_name if provided, otherwise use obat->nama
            $filenameLabel = $data['label_name'] ?? ($obat->nama ?? 'etiket');
            $labelName = preg_replace('/[^A-Za-z0-9\-\_ ]/', '', $filenameLabel);
            // As a string ('S'): 'I' writes the PDF straight to the output itself, outside the response
            $fileName = preg_replace('/[^A-Za-z0-9\-\_ ]/', '', 'etiket-biru-' . $visitation->pasien->nama . '-' . $labelName) . '.pdf';
            return response($mpdf->Output('', 'S'), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $fileName . '"',
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error printing Etiket Biru: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mencetak Etiket Biru: ' . $e->getMessage()
            ], 500);
        }
    }
}
