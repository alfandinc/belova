<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Models\HRD\Employee;
use App\Models\HRD\EmployeeSchedule;
use App\Models\HRD\PengajuanLembur;
use Illuminate\Http\Request;
use App\Models\ERM\StokOpname;
use App\Models\ERM\StokOpnameItem;
use App\Models\ERM\StokOpnameTemuan;
use App\Models\ERM\Gudang;
use App\Models\ERM\Obat;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\StokOpnameTemplateExport;
use App\Services\ERM\StokOpnameExcelMatcher;
use App\Exports\StokOpnameResultsExport;
use App\Exports\StokOpnameTemuanExport;

class StokOpnameController extends Controller
{
    public const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * Uncounted items of the opname with no stok at all: 0 at Generate and still 0 now (stok that came in
     * since then has to be counted, not filled with 0).
     */
    private function itemStokNol(StokOpname $stokOpname)
    {
        return DB::table('erm_stok_opname_items as i')
            ->where('i.stok_opname_id', $stokOpname->id)
            ->whereNull('i.stok_fisik')
            ->whereRaw('ABS(i.stok_sistem) < 0.000001')
            ->whereNotExists(function ($q) use ($stokOpname) {
                $q->select(DB::raw(1))->from('erm_obat_stok_gudang as g')
                    ->whereColumn('g.obat_id', 'i.obat_id')
                    ->where('g.gudang_id', $stokOpname->gudang_id)
                    ->whereNull('g.deleted_at')
                    ->where('g.stok', '<>', 0);
            });
    }

    /**
     * Current stok of an opname item in the opname gudang: [total, per-batch snapshot].
     */
    private function stokSekarang(int $gudangId, int $obatId, ?int $batchId = null): array
    {
        $batches = DB::table('erm_obat_stok_gudang')
            ->where('obat_id', $obatId)
            ->where('gudang_id', $gudangId)
            ->when($batchId, fn ($q) => $q->where('id', $batchId))
            ->whereNull('deleted_at')
            ->orderBy('batch')
            ->get();

        return [
            round((float) $batches->sum('stok'), 2),
            $batches->map(fn ($b) => [
                'id' => $b->id,
                'batch' => $b->batch,
                'stok' => (float) $b->stok,
                'expiration_date' => $b->expiration_date,
            ])->values()->toArray(),
        ];
    }

    /**
     * Same as stokSekarang() for many obat in one query: obat id => [total, snapshot].
     */
    private function stokSekarangBanyak(int $gudangId, array $obatIds): array
    {
        return DB::table('erm_obat_stok_gudang')
            ->where('gudang_id', $gudangId)
            ->whereIn('obat_id', $obatIds)
            ->whereNull('deleted_at')
            ->orderBy('batch')
            ->get(['id', 'obat_id', 'batch', 'stok', 'expiration_date'])
            ->groupBy('obat_id')
            ->map(fn ($batches) => [
                round((float) $batches->sum('stok'), 2),
                $batches->map(fn ($b) => [
                    'id' => $b->id,
                    'batch' => $b->batch,
                    'stok' => (float) $b->stok,
                    'expiration_date' => $b->expiration_date,
                ])->values()->all(),
            ])
            ->all();
    }

    /**
     * Preview for "Isi 0": the uncounted items with stok sistem 0 that would be filled.
     */
    public function isiNolStokSistemNolPreview($id)
    {
        $stokOpname = StokOpname::findOrFail($id);
        $rows = $this->itemStokNol($stokOpname)
            ->leftJoin('erm_obat as o', 'i.obat_id', '=', 'o.id')
            ->orderBy('o.nama')
            ->select('o.nama', 'o.status_aktif', DB::raw("COALESCE(NULLIF(o.satuan_stok, ''), o.satuan) as satuan"))
            ->get();

        return response()->json([
            'success' => true,
            'jumlah' => $rows->count(),
            'data' => $rows->map(fn ($r) => [
                'nama' => $r->nama ?? '-',
                'satuan' => $r->satuan,
                'nonaktif' => (int) $r->status_aktif === 0,
            ])->values(),
        ]);
    }

    /**
     * Fill stok fisik 0 on those items, so "Belum Dihitung" only lists obat that still have stok.
     * Stok does not change (0 -> 0).
     */
    public function isiNolStokSistemNol(Request $request, $id)
    {
        $stokOpname = StokOpname::findOrFail($id);
        if ($blocked = $this->tolakJikaSudahDiterapkan($stokOpname)) {
            return $blocked;
        }
        $query = $this->itemStokNol($stokOpname);
        // Apply only what the preview showed; if someone filled items meanwhile, ask to look again
        if ($request->filled('jumlah') && (int) $request->input('jumlah') !== (clone $query)->count()) {
            return response()->json([
                'success' => false,
                'message' => 'Daftar obat berubah sejak preview dibuka. Klik Isi 0 lagi untuk melihat daftar terbaru.',
            ], 409);
        }
        // No temuan can exist on an uncounted item, so selisih = 0 - 0 = 0
        $jumlah = $query->update([
            'i.stok_fisik' => 0, 'i.selisih' => 0, 'i.dihitung_oleh' => Auth::id(), 'i.dihitung_at' => now(), 'i.updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'jumlah' => $jumlah,
            'message' => $jumlah . ' obat dengan stok sistem 0 diisi stok fisik 0.',
        ]);
    }
    /**
     * Save one stok fisik. The stok sistem of the item is taken again at this moment, so a sale before the count
     * is already in it and a sale after the count stays a sale: Submit applies fisik - sistem on top of the
     * stok at that time and both cases come out right.
     *
     * Changing an item that was counted before while its stok moved since then is ambiguous (recount or typing
     * mistake), so the server asks: 409 perlu_pilihan, answered with cara = hitung_ulang | koreksi.
     */
    public function updateStokFisik(Request $request, $itemId)
    {
        // Empty = back to "belum dihitung" (NULL); 0 must be typed on purpose
        $request->validate([
            'stok_fisik' => 'nullable|numeric|min:0|max:99999999',
            'sebelumnya' => 'nullable|numeric',
            'timpa' => 'nullable|boolean',
            'tambah' => 'nullable|boolean',
            'cara' => 'nullable|in:hitung_ulang,koreksi',
        ], [
            'stok_fisik.numeric' => 'Stok fisik harus berupa angka.',
            'stok_fisik.min' => 'Stok fisik tidak boleh negatif.',
            'stok_fisik.max' => 'Stok fisik terlalu besar.',
        ]);

        // Read before the transaction: its first plain read would freeze what the transaction can see, and after
        // waiting for the lock below it would miss a Submit that just finished
        $opnameId = StokOpnameItem::findOrFail($itemId)->stok_opname_id;

        return DB::transaction(function () use ($request, $itemId, $opnameId) {
            // Same lock as Submit: a count can never slip in while the opname is being applied
            $stokOpname = StokOpname::lockForUpdate()->findOrFail($opnameId);
            if ($blocked = $this->tolakJikaSudahDiterapkan($stokOpname)) {
                return $blocked;
            }
            $item = StokOpnameItem::lockForUpdate()->findOrFail($itemId);
            $lama = $item->stok_fisik === null ? null : (float) $item->stok_fisik;
            $baru = $request->filled('stok_fisik') ? round((float) $request->input('stok_fisik'), 2) : null;

            // Counted by somebody else, or changed after this page loaded the row: always ask. The same number may
            // also be a second place where the obat is kept. The answer comes back as tambah or timpa, with the
            // number the user saw (sebelumnya)
            $dilihat = $request->filled('sebelumnya') ? round((float) $request->input('sebelumnya'), 2) : null;
            $orangLain = $item->dihitung_oleh !== null && (int) $item->dihitung_oleh !== (int) Auth::id();
            $berubah = $request->has('sebelumnya') && $lama !== $dilihat;
            $tambah = $request->boolean('tambah') && $lama !== null && $baru !== null;
            $dijawab = $request->boolean('timpa') || $tambah;
            $sekarang = null;
            if ($lama !== null && ($orangLain || $berubah || $tambah)) {
                [$sekarang] = $this->stokSekarang((int) $stokOpname->gudang_id, (int) $item->obat_id, $item->batch_id);
            }
            if ($lama !== null && (
                ($berubah ? ($dijawab || $orangLain || $lama !== $baru) : ($orangLain && !$dijawab))
                || ($tambah && abs($sekarang - (float) $item->stok_sistem) >= 0.01)
            )) {
                return response()->json([
                    'success' => false,
                    'sudah_diisi' => $lama,
                    'pengisi' => $this->pengisi($item),
                    // Two counts can only be added up while the stok did not move between them
                    'bisa_tambah' => $baru !== null && abs($sekarang - (float) $item->stok_sistem) < 0.01,
                ], 409);
            }
            if ($tambah) {
                $baru = round($lama + $baru, 2);
            }

            if ($baru !== null) {
                [$sekarang, $snapshot] = $this->stokSekarang((int) $stokOpname->gudang_id, (int) $item->obat_id, $item->batch_id);
                $sistem = (float) $item->stok_sistem;
                if (abs($sekarang - $sistem) >= 0.01) {
                    if ($lama !== null && !$request->filled('cara')) {
                        return response()->json([
                            'success' => false,
                            'perlu_pilihan' => true,
                            'stok_sistem' => $sistem,
                            'stok_sekarang' => $sekarang,
                            'message' => 'Ada transaksi sejak obat ini dihitung: stok sistem ' . $this->formatStockNumber($sistem)
                                . ' menjadi ' . $this->formatStockNumber($sekarang) . '.',
                        ], 409);
                    }
                    if ($lama === null || $request->input('cara') === 'hitung_ulang') {
                        $item->stok_sistem = $sekarang;
                        $item->batch_snapshot = $snapshot;
                    }
                }
            }
            $item->stok_fisik = $baru;
            // selisih includes the item's temuan, same as everywhere else
            $selisih = $baru === null ? null : $baru - (float) $item->stok_sistem + StokOpnameTemuan::netForItem($item->id);
            $item->selisih = $selisih;
            $item->dihitung_oleh = $baru === null ? null : Auth::id();
            $item->dihitung_at = $baru === null ? null : now();
            $item->save();

            return response()->json([
                'success' => true,
                'stok_fisik' => $baru,
                'stok_sistem' => (float) $item->stok_sistem,
                'selisih' => $selisih === null ? null : round($selisih, 4),
            ] + $this->pengisi($item));
        });
    }

    /**
     * Who counted the item and when, as the page shows it.
     */
    private function pengisi(StokOpnameItem $item): array
    {
        return [
            'dihitung_oleh' => $item->dihitung_oleh,
            'dihitung_nama' => $item->dihitung_oleh ? \App\Models\User::whereKey($item->dihitung_oleh)->value('name') : null,
            'dihitung_at' => $item->dihitung_at ? $item->dihitung_at->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * Get temuan history for a specific stok opname item
     */
    public function getTemuanHistory($itemId)
    {
        try {
            $item = StokOpnameItem::with(['obat', 'stokOpname.gudang'])->findOrFail($itemId);
            
            // Get temuan records from kartu stok
            $temuanHistory = \App\Models\ERM\KartuStok::where('obat_id', $item->obat_id)
                ->where('gudang_id', $item->stokOpname->gudang_id)
                ->where('ref_type', 'temuan_stok_opname')
                ->where('ref_id', $item->stok_opname_id)
                // An aggregated item is processed on the real batches, so every batch of the obat belongs to it
                ->when($item->batch_id, fn ($q) => $q->where('batch', $item->batch_name))
                ->orderBy('tanggal', 'desc')
                ->get();

            // Also get simple temuan records stored in the new temuan table (record-only)
            $temuanRecords = \App\Models\ERM\StokOpnameTemuan::where('stok_opname_item_id', $item->id)
                ->orderBy('created_at', 'desc')
                ->get();
            $namaUser = \App\Models\User::whereIn('id', $temuanRecords->pluck('created_by')->filter()->unique())->pluck('name', 'id');

            $itemInfo = [
                'obat_nama' => $item->obat ? $item->obat->nama : 'Unknown',
                'batch' => $item->batch_name,
                'gudang' => $item->stokOpname->gudang ? $item->stokOpname->gudang->nama : 'Unknown',
                'satuan' => $item->obat ? ($item->obat->satuan_stok ?: $item->obat->satuan) : null,
                'stok_sistem' => (float) $item->stok_sistem,
                'stok_fisik' => $item->stok_fisik === null ? null : (float) $item->stok_fisik,
                // What is still unexplained: prefills qty + jenis of a new temuan
                'sisa' => $item->stok_fisik === null ? null
                    : round((float) $item->stok_fisik - (float) $item->stok_sistem + StokOpnameTemuan::netForItem($item->id), 4),
                'bisa_proses' => $this->opnameSudahDiterapkan($item->stokOpname),
                'bisa_ubah' => $item->stokOpname->status !== 'batal',
            ];
            
            return response()->json([
                'success' => true,
                'item' => $itemInfo,
                'history' => $temuanHistory->map(function($record) {
                    // Handle tanggal field safely - it might be string or Carbon instance
                    $tanggal = $record->tanggal;
                    if (is_string($tanggal)) {
                        try {
                            $tanggal = \Carbon\Carbon::parse($tanggal)->format('d/m/Y H:i');
                        } catch (\Exception $e) {
                            $tanggal = $record->tanggal; // fallback to original string
                        }
                    } else {
                        $tanggal = $record->tanggal->format('d/m/Y H:i');
                    }
                    
                    return [
                        'tanggal' => $tanggal,
                        'tipe' => $record->tipe,
                        'qty' => $record->qty,
                        'keterangan' => $record->keterangan,
                        'stok_setelah' => $record->stok_setelah
                    ];
                }),
                // Simple record-only temuan entries
                'temuan_records' => $temuanRecords->map(function($r) use ($namaUser) {
                    return [
                        'id' => $r->id,
                        'tanggal' => $r->created_at ? $r->created_at->format('d/m/Y H:i') : $r->created_at,
                        'qty' => $r->qty,
                        'jenis' => $r->jenis ?? null,
                        'process_status' => isset($r->process_status) ? (int)$r->process_status : 0,
                        'keterangan' => $r->keterangan,
                        'created_by' => $r->created_by,
                        'created_by_name' => $namaUser[$r->created_by] ?? null
                    ];
                })
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false, 
                'message' => 'Gagal mengambil data history temuan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add a record-only temuan entry (no stock mutation)
     */
    public function addTemuanRecord(Request $request, $itemId)
    {
        $request->validate([
            // gudang stok is stored with 2 decimals
            'qty' => 'required|numeric|min:0.01|decimal:0,2',
            // Backward compatible: old values (kurang/lebih) and new values (plus/minus)
            'jenis' => 'required|in:kurang,lebih,plus,minus',
            'keterangan' => 'nullable|string|max:150', // column is varchar(191); kartu stok adds a prefix when processed
            'konfirmasi' => 'nullable|boolean',
        ]);

        try {
            $item = StokOpnameItem::with('stokOpname')->findOrFail($itemId);
            if ($blocked = $this->tolakJikaBatal($item->stokOpname)) {
                return $blocked;
            }

            // A temuan explains a selisih; without a count there is no selisih yet
            if ($item->stok_fisik === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stok fisik obat ini belum diisi. Isi stok fisik dulu, baru catat temuan.'
                ], 422);
            }

            // A temuan should shrink the unexplained selisih. When it overshoots or points the other way,
            // ask first: it may be a wrong jenis (the selisih then doubles) or a miscount
            if (!$request->boolean('konfirmasi')) {
                $sisa = ((float) $item->stok_fisik - (float) $item->stok_sistem) + StokOpnameTemuan::netForItem($item->id);
                $qty = (float) $request->qty;
                $kontribusi = in_array($request->jenis, ['lebih', 'minus'], true) ? $qty : -$qty;
                $sisaBaru = $sisa + $kontribusi;
                $berlebih = abs($sisaBaru) > abs($sisa) + 0.000001 || ($sisa * $sisaBaru < -0.000001);
                if ($berlebih) {
                    return response()->json([
                        'success' => false,
                        'needs_confirm' => true,
                        'message' => 'Selisih yang belum terjelaskan saat ini ' . $this->formatSigned($sisa)
                            . '. Temuan ini membuatnya menjadi ' . $this->formatSigned($sisaBaru)
                            . '. Pastikan jenis temuan sudah benar (Fisik lebih untuk selisih +, Fisik kurang untuk selisih −).',
                    ], 409);
                }
            }

            $r = StokOpnameTemuan::create([
                'stok_opname_id' => $item->stok_opname_id,
                'stok_opname_item_id' => $item->id,
                'qty' => $request->qty,
                'jenis' => $request->jenis,
                'keterangan' => $request->keterangan,
                'created_by' => Auth::id()
            ]);

            $createdByName = Auth::user() ? Auth::user()->name : null;

            // Recalculate and persist selisih on the opname item
            $selisih = $this->recalcSelisihTemuan($item);

            return response()->json([
                'success' => true,
                'message' => 'Temuan berhasil dicatat',
                'record' => [
                    'id' => $r->id,
                    'tanggal' => $r->created_at ? $r->created_at->format('d/m/Y H:i') : null,
                    'qty' => $r->qty,
                    'jenis' => $r->jenis,
                    'process_status' => isset($r->process_status) ? (int)$r->process_status : 0,
                    'keterangan' => $r->keterangan,
                    'created_by' => $r->created_by,
                    'created_by_name' => $createdByName
                ],
                'selisih' => $selisih
            ]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan temuan: ' . $e->getMessage()], 500);
        }
    }

    public function processTemuanRecord(Request $request, $temuanId)
    {
        $result = $this->applyTemuanToStok($temuanId);

        if (!$result['success']) {
            return response()->json(['success' => false, 'message' => 'Gagal memproses temuan: ' . $result['message']], 422);
        }

        return response()->json(['success' => true, 'message' => 'Temuan berhasil diproses ke stok', 'selisih' => $result['selisih']]);
    }

    /**
     * Delete a record-only temuan entry. A temuan already applied to stok stays as the audit trail.
     */
    public function deleteTemuanRecord(Request $request, $temuanId)
    {
        try {
            $r = \App\Models\ERM\StokOpnameTemuan::findOrFail($temuanId);
            if ((int) $r->process_status === 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Temuan ini sudah diproses ke stok, jadi tidak bisa dihapus. Buat temuan kebalikannya bila perlu koreksi.'
                ], 422);
            }

            $item = StokOpnameItem::with('stokOpname')->find($r->stok_opname_item_id);
            if ($item && ($blocked = $this->tolakJikaBatal($item->stokOpname))) {
                return $blocked;
            }
            $r->delete();

            $selisih = $item ? $this->recalcSelisihTemuan($item) : null;

            return response()->json(['success' => true, 'message' => 'Temuan berhasil dihapus', 'selisih' => $selisih]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal menghapus temuan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Apply one temuan to stok (single and bulk processing). Runs in one transaction with the temuan
     * locked, so a temuan is applied at most once and never half.
     * Returns ['success' => bool, 'message' => ?string, 'selisih' => ?float].
     */
    protected function applyTemuanToStok($temuanId)
    {
        try {
            $selisih = DB::transaction(function () use ($temuanId) {
                $r = \App\Models\ERM\StokOpnameTemuan::lockForUpdate()->findOrFail($temuanId);
                if ((int) $r->process_status === 1) {
                    throw new \RuntimeException('Temuan ini sudah diproses sebelumnya.');
                }

                $item = StokOpnameItem::with('stokOpname')->findOrFail($r->stok_opname_item_id);
                $stokOpname = $item->stokOpname;

                // Before Submit Stok the opname would later reset stok to stok_fisik and erase this temuan
                if (!$this->opnameSudahDiterapkan($stokOpname)) {
                    throw new \RuntimeException('Opname belum di-Submit Stok. Temuan baru bisa diproses setelah penyesuaian opname diterapkan.');
                }

                $qty = (float) $r->qty;
                if ($qty <= 0) {
                    throw new \RuntimeException('Qty temuan harus lebih dari 0.');
                }
                $jenis = $r->jenis ?? 'plus';
                $keterangan = 'temuan stok opname';
                if ($r->keterangan) $keterangan .= ' - ' . $r->keterangan;
                $keterangan = mb_strimwidth($keterangan, 0, 191, '…'); // kartu stok keterangan is varchar(191)

                $stokService = app(\App\Services\ERM\StokService::class);

                // A temuan explains part of the selisih; processing undoes the opname adjustment for that qty
                // (the real transaction gets input later). plus/kurang = explains a selisih plus (fisik lebih)
                // -> remove; minus/lebih = explains a selisih minus (fisik kurang) -> add back
                if (in_array($jenis, ['lebih', 'minus'], true)) {
                    $targetBatch = $item->batch_name;
                    $targetExp = $item->expiration_date;
                    if (empty($targetBatch)) {
                        // No batch on the opname item: add to the nearest-expiry existing batch
                        $nearest = \App\Models\ERM\ObatStokGudang::where('obat_id', $item->obat_id)
                            ->where('gudang_id', $stokOpname->gudang_id)
                            ->orderByRaw("CASE WHEN expiration_date IS NULL THEN 1 ELSE 0 END, expiration_date ASC")
                            ->first();
                        if ($nearest) {
                            $targetBatch = $nearest->batch;
                            $targetExp = $nearest->expiration_date;
                        }
                    }
                    $stokService->tambahStok(
                        $item->obat_id,
                        $stokOpname->gudang_id,
                        $qty,
                        $targetBatch,
                        $targetExp,
                        null,
                        null,
                        null,
                        null,
                        'temuan_stok_opname',
                        $stokOpname->id,
                        $keterangan
                    );
                } elseif ($item->batch_id) {
                    $stokService->kurangiStok(
                        $item->obat_id,
                        $stokOpname->gudang_id,
                        $qty,
                        $item->batch_name,
                        'temuan_stok_opname',
                        $stokOpname->id,
                        $keterangan
                    );
                } else {
                    // Remove from nearest expiry first; the whole qty must be available
                    $batches = \App\Models\ERM\ObatStokGudang::where('obat_id', $item->obat_id)
                        ->where('gudang_id', $stokOpname->gudang_id)
                        ->where('stok', '>', 0)
                        ->orderByRaw("CASE WHEN expiration_date IS NULL THEN 1 ELSE 0 END, expiration_date ASC")
                        ->lockForUpdate()
                        ->get();
                    $available = (float) $batches->sum('stok');
                    if (round($available, 4) < round($qty, 4)) {
                        throw new \RuntimeException("Stok di gudang ({$available}) lebih kecil dari qty temuan ({$qty}).");
                    }

                    $toRemove = $qty;
                    foreach ($batches as $b) {
                        if ($toRemove <= 0) break;
                        $remQty = min((float) $b->stok, $toRemove);
                        $stokService->kurangiStok(
                            $item->obat_id,
                            $stokOpname->gudang_id,
                            $remQty,
                            $b->batch,
                            'temuan_stok_opname',
                            $stokOpname->id,
                            $keterangan
                        );
                        $toRemove = round($toRemove - $remQty, 4);
                    }
                }

                $r->process_status = 1;
                $r->save();

                return $this->recalcSelisihTemuan($item);
            });

            return ['success' => true, 'selisih' => $selisih];
        } catch (\Throwable $e) {
            Log::warning('applyTemuanToStok failed: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * selisih = (stok fisik - stok sistem) + net of all temuan records of the item.
     */
    private function recalcSelisihTemuan(StokOpnameItem $item)
    {
        $item = $item->fresh();
        // Not counted yet: no selisih
        $item->selisih = $item->stok_fisik === null
            ? null
            : ((float) $item->stok_fisik - (float) $item->stok_sistem) + StokOpnameTemuan::netForItem($item->id);
        $item->save();

        return $item->selisih;
    }

    /**
     * Qty with an explicit sign (+2, −3, 0) for messages.
     */
    private function formatSigned($value): string
    {
        $v = round((float) $value, 4);
        if (abs($v) < 0.000001) {
            return '0';
        }
        return ($v > 0 ? '+' : '−') . $this->formatStockNumber(abs($v));
    }

    /**
     * Bulk process temuan records (AJAX)
     */
    public function processTemuanBulk(Request $request)
    {
        $request->validate([ 'ids' => 'required|array' ]);
        $results = ['processed' => [], 'failed' => []];
        foreach ($request->ids as $id) {
            $res = $this->applyTemuanToStok($id);
            if (!empty($res['success'])) {
                $results['processed'][] = $id;
            } else {
                $results['failed'][$id] = $res['message'] ?? 'Unknown error';
            }
        }
        return response()->json(['success' => true, 'results' => $results]);
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            // selisih_count as one correlated subquery instead of a query per row
            $selisihCountSql = "(SELECT COUNT(*) FROM erm_stok_opname_items WHERE erm_stok_opname_items.stok_opname_id = erm_stok_opname.id"
                . " AND erm_stok_opname_items.stok_fisik IS NOT NULL"
                . " AND ABS((erm_stok_opname_items.stok_fisik - COALESCE(erm_stok_opname_items.stok_sistem,0)) + COALESCE(" . StokOpnameTemuan::netSubquery() . ",0)) > 0.000001)";
            $belumDihitungSql = "(SELECT COUNT(*) FROM erm_stok_opname_items WHERE erm_stok_opname_items.stok_opname_id = erm_stok_opname.id AND erm_stok_opname_items.stok_fisik IS NULL)";
            $data = StokOpname::with('gudang', 'user')
                ->select('erm_stok_opname.*')
                ->selectRaw($selisihCountSql . ' as selisih_count')
                ->selectRaw($belumDihitungSql . ' as belum_dihitung')
                ->selectRaw('(SELECT COUNT(*) FROM erm_stok_opname_items WHERE erm_stok_opname_items.stok_opname_id = erm_stok_opname.id) as total_item');
            // No column clicked: opname that still need work first, then newest
            if (empty($request->input('order'))) {
                $data->orderByRaw("erm_stok_opname.status IN ('draft','proses') DESC")->orderByDesc('erm_stok_opname.id');
            }
            // Apply periode filters if provided from DataTable AJAX
            if ($request->filled('periode_bulan')) {
                $data->where('periode_bulan', $request->periode_bulan);
            }
            if ($request->filled('periode_tahun')) {
                $data->where('periode_tahun', $request->periode_tahun);
            }
            if ($request->filled('gudang_id')) {
                $data->where('gudang_id', $request->gudang_id);
            }
            if ($request->input('status') === 'berjalan') {
                $data->whereIn('status', ['draft', 'proses']);
            } elseif ($request->filled('status')) {
                $data->where('status', $request->status);
            }
            return datatables()->of($data)
                ->orderColumn('periode', 'periode_tahun $1, periode_bulan $1, erm_stok_opname.id $1')
                ->orderColumns(['tanggal_opname', 'status'], ':column $1, erm_stok_opname.id $1')
                ->filterColumn('periode', function ($query, $keyword) {
                    // Gudang name, month name or year, as shown in the column
                    $kata = mb_strtolower(trim($keyword, '% '));
                    $bulan = array_keys(array_filter(self::NAMA_BULAN, fn ($n) => $kata !== '' && str_contains(mb_strtolower($n), $kata)));
                    $query->where(function ($q) use ($kata, $bulan) {
                        $q->whereHas('gudang', fn ($g) => $g->where('nama', 'like', '%' . $kata . '%'))
                            ->orWhere('periode_tahun', 'like', '%' . $kata . '%');
                        if ($bulan) {
                            $q->orWhereIn('periode_bulan', $bulan);
                        }
                    });
                })
                ->editColumn('selisih_count', function($row) {
                    return (int) $row->selisih_count;
                })
                ->editColumn('belum_dihitung', function($row) {
                    return (int) $row->belum_dihitung;
                })
                ->editColumn('total_item', fn ($row) => (int) $row->total_item)
                ->addColumn('aksi', function($row) {
                    $lihatBtn = '<a href="'.route('erm.stokopname.create', $row->id).'" class="btn btn-primary btn-sm">'.(in_array($row->status, ['draft', 'proses'], true) ? 'Hitung' : 'Lihat').'</a>';
                    $showTemuanBtn = '<button type="button" class="btn btn-secondary btn-sm btn-show-temuan" data-id="'.$row->id.'">Temuan</button>';
                    if ($row->status === 'selesai') {
                        $exportBtn = '<a href="'.route('erm.stokopname.exportResults', $row->id).'" class="btn btn-success btn-sm">Export Hasil</a>';
                        $group = '<div class="btn-group" role="group" aria-label="Aksi Stok Opname">' . $lihatBtn . $showTemuanBtn . $exportBtn . '</div>';
                        return $group;
                    }
                    // Abandoned draft/proses opnames block a new opname on the gudang, so they can be cancelled
                    $batalBtn = in_array($row->status, ['draft', 'proses'], true)
                        ? '<button type="button" class="btn btn-outline-danger btn-sm btn-batal-opname" data-id="'.$row->id.'">Batalkan</button>'
                        : '';
                    return '<div class="btn-group" role="group" aria-label="Aksi Stok Opname">' . $lihatBtn . $showTemuanBtn . $batalBtn . '</div>';
                })
                ->rawColumns(['aksi'])
                ->make(true);
        }
        $gudangs = Gudang::all();
        return view('erm.stokopname.index', compact('gudangs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal_opname' => 'required|date',
            'gudang_id' => 'required|exists:erm_gudang,id',
            'periode_bulan' => 'required|integer|between:1,12',
            'periode_tahun' => 'required|integer|between:2020,2100',
            'notes' => 'nullable|string|max:1000',
            'konfirmasi_ulang' => 'nullable|boolean',
        ], [
            'periode_bulan.between' => 'Periode bulan tidak valid.',
            'periode_tahun.between' => 'Periode tahun tidak valid.',
        ]);

        return DB::transaction(function () use ($request) {
            // One at a time per gudang: a double click must not create two opnames
            Gudang::lockForUpdate()->findOrFail($request->gudang_id);

            // Two running opnames on one gudang would both reset its stok on Submit
            $aktif = StokOpname::where('gudang_id', $request->gudang_id)
                ->whereIn('status', ['draft', 'proses'])
                ->orderByDesc('id')
                ->first();
            if ($aktif) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gudang ini masih punya stok opname yang belum selesai (periode '
                        . $aktif->periode_bulan . '/' . $aktif->periode_tahun . ', status ' . strtoupper($aktif->status)
                        . '). Selesaikan atau lanjutkan opname tersebut dulu.',
                    'url' => route('erm.stokopname.create', $aktif->id),
                ], 422);
            }

            // A finished opname for the same periode: allowed (re-opname) but only after confirmation
            $selesai = StokOpname::where('gudang_id', $request->gudang_id)
                ->where('periode_bulan', $request->periode_bulan)
                ->where('periode_tahun', $request->periode_tahun)
                ->where('status', 'selesai')
                ->exists();
            if ($selesai && !$request->boolean('konfirmasi_ulang')) {
                return response()->json([
                    'success' => false,
                    'needs_confirm' => true,
                    'message' => 'Gudang ini sudah punya stok opname SELESAI untuk periode '
                        . $request->periode_bulan . '/' . $request->periode_tahun . '. Buat opname ulang?',
                ], 409);
            }

            $stokOpname = StokOpname::create([
                'tanggal_opname' => $request->tanggal_opname,
                'gudang_id' => $request->gudang_id,
                'periode_bulan' => $request->periode_bulan,
                'periode_tahun' => $request->periode_tahun,
                'notes' => $request->notes,
                'status' => 'proses',
                'created_by' => Auth::id(),
            ]);
            // The items come along, so the user lands on a page that is ready for counting
            $jumlahItem = $this->buatItemDariGudang($stokOpname);

            return response()->json([
                'success' => true,
                'id' => $stokOpname->id,
                'jumlah_item' => $jumlahItem,
                'url' => route('erm.stokopname.create', $stokOpname->id),
            ]);
        });
    }

    public function generateLemburSo(Request $request)
    {
        $validated = $request->validate([
            'employee_ids' => 'required|array|min:1',
            'employee_ids.*' => 'integer|exists:hrd_employee,id',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i',
        ]);

        $baseStart = Carbon::parse($validated['tanggal'] . ' ' . $validated['jam_mulai']);
        $baseEnd = Carbon::parse($validated['tanggal'] . ' ' . $validated['jam_selesai']);
        if ($baseEnd->lessThanOrEqualTo($baseStart)) {
            $baseEnd->addDay();
        }

        $employees = Employee::whereIn('id', $validated['employee_ids'])
            ->get()
            ->keyBy('id');

        $scheduleRangeStart = $baseStart->copy()->subDay()->toDateString();
        $scheduleRangeEnd = $baseEnd->copy()->toDateString();

        $schedules = EmployeeSchedule::with('shift')
            ->whereIn('employee_id', $validated['employee_ids'])
            ->whereBetween('date', [$scheduleRangeStart, $scheduleRangeEnd])
            ->get()
            ->groupBy('employee_id');

        $results = [
            'generated' => [],
            'skipped' => [],
        ];

        DB::transaction(function () use ($validated, $employees, $schedules, $baseStart, $baseEnd, &$results) {
            foreach ($validated['employee_ids'] as $employeeId) {
                $employee = $employees->get($employeeId);

                if (!$employee) {
                    $results['skipped'][] = [
                        'employee_id' => $employeeId,
                        'employee_name' => 'Unknown',
                        'reason' => 'Karyawan tidak ditemukan.',
                    ];
                    continue;
                }

                $segments = [
                    [
                        'start' => $baseStart->copy(),
                        'end' => $baseEnd->copy(),
                    ],
                ];

                $employeeSchedules = collect($schedules->get($employeeId, []))
                    ->filter(function ($schedule) {
                        return $schedule->shift;
                    })
                    ->sortBy(function ($schedule) {
                        return $schedule->date . ' ' . $schedule->shift->start_time;
                    })
                    ->values();

                foreach ($employeeSchedules as $schedule) {
                    $shiftStart = Carbon::parse($schedule->date . ' ' . $schedule->shift->start_time);
                    $shiftEnd = Carbon::parse($schedule->date . ' ' . $schedule->shift->end_time);
                    if ($shiftEnd->lessThanOrEqualTo($shiftStart)) {
                        $shiftEnd->addDay();
                    }

                    $trimmedSegments = [];
                    foreach ($segments as $segment) {
                        $trimmedSegments = array_merge(
                            $trimmedSegments,
                            $this->subtractShiftInterval($segment['start'], $segment['end'], $shiftStart, $shiftEnd)
                        );
                    }
                    $segments = $trimmedSegments;
                }

                $segments = array_values(array_filter($segments, function ($segment) {
                    return $segment['start']->lt($segment['end']);
                }));

                if (empty($segments)) {
                    $results['skipped'][] = [
                        'employee_id' => $employee->id,
                        'employee_name' => $employee->nama,
                        'reason' => 'Jam SO seluruhnya masuk ke dalam shift.',
                    ];
                    continue;
                }

                foreach ($segments as $segment) {
                    $tanggal = $segment['start']->toDateString();
                    $jamMulai = $segment['start']->format('H:i');
                    $jamSelesai = $segment['end']->format('H:i');

                    $record = PengajuanLembur::firstOrCreate(
                        [
                            'employee_id' => $employee->id,
                            'tanggal' => $tanggal,
                            'jam_mulai' => $jamMulai,
                            'jam_selesai' => $jamSelesai,
                        ],
                        [
                            'alasan' => 'Lembur SO',
                        ]
                    );

                    $results['generated'][] = [
                        'record_id' => $record->id,
                        'employee_id' => $employee->id,
                        'employee_name' => $employee->nama,
                        'tanggal' => $tanggal,
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai,
                    ];
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Lembur SO berhasil diproses.',
            'results' => $results,
        ]);
    }

    protected function subtractShiftInterval(Carbon $soStart, Carbon $soEnd, Carbon $shiftStart, Carbon $shiftEnd)
    {
        $overlapStart = $soStart->copy()->max($shiftStart);
        $overlapEnd = $soEnd->copy()->min($shiftEnd);

        if ($overlapStart->greaterThanOrEqualTo($overlapEnd)) {
            return [
                [
                    'start' => $soStart->copy(),
                    'end' => $soEnd->copy(),
                ],
            ];
        }

        $segments = [];
        if ($soStart->lt($overlapStart)) {
            $segments[] = [
                'start' => $soStart->copy(),
                'end' => $overlapStart->copy(),
            ];
        }
        if ($overlapEnd->lt($soEnd)) {
            $segments[] = [
                'start' => $overlapEnd->copy(),
                'end' => $soEnd->copy(),
            ];
        }

        return $segments;
    }

    public function create($id)
    {
        $stokOpname = StokOpname::with('gudang')->findOrFail($id);
        // Every obat + header totals, printed in the page: searching and filtering then need no request
        $dataHitung = $this->dataHitung($stokOpname);

        // Prepare filter lists for the view
        $kategoriList = Obat::KATEGORI_LIST;
        $metodeList = DB::table('erm_metode_bayar')->select('id','nama')->get();

        // Expiration years available for this gudang
        $gudangId = $stokOpname->gudang_id;
        $expYears = DB::table('erm_obat_stok_gudang')
            ->where('gudang_id', $gudangId)
            ->whereNull('deleted_at')
            ->whereNotNull('expiration_date')
            ->select(DB::raw('DISTINCT YEAR(expiration_date) as year'))
            ->orderByDesc('year')
            ->pluck('year');

        return view('erm.stokopname.create', compact('stokOpname', 'dataHitung', 'kategoriList', 'metodeList', 'expYears'));
    }

    /**
     * Add a single obat as a StokOpnameItem (aggregated per-obat) to an existing opname
     */
    public function addItem(Request $request, $stokOpnameId)
    {
        $request->validate([
            'obat_id' => 'required|exists:erm_obat,id'
        ]);

        try {
            return DB::transaction(function () use ($request, $stokOpnameId) {
                $stokOpname = StokOpname::lockForUpdate()->findOrFail($stokOpnameId);
                if ($blocked = $this->tolakJikaSudahDiterapkan($stokOpname)) {
                    return $blocked;
                }

                $obatId = (int)$request->obat_id;

                // Prevent duplicate item for same obat in this opname
                $exists = StokOpnameItem::where('stok_opname_id', $stokOpnameId)->where('obat_id', $obatId)->exists();
                if ($exists) {
                    return response()->json(['success' => false, 'message' => 'Item untuk obat ini sudah ada di opname'], 400);
                }

                $item = $this->buatItemObat($stokOpname, $obatId);

                return response()->json(['success' => true, 'message' => 'Item berhasil ditambahkan', 'item' => $this->barisHitung($stokOpname, [$item->id])[0]]);
            });
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal menambahkan item: ' . $e->getMessage()], 500);
        }
    }

    /**
     * One aggregated (per-obat) item with the obat's current stok in the opname gudang as stok sistem
     * and a per-batch snapshot for allocation at Submit. stok fisik NULL = belum dihitung.
     */
    private function buatItemObat(StokOpname $stokOpname, int $obatId, ?float $stokFisik = null): StokOpnameItem
    {
        [$totalStok, $snapshot] = $this->stokSekarang((int) $stokOpname->gudang_id, $obatId);

        return StokOpnameItem::create([
            'stok_opname_id' => $stokOpname->id,
            'obat_id' => $obatId,
            'batch_id' => null,
            'batch_name' => null,
            'expiration_date' => null,
            'stok_sistem' => $totalStok,
            'stok_fisik' => $stokFisik,
            'selisih' => $stokFisik === null ? null : $stokFisik - $totalStok,
            'notes' => null,
            'batch_snapshot' => $snapshot,
        ]);
    }

    /**
     * Data of the counting page. The browser searches, filters, sorts and pages it, so typing never waits for
     * the server.
     */
    private function dataHitung(StokOpname $stokOpname): array
    {
        $berjalan = in_array($stokOpname->status, ['draft', 'proses'], true);

        return [
            'waktu' => $this->batasPerubahan(),
            'items' => $this->barisHitung($stokOpname),
            'belum_ada' => $berjalan ? $this->obatBelumAda($stokOpname) : [],
        ];
    }

    /**
     * Point in time to ask the next changes from: a little back, so a save that was still running now is not missed.
     */
    private function batasPerubahan(): string
    {
        return now()->subSeconds(10)->format('Y-m-d H:i:s');
    }

    /**
     * What changed since `sejak`: every open counting page asks this so people counting together see each other's
     * numbers.
     */
    public function perubahan(Request $request, $id)
    {
        $request->validate(['sejak' => 'required|date_format:Y-m-d H:i:s']);
        $stokOpname = StokOpname::findOrFail($id);
        $waktu = $this->batasPerubahan();
        $ids = DB::table('erm_stok_opname_items')
            ->where('stok_opname_id', $stokOpname->id)
            ->where('updated_at', '>=', $request->input('sejak'))
            ->pluck('id')
            ->all();

        return response()->json([
            'waktu' => $waktu,
            'status' => $stokOpname->status,
            'items' => $ids ? $this->barisHitung($stokOpname, $ids) : [],
        ]);
    }

    /**
     * Table rows of the opname (or of some items). selisih = sisa belum terjelaskan: (fisik − sistem) + net temuan,
     * NULL while the obat is not counted. The page adds up the header totals from these rows.
     */
    private function barisHitung(StokOpname $stokOpname, ?array $itemIds = null): array
    {
        $items = DB::table('erm_stok_opname_items as i')
            ->leftJoin('erm_obat as o', 'o.id', '=', 'i.obat_id')
            ->leftJoin('erm_metode_bayar as mb', 'mb.id', '=', 'o.metode_bayar_id')
            ->leftJoin('users as u', 'u.id', '=', 'i.dihitung_oleh')
            ->where('i.stok_opname_id', $stokOpname->id)
            ->when($itemIds, fn ($q) => $q->whereIn('i.id', $itemIds))
            ->orderBy('i.id')
            ->get([
                'i.id', 'i.obat_id', 'i.batch_name', 'i.stok_sistem', 'i.stok_fisik',
                'i.dihitung_oleh', 'i.dihitung_at', 'u.name as dihitung_nama',
                // Finished opname: the HPP at Submit
                'o.nama as nama_obat', DB::raw('COALESCE(i.hpp, o.hpp) as hpp_obat'), 'o.kategori', 'o.metode_bayar_id',
                'o.status_aktif as obat_aktif', 'mb.nama as metode_bayar',
                DB::raw("COALESCE(NULLIF(o.satuan_stok, ''), o.satuan) as satuan"),
            ]);
        $temuan = $itemIds
            ? StokOpnameTemuan::netPerItem('stok_opname_item_id', $itemIds)
            : StokOpnameTemuan::netPerItem('stok_opname_id', [$stokOpname->id]);
        // ED of the batches that still have stok, earliest first
        $exp = DB::table('erm_obat_stok_gudang')
            ->where('gudang_id', $stokOpname->gudang_id)
            ->when($itemIds, fn ($q) => $q->whereIn('obat_id', $items->pluck('obat_id')))
            ->whereNull('deleted_at')
            ->where('stok', '>', 0)
            ->whereNotNull('expiration_date')
            ->orderBy('expiration_date')
            ->get(['obat_id', DB::raw("DATE_FORMAT(expiration_date, '%Y-%m-%d') as tgl")])
            ->groupBy('obat_id');

        return $items->map(function ($i) use ($temuan, $exp) {
            $tgl = isset($exp[$i->obat_id]) ? $exp[$i->obat_id]->pluck('tgl') : collect();
            $i->stok_sistem = (float) $i->stok_sistem;
            $i->stok_fisik = $i->stok_fisik === null ? null : (float) $i->stok_fisik;
            $i->hpp_obat = (float) $i->hpp_obat;
            $i->total_temuan = (float) ($temuan[$i->id] ?? 0);
            $i->selisih = $i->stok_fisik === null ? null : round($i->stok_fisik - $i->stok_sistem + $i->total_temuan, 4);
            $i->exp = $tgl->first();
            $i->exp_tahun = $tgl->map(fn ($t) => (int) substr($t, 0, 4))->unique()->values();

            return $i;
        })->all();
    }

    /**
     * Master obat that are not in this opname, also when the gudang never had them: something found on the
     * shelf can always be added. Offered under the search box.
     */
    private function obatBelumAda(StokOpname $stokOpname)
    {
        return DB::table('erm_obat as o')
            ->whereNotExists(function ($q) use ($stokOpname) {
                $q->select(DB::raw(1))->from('erm_stok_opname_items as i')
                    ->whereColumn('i.obat_id', 'o.id')
                    ->where('i.stok_opname_id', $stokOpname->id);
            })
            // Same rule as Generate: active obat, or an inactive one that still has stok here
            ->where(function ($q) use ($stokOpname) {
                $q->where('o.status_aktif', 1)->orWhereExists(function ($s) use ($stokOpname) {
                    $s->select(DB::raw(1))->from('erm_obat_stok_gudang as sg')
                        ->whereColumn('sg.obat_id', 'o.id')
                        ->where('sg.gudang_id', $stokOpname->gudang_id)
                        ->whereNull('sg.deleted_at')
                        ->where('sg.stok', '<>', 0);
                });
            })
            ->orderBy('o.nama')
            ->get(['o.id', 'o.nama']);
    }

    /**
     * Lembar hitung: one row per obat of the opname with an empty Stok Fisik, sorted by name. Can be printed,
     * or filled in and sent back through Upload Excel (obat_id makes the match exact).
     */
    public function downloadExcel($id)
    {
        $stokOpname = StokOpname::findOrFail($id);

        $rows = DB::table('erm_stok_opname_items as i')
            ->join('erm_obat as o', 'o.id', '=', 'i.obat_id')
            ->where('i.stok_opname_id', $stokOpname->id)
            ->whereNull('i.batch_id')
            ->orderBy('o.nama')
            ->select('o.id', 'o.nama', DB::raw("COALESCE(NULLIF(o.satuan_stok, ''), o.satuan) as satuan"))
            ->get();
        $nama = 'lembar_hitung_' . \Illuminate\Support\Str::slug(optional($stokOpname->gudang)->nama ?? 'gudang', '_')
            . '_' . $stokOpname->periode_bulan . '-' . $stokOpname->periode_tahun . '.xlsx';

        return Excel::download(new StokOpnameTemplateExport($rows), $nama);
    }

    /**
     * Export stok opname results (items) to Excel
     */
    public function exportResultsExcel($id)
    {
        $stokOpname = StokOpname::findOrFail($id);

        // Only allow export if stok opname exists. Caller (view) may choose to show button only when status is 'selesai'.
        return Excel::download(new StokOpnameResultsExport($id), 'stok_opname_results_' . $id . '.xlsx');
    }

    /**
     * Export temuan (record-only temuan entries) for a stok opname to Excel
     */
    public function exportTemuanExcel($id)
    {
        $stokOpname = StokOpname::findOrFail($id);
        return Excel::download(new StokOpnameTemuanExport($id), 'stok_opname_temuan_' . $id . '.xlsx');
    }

    /**
     * Return temuan records for a stok opname (AJAX DataTable)
     */
    public function temuanData(Request $request, $id)
    {
        $stokOpname = StokOpname::find($id);
        $opnameApplied = $stokOpname ? $this->opnameSudahDiterapkan($stokOpname) : false;

        $data = \App\Models\ERM\StokOpnameTemuan::with(['item.obat'])
            ->where('stok_opname_id', $id)
            ->orderBy('created_at', 'desc');

        return datatables()->of($data)
            ->addColumn('obat', function($r) {
                return ($r->item && $r->item->obat) ? $r->item->obat->nama : '-';
            })
            // allow searching by obat name
            ->filterColumn('obat', function($query, $keyword) {
                $query->whereHas('item.obat', function($q) use ($keyword) {
                    $q->where('nama', 'like', "%{$keyword}%");
                });
            })
            ->addColumn('process_status', function($r) {
                if (!empty($r->process_status) && $r->process_status == 1) {
                    return '<span class="badge badge-success">Diproses</span>';
                }
                return '<span class="badge badge-warning">Belum Diproses</span>';
            })
            ->addColumn('aksi', function($r) use ($opnameApplied) {
                $btn = '';
                // show "Proses" button only when the opname was applied (Submit Stok) and temuan not yet processed
                if ($opnameApplied && (empty($r->process_status) || $r->process_status == 0)) {
                    $btn .= '<button class="btn btn-success btn-sm process-temuan" data-id="'.$r->id.'">Proses</button> ';
                }
                // A processed temuan is the audit trail of a stok change: no delete (the server refuses too)
                if (empty($r->process_status) || $r->process_status == 0) {
                    $btn .= '<button class="btn btn-danger btn-sm delete-temuan" data-id="'.$r->id.'">Hapus</button>';
                }
                return $btn !== '' ? $btn : '<span class="text-muted small">-</span>';
            })
            ->with([
                'opname_status' => $stokOpname ? $stokOpname->status : null,
                'opname_applied' => $opnameApplied,
            ])
            ->rawColumns(['aksi','process_status'])
            ->make(true);
    }

    /**
     * Upload Excel step 1: read the sheet and match each row to an obat by name. Saves nothing.
     */
    public function previewExcel(Request $request, $id)
    {
        $request->validate([
            // A .csv is plain text, so its content is detected as txt; the file name is checked for it instead.
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120', function ($attribute, $file, $fail) {
                if (!in_array(strtolower($file->getClientOriginalExtension()), ['xlsx', 'xls', 'csv'], true)) {
                    $fail('File harus Excel (.xlsx / .xls) atau .csv.');
                }
            }],
        ], [
            'file.mimes' => 'File harus Excel (.xlsx / .xls) atau .csv.',
        ]);
        $stokOpname = StokOpname::findOrFail($id);
        if ($blocked = $this->tolakJikaSudahDiterapkan($stokOpname)) {
            return $blocked;
        }

        $matcher = new StokOpnameExcelMatcher((int) $stokOpname->gudang_id);
        try {
            $hasil = $matcher->baca($request->file('file')->getRealPath());
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'File tidak bisa dibaca: ' . $e->getMessage()], 422);
        }
        if (count($hasil['rows']) === 0) {
            return response()->json(['success' => false, 'message' => 'Tidak ada baris data di bawah judul kolom.'], 422);
        }

        // Current stok fisik per obat, so the preview can show what an upload overwrites
        $itemPerObat = StokOpnameItem::where('stok_opname_id', $stokOpname->id)
            ->get(['obat_id', 'batch_id', 'stok_fisik'])
            ->groupBy('obat_id');
        $rows = [];
        foreach ($hasil['rows'] as $row) {
            $r = $matcher->cocokkan($row);
            unset($r['obat_id_file']);
            $rows[] = $r;
        }

        return response()->json([
            'success' => true,
            'rows' => $rows,
            'obat' => $matcher->daftarObat(),
            'item' => $itemPerObat->map(fn ($g) => [
                'per_batch' => $g->contains(fn ($i) => $i->batch_id !== null),
                'stok_fisik' => $g->count() === 1 && $g->first()->stok_fisik !== null ? (float) $g->first()->stok_fisik : null,
            ]),
            'jumlah_item' => $itemPerObat->count(),
            'kolom_satuan' => isset($hasil['kolom']['satuan']),
        ]);
    }

    /**
     * Upload Excel step 2: save the rows the user confirmed ({obat_id, qty, baris}). Rows for the same obat
     * are summed. An opname without items is generated first, so obat missing from the file stay
     * "belum dihitung". Matched obat that are not an item yet are added like Tambah Item.
     */
    public function simpanExcel(Request $request, $id)
    {
        $request->validate([
            'rows' => 'required|array|min:1',
            'waktu_hitung' => 'nullable|in:sebelum,sesudah',
        ], [
            'rows.required' => 'Tidak ada baris yang dipilih untuk disimpan.',
        ]);
        // Checked here: "rows.*" rules take seconds on a file of 1000 rows
        foreach ($request->input('rows') as $r) {
            $qty = is_array($r) ? ($r['qty'] ?? null) : null;
            if (!ctype_digit((string) ($r['obat_id'] ?? '')) || !is_numeric($qty) || $qty < 0 || $qty > 99999999) {
                return response()->json(['success' => false, 'message' => 'Ada baris dengan obat atau stok yang tidak benar. Stok harus angka dan tidak boleh negatif.'], 422);
            }
        }

        DB::beginTransaction();
        try {
            $stokOpname = StokOpname::lockForUpdate()->findOrFail($id);
            if ($blocked = $this->tolakJikaSudahDiterapkan($stokOpname)) {
                DB::rollBack();
                return $blocked;
            }

            $digenerate = 0;
            if (!StokOpnameItem::where('stok_opname_id', $stokOpname->id)->exists()) {
                $digenerate = $this->buatItemDariGudang($stokOpname);
            }

            $qtyPerObat = [];
            foreach ($request->input('rows') as $r) {
                $obatId = (int) $r['obat_id'];
                $qtyPerObat[$obatId] = ($qtyPerObat[$obatId] ?? 0) + (float) $r['qty'];
            }

            $obatIds = array_keys($qtyPerObat);
            $namaObat = DB::table('erm_obat')->whereIn('id', $obatIds)->pluck('nama', 'id');
            if ($namaObat->count() !== count($obatIds)) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Ada obat yang sudah tidak ada di master. Upload ulang filenya.'], 422);
            }

            $items = DB::table('erm_stok_opname_items')
                ->where('stok_opname_id', $stokOpname->id)
                ->whereIn('obat_id', $obatIds)
                ->get()
                ->groupBy('obat_id');

            // The file does not say when it was counted. That only matters for obat whose stok moved since the
            // stok sistem was taken: ask once, then take the stok sistem again (sesudah) or keep it (sebelum)
            $sekarang = $this->stokSekarangBanyak((int) $stokOpname->gudang_id, $obatIds);
            $berubah = [];
            foreach ($items as $obatId => $group) {
                $item = $group->first();
                if ($item->batch_id === null && abs(($sekarang[$obatId][0] ?? 0) - (float) $item->stok_sistem) >= 0.01) {
                    $berubah[$obatId] = true;
                }
            }
            if ($berubah && !$request->filled('waktu_hitung')) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'perlu_waktu_hitung' => true,
                    'jumlah' => count($berubah),
                    'contoh' => array_map(fn ($obatId) => $namaObat[$obatId], array_slice(array_keys($berubah), 0, 5)),
                    'message' => count($berubah) . ' obat di file ini stoknya berubah sejak stok sistem diambil.',
                ], 409);
            }

            $net = StokOpnameTemuan::netPerItem('stok_opname_id', [$stokOpname->id]);
            $now = now();
            $ubah = [];
            $baru = [];
            $dilewati = [];
            foreach ($qtyPerObat as $obatId => $qty) {
                $qty = round($qty, 2);
                [$total, $snapshot] = $sekarang[$obatId] ?? [0, []];
                $group = $items->get($obatId);
                if ($group && $group->contains(fn ($i) => $i->batch_id !== null)) {
                    // Old per-batch items: one total cannot be split over batches safely
                    $dilewati[] = $namaObat[$obatId] . ' (item per batch, isi di tabel)';
                    continue;
                }
                if ($group) {
                    $item = $group->first();
                    if (isset($berubah[$obatId]) && $request->input('waktu_hitung') === 'sesudah') {
                        $item->stok_sistem = $total;
                        $item->batch_snapshot = json_encode($snapshot);
                    }
                    $item->stok_fisik = $qty;
                    $item->selisih = $qty - (float) $item->stok_sistem + (float) ($net[$item->id] ?? 0);
                    $item->dihitung_oleh = Auth::id();
                    $item->dihitung_at = $item->updated_at = $now;
                    $ubah[] = (array) $item;
                } else {
                    $baru[] = [
                        'stok_opname_id' => $stokOpname->id,
                        'obat_id' => $obatId,
                        'stok_sistem' => $total,
                        'stok_fisik' => $qty,
                        'selisih' => $qty - $total,
                        'dihitung_oleh' => Auth::id(),
                        'dihitung_at' => $now,
                        'batch_snapshot' => json_encode($snapshot),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            foreach (array_chunk($ubah, 300) as $chunk) {
                // Every id exists (the opname is locked), so this only updates
                DB::table('erm_stok_opname_items')->upsert($chunk, ['id'], ['stok_sistem', 'stok_fisik', 'selisih', 'batch_snapshot', 'dihitung_oleh', 'dihitung_at', 'updated_at']);
            }
            foreach (array_chunk($baru, 300) as $chunk) {
                DB::table('erm_stok_opname_items')->insert($chunk);
            }
            $diisi = count($ubah);
            $ditambah = count($baru);

            if ($stokOpname->status === 'draft') {
                $stokOpname->status = 'proses';
                $stokOpname->save();
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan: ' . $e->getMessage()], 500);
        }

        $belum = StokOpnameItem::where('stok_opname_id', $stokOpname->id)->whereNull('stok_fisik')->count();
        $pesan = [];
        if ($digenerate > 0) {
            $pesan[] = "Item gudang di-Generate dulu: {$digenerate} obat.";
        }
        $pesan[] = "Stok fisik diisi dari Excel: " . ($diisi + $ditambah) . " obat"
            . ($ditambah > 0 ? " ({$ditambah} obat baru ditambahkan ke opname)" : '') . '.';
        if ($dilewati) {
            $pesan[] = 'Dilewati: ' . implode('; ', $dilewati) . '.';
        }
        if ($belum > 0) {
            $pesan[] = "{$belum} obat di gudang belum dihitung (tidak ada di file).";
        }

        return response()->json([
            'success' => true,
            'status' => $stokOpname->status,
            'message' => implode(' ', $pesan),
        ]);
    }

    public function itemsData($id)
    {
        return response()->json($this->dataHitung(StokOpname::findOrFail($id)));
    }

    /**
     * Return batch list for a given stok_opname_item (for modal display)
     */
    public function getItemBatches($itemId)
    {
        try {
            $item = StokOpnameItem::with(['stokOpname', 'obat'])->findOrFail($itemId);
            $gudangId = $item->stokOpname ? $item->stokOpname->gudang_id : null;

            $query = \App\Models\ERM\ObatStokGudang::where('obat_id', $item->obat_id);
            if ($gudangId) {
                $query->where('gudang_id', $gudangId);
            }
            $batches = $query->select('id','batch','stok','expiration_date')->orderByRaw('COALESCE(expiration_date, "9999-12-31") asc')->get();

            // Normalize expiration date fields for the frontend: provide raw (Y-m-d) and formatted display (d/m/Y)
            $batchesNormalized = $batches->map(function($b) {
                $raw = $b->expiration_date ? \Carbon\Carbon::parse($b->expiration_date)->format('Y-m-d') : '';
                $display = $b->expiration_date ? \Carbon\Carbon::parse($b->expiration_date)->format('d/m/Y') : '-';
                return [
                    'id' => $b->id,
                    'batch' => $b->batch,
                    'stok' => (float) $b->stok,
                    'expiration_date' => $display,
                    'expiration_date_raw' => $raw
                ];
            })->values();

            return response()->json([
                'success' => true,
                'obat' => $item->obat ? $item->obat->nama : null,
                'batches' => $batchesNormalized,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

        public function updateItemNotes(Request $request, $itemId)
    {
        $request->validate([
            'notes' => 'nullable|string|max:255',
        ]);
        $item = StokOpnameItem::with('stokOpname')->findOrFail($itemId);
        if ($blocked = $this->tolakJikaBatal($item->stokOpname)) {
            return $blocked;
        }
        $item->notes = $request->notes;
        $item->save();
        return response()->json(['success' => true, 'notes' => $item->notes]);
    }

        public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:draft,proses,selesai,batal',
        ]);
        $stokOpname = StokOpname::findOrFail($id);
        $sudahDiterapkan = $this->opnameSudahDiterapkan($stokOpname);

        // Batal is final: reopening it could make a second running opname on the gudang
        if ($stokOpname->status === 'batal') {
            return response()->json([
                'success' => false,
                'message' => 'Opname ini sudah dibatalkan. Buat stok opname baru bila perlu.'
            ], 422);
        }

        // Once the adjustment hit the stok the opname is final; reopening it would allow applying it again
        if ($sudahDiterapkan && $request->status !== 'selesai') {
            return response()->json([
                'success' => false,
                'message' => 'Opname ini sudah diterapkan ke stok, jadi statusnya tidak bisa diubah lagi.'
            ], 422);
        }

        // 'selesai' only comes from Submit Stok; set by hand it hides Submit and opens temuan processing
        // while the stok was never adjusted
        if (!$sudahDiterapkan && $request->status === 'selesai') {
            return response()->json([
                'success' => false,
                'message' => 'Status Selesai hanya bisa didapat lewat tombol Submit Stok.'
            ], 422);
        }

        $stokOpname->status = $request->status;
        $stokOpname->save();
        return response()->json(['success' => true, 'status' => $stokOpname->status]);
    }

    /**
     * True once updateStokFromOpname has written the adjustment (kartu stok rows reference the opname).
     */
    private function opnameSudahDiterapkan(StokOpname $stokOpname): bool
    {
        return \App\Models\ERM\KartuStok::where('ref_type', 'stok_opname')
            ->where('ref_id', $stokOpname->id)
            ->exists();
    }

    /**
     * 422 response when the opname was cancelled, else null.
     */
    private function tolakJikaBatal(StokOpname $stokOpname)
    {
        return $stokOpname->status !== 'batal' ? null : response()->json([
            'success' => false,
            'message' => 'Opname ini sudah dibatalkan, datanya tidak bisa diubah lagi.'
        ], 422);
    }

    /**
     * 422 response when the opname was already applied (items are then a final record), else null.
     */
    private function tolakJikaSudahDiterapkan(StokOpname $stokOpname)
    {
        if ($blocked = $this->tolakJikaBatal($stokOpname)) {
            return $blocked;
        }
        if (!$this->opnameSudahDiterapkan($stokOpname)) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'Opname ini sudah di-Submit Stok, data item tidak bisa diubah lagi.'
        ], 422);
    }

    /**
     * One aggregated item per obat (stok_fisik NULL = belum dihitung); batch details stay in the snapshot
     * for allocation at Submit. Stok rows count regardless of stok value (stok = 0 allowed). Active obat
     * always; an inactive obat only while it still has stok. Returns the number of items created.
     */
    private function buatItemDariGudang(StokOpname $stokOpname): int
    {
        $stokList = DB::table('erm_obat_stok_gudang as g')
            ->join('erm_obat as o', 'o.id', '=', 'g.obat_id')
            ->where('g.gudang_id', $stokOpname->gudang_id)
            ->whereNull('g.deleted_at')
            ->orderBy('g.obat_id')
            ->orderBy('g.batch')
            ->get(['g.id', 'g.obat_id', 'g.batch', 'g.stok', 'g.expiration_date', 'o.status_aktif']);

        $grouped = $stokList->groupBy('obat_id')->filter(fn ($batches) => (int) $batches->first()->status_aktif === 1
            || abs((float) $batches->sum('stok')) > 0.000001);
        $now = now();
        $rows = $grouped->map(fn ($collection, $obatId) => [
            'stok_opname_id' => $stokOpname->id,
            'obat_id' => $obatId,
            'stok_sistem' => $collection->sum('stok'),
            'batch_snapshot' => json_encode($collection->map(fn ($b) => [
                'id' => $b->id,
                'batch' => $b->batch,
                'stok' => (float) $b->stok,
                'expiration_date' => $b->expiration_date ? substr($b->expiration_date, 0, 10) : null,
            ])->values()),
            'created_at' => $now,
            'updated_at' => $now,
        ])->values();
        foreach ($rows->chunk(300) as $chunk) {
            DB::table('erm_stok_opname_items')->insert($chunk->all());
        }

        return $grouped->count();
    }

    /**
     * Generate stok opname items from current stock in selected gudang
     */
    public function generateStokOpnameItems($stokOpnameId)
    {
        try {
            DB::beginTransaction();
            
            $stokOpname = StokOpname::lockForUpdate()->findOrFail($stokOpnameId);

            if ($blocked = $this->tolakJikaSudahDiterapkan($stokOpname)) {
                DB::rollBack();
                return $blocked;
            }
            // Generate runs once: regenerating deleted every item, so a stale tab (or a second user) clicking
            // Generate wiped all stok fisik already typed in. Missing obat are added with Tambah Item.
            $jumlahItem = StokOpnameItem::where('stok_opname_id', $stokOpnameId)->count();
            if ($jumlahItem > 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Opname ini sudah punya {$jumlahItem} item, jadi tidak bisa Generate ulang (stok fisik yang sudah diisi akan hilang). Muat ulang halaman; obat yang belum ada bisa ditambah lewat Tambah Item."
                ], 422);
            }

            $jumlahDibuat = $this->buatItemDariGudang($stokOpname);

            // Persist status change: mark opname as 'proses' after items generated
            $stokOpname->status = 'proses';
            $stokOpname->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'status' => $stokOpname->status,
                'message' => $jumlahDibuat . ' obat dimasukkan ke stok opname.'
            ]);

        } catch (\Throwable $e) {
            DB::rollback();
            return response()->json([
                'success' => false, 
                'message' => 'Gagal membuat daftar obat: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Everything the user should know before Submit Stok: uncounted items, items with transactions since they were
     * counted (and the stok they end up with), and obat with stok in the gudang that are not in the opname.
     */
    public function submitCheck($stokOpnameId)
    {
        $stokOpname = StokOpname::findOrFail($stokOpnameId);

        $items = DB::table('erm_stok_opname_items as i')
            ->leftJoin('erm_obat as o', 'o.id', '=', 'i.obat_id')
            ->where('i.stok_opname_id', $stokOpname->id)
            ->orderBy('i.id')
            ->get([
                'i.obat_id', 'i.batch_id', 'i.batch_name', 'i.stok_sistem', 'i.stok_fisik', 'o.nama', 'o.status_aktif', 'o.hpp',
                DB::raw("COALESCE(NULLIF(o.satuan_stok, ''), o.satuan) as satuan"),
            ]);

        $currentPerObat = DB::table('erm_obat_stok_gudang')
            ->where('gudang_id', $stokOpname->gudang_id)
            ->whereIn('obat_id', $items->pluck('obat_id')->unique())
            ->whereNull('deleted_at')
            ->groupBy('obat_id')
            ->select('obat_id', DB::raw('SUM(stok) as total'))
            ->pluck('total', 'obat_id');
        $currentPerBatch = DB::table('erm_obat_stok_gudang')
            ->whereIn('id', $items->pluck('batch_id')->filter())
            ->whereNull('deleted_at')
            ->pluck('stok', 'id');

        $berubah = [];
        // Submit is blocked while any item is not counted (stok_fisik NULL)
        $belumDihitung = [];
        // Old opnames (generated before NULL existed) pre-filled 0: worth a second look before Submit
        $nolPadahalAda = 0;
        $nilaiBelumDihitung = 0; // hpp x stok sistem of the uncounted items (what "Jadikan 0" would remove)
        foreach ($items as $item) {
            $nama = $item->nama ?? ('Obat #' . $item->obat_id);
            if ($item->stok_fisik === null) {
                $belumDihitung[] = [
                    'nama' => $nama . ($item->batch_name ? ' (' . $item->batch_name . ')' : ''),
                    'stok_sistem' => (float) $item->stok_sistem,
                    'satuan' => $item->satuan,
                    'nonaktif' => $item->nama !== null && (int) $item->status_aktif === 0,
                ];
                $nilaiBelumDihitung += (float) $item->hpp * (float) $item->stok_sistem;
                // Previewed below as 0: that is what "Jadikan 0" at Submit would apply
            } elseif (abs((float) $item->stok_fisik) < 0.000001 && (float) $item->stok_sistem > 0.000001) {
                $nolPadahalAda++;
            }
            $current = $item->batch_id
                ? (float) ($currentPerBatch[$item->batch_id] ?? 0)
                : (float) ($currentPerObat[$item->obat_id] ?? 0);
            $sistem = (float) $item->stok_sistem;
            if (abs($current - $sistem) >= 0.01) {
                $berubah[] = [
                    'nama' => $nama,
                    'batch' => $item->batch_name,
                    'stok_sistem' => $sistem,
                    'stok_sekarang' => $current,
                    'stok_fisik' => (float) $item->stok_fisik,
                    'belum_dihitung' => $item->stok_fisik === null,
                    // see updateStokFromOpname (uncounted = 0)
                    'hasil' => max(0, round($current + ((float) $item->stok_fisik - $sistem), 4)),
                ];
            }
        }

        // Came into the gudang after the list was made: Submit leaves their stok as it is
        $tidakIkut = DB::table('erm_obat_stok_gudang as g')
            ->join('erm_obat as o', 'o.id', '=', 'g.obat_id')
            ->where('g.gudang_id', $stokOpname->gudang_id)
            ->whereNull('g.deleted_at')
            ->whereNotIn('g.obat_id', $items->pluck('obat_id')->unique())
            ->groupBy('o.id', 'o.nama')
            ->havingRaw('ABS(SUM(g.stok)) > 0.000001')
            ->orderBy('o.nama')
            ->get(['o.nama', DB::raw('SUM(g.stok) as stok')]);

        return response()->json([
            'success' => true,
            'berubah' => $berubah,
            'tidak_ikut' => $tidakIkut,
            'belum_dihitung' => count($belumDihitung),
            'belum_dihitung_contoh' => array_slice($belumDihitung, 0, 50),
            'nilai_belum_dihitung' => round($nilaiBelumDihitung),
            'nol_padahal_ada' => $nolPadahalAda,
            // kartu stok rows are dated at Submit time: warn when that falls outside the opname periode
            'beda_periode' => (int) now()->month !== (int) $stokOpname->periode_bulan
                || (int) now()->year !== (int) $stokOpname->periode_tahun,
            'periode' => $stokOpname->periode_bulan . '/' . $stokOpname->periode_tahun,
            'bulan_submit' => now()->format('n/Y'),
        ]);
    }

    /**
     * Update stock fisik based on stock opname result using StokService
     */
    public function updateStokFromOpname(Request $request, $stokOpnameId)
    {
        // Stok sistem is the stok at the moment the item was counted, so stok sekarang + (fisik - sistem) keeps
        // every transaction made after the count and is right for all items at once.
        $hitungTarget = function (float $current, $item): array {
            $fisik = (float) $item->stok_fisik;
            $sistem = (float) $item->stok_sistem;
            if (abs($current - $sistem) < 0.000001) {
                return [$fisik, null];
            }
            $target = round($current + ($fisik - $sistem), 4);
            // Short: kartu stok keterangan is varchar(191)
            $catatan = 'terapkan selisih ' . $this->formatSigned($fisik - $sistem)
                . ' (stok berubah ' . $this->formatStockNumber($sistem) . '->' . $this->formatStockNumber($current) . ')';
            if ($target < 0) {
                // Stok cannot go below 0: more went out during the opname than was counted
                $target = 0.0;
                $catatan .= ', <0 jadi 0';
            }
            return [$target, $catatan];
        };

        try {
            DB::beginTransaction();

            // Locked + applied at most once: re-applying would reset stok to the old physical count
            // and erase every sale since the opname
            $stokOpname = StokOpname::lockForUpdate()->findOrFail($stokOpnameId);
            if ($stokOpname->status === 'batal') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Opname ini sudah dibatalkan, jadi tidak bisa di-Submit Stok.'
                ], 422);
            }
            if ($this->opnameSudahDiterapkan($stokOpname)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Penyesuaian stok dari opname ini sudah pernah diterapkan dan tidak bisa diterapkan ulang.'
                ], 422);
            }

            // Every kartu stok row of this Submit carries the opname periode + tanggal
            $this->opnameDiSubmit = $stokOpname;

            $stokService = app(\App\Services\ERM\StokService::class);
            $updatedCount = 0;
            
            // Process all items so we can record opname entries even when selisih == 0
            $items = StokOpnameItem::where('stok_opname_id', $stokOpnameId)
                ->with('obatStokGudang')
                ->get();
            if ($items->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Opname ini belum punya item. Generate Items dulu.'
                ], 422);
            }
            // Uncounted items are applied as 0 (their stok is emptied) only when the user confirmed exactly
            // this many of them in the Submit dialog; otherwise (or when the list changed meanwhile) refuse
            $itemsBelumDihitung = $items->filter(fn ($i) => $i->stok_fisik === null);
            $belumDihitung = $itemsBelumDihitung->count();
            $dinolkanIds = [];
            if ($belumDihitung > 0) {
                $dikonfirmasi = $request->boolean('nolkan_belum_dihitung')
                    && (int) $request->input('nolkan_jumlah') === $belumDihitung;
                if (!$dikonfirmasi) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'belum_dihitung' => $belumDihitung,
                        'message' => "Masih ada {$belumDihitung} obat yang stok fisiknya belum diisi. Isi stok fisiknya, atau pilih \"Jadikan 0\" saat Submit."
                    ], 409);
                }
                DB::table('erm_stok_opname_items')->whereIn('id', $itemsBelumDihitung->pluck('id'))->update([
                    'stok_fisik' => 0,
                    'selisih' => DB::raw('-stok_sistem + ' . StokOpnameTemuan::netSubquery()),
                    'notes' => DB::raw("TRIM(CONCAT(IF(COALESCE(notes, '') = '', '', CONCAT(notes, ' | ')), 'Belum dihitung saat Submit, dijadikan 0'))"),
                    'updated_at' => now(),
                ]);
                foreach ($itemsBelumDihitung as $item) {
                    $item->stok_fisik = 0;
                    $dinolkanIds[$item->id] = true;
                }
            }

            // Every batch of the opname is read and locked in one query, and the changes are collected and written
            // together: one by one this took thousands of queries while sales in this gudang had to wait
            $batchPerObat = \App\Models\ERM\ObatStokGudang::where('gudang_id', $stokOpname->gudang_id)
                ->whereIn('obat_id', $items->whereNull('batch_id')->pluck('obat_id')->unique())
                ->orderBy('expiration_date', 'desc')
                ->orderBy('id')
                ->lockForUpdate()
                ->toBase()
                ->get()
                ->groupBy('obat_id');
            $itemPerObat = $items->countBy('obat_id');
            $stokBaru = []; // erm_obat_stok_gudang id => new stok
            $kartu = [];
            $now = now();
            $catat = function ($item, ?string $batch, string $tipe, float $qty, float $stokSetelah, string $keterangan) use (&$kartu, $stokOpname, $now) {
                $kartu[] = [
                    'obat_id' => $item->obat_id,
                    'gudang_id' => $stokOpname->gudang_id,
                    'tanggal' => $now,
                    'tipe' => $tipe,
                    'qty' => round($qty, 4),
                    'stok_setelah' => round($stokSetelah, 4),
                    'ref_type' => 'stok_opname',
                    'ref_id' => $stokOpname->id,
                    'batch' => $batch,
                    'keterangan' => $keterangan,
                    'user_id' => Auth::id(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            };
            $tulis = function () use (&$stokBaru, &$kartu) {
                foreach (array_chunk($stokBaru, 300, true) as $chunk) {
                    $ids = array_keys($chunk);
                    $case = 'CASE id' . str_repeat(' WHEN ? THEN ?', count($chunk)) . ' END';
                    $isi = [];
                    foreach ($chunk as $id => $stok) {
                        array_push($isi, $id, $stok);
                    }
                    DB::update(
                        "UPDATE erm_obat_stok_gudang SET stok = {$case}, updated_at = ? WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')',
                        [...$isi, now(), ...$ids]
                    );
                }
                foreach (array_chunk($kartu, 300) as $chunk) {
                    \App\Models\ERM\KartuStok::insert($chunk);
                }
                $stokBaru = $kartu = [];
            };

            foreach ($items as $item) {
                // If the item was generated per-batch we have obatStokGudang relation.
                // If the item is aggregated per-obat (batch_id == null), distribute the change across batches.
                if ($item->batch_id === null) {
                    // Aggregated flow: allocate target total across batches using expiry rules
                    $batches = $batchPerObat->get($item->obat_id) ?? collect();
                    if ($itemPerObat[$item->obat_id] > 1) {
                        // Old opname with more items for this obat: an earlier one may have changed its stok already
                        $tulis();
                        $batches = \App\Models\ERM\ObatStokGudang::where('obat_id', $item->obat_id)
                            ->where('gudang_id', $stokOpname->gudang_id)
                            ->orderBy('expiration_date', 'desc')
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->toBase()
                            ->get();
                    }

                    $currentTotal = (float) $batches->sum('stok');
                    [$targetTotal, $catatanMode] = $batches->isEmpty()
                        ? [(float) $item->stok_fisik, null]
                        : $hitungTarget($currentTotal, $item);
                    $suffix = (isset($dinolkanIds[$item->id]) ? ' - belum dihitung, jadi 0' : '')
                        . ($catatanMode ? ' - ' . $catatanMode : '');

                    // The obat's stok rows were removed since Generate: counted stok goes to a row
                    // without batch; nothing counted still gets its kartu stok row (marks the opname applied)
                    if ($batches->isEmpty()) {
                        if ($targetTotal > 0.000001) {
                            $stokService->tambahStok(
                                $item->obat_id,
                                $stokOpname->gudang_id,
                                $targetTotal,
                                null,
                                null,
                                null,
                                null,
                                null,
                                null,
                                'stok_opname',
                                $stokOpname->id,
                                $this->buildStokOpnameKeterangan("OPNAME-{$stokOpname->periode_bulan}-{$stokOpname->periode_tahun}", 0, $targetTotal, 'surplus ' . $this->formatStockNumber($targetTotal) . ' (tanpa batch)')
                            );
                        } else {
                            $catat($item, null, 'stok_opname', 0, 0, $this->buildStokOpnameKeterangan(null, 0, 0, 'tidak ada perubahan'));
                        }
                        $updatedCount++;
                        continue;
                    }

                    // If there is no change, still record a kartu stok entry for this opname (qty 0)
                    if (abs($targetTotal - $currentTotal) < 0.000001) {
                        $catat($item, null, 'stok_opname', 0, $currentTotal, $this->buildStokOpnameKeterangan(null, $currentTotal, $targetTotal, 'tidak ada perubahan' . $suffix));
                        $updatedCount++;
                        continue;
                    }

                    // Generate stok opname reference number
                    $opnameRef = "OPNAME-{$stokOpname->periode_bulan}-{$stokOpname->periode_tahun}";

                    if ($targetTotal > $currentTotal) {
                        // Surplus goes to ONE batch; the other batches keep their stok. The batch with the
                        // farthest ED gets it (conservative for expiry); batches without ED come last.
                        $surplus = $targetTotal - $currentTotal;
                        $target = $batches->sortByDesc(function ($b) {
                            return $b->expiration_date ?? ''; // Y-m-d
                        })->first();
                        $current = (float) $target->stok;

                        $stokBaru[$target->id] = round($current + $surplus, 4);
                        $catat($item, $target->batch, 'masuk', $surplus, $current + $surplus,
                            $this->buildStokOpnameKeterangan($opnameRef, $current, $current + $surplus, 'surplus ' . $this->formatStockNumber($surplus) . ' (aggregated)' . $suffix));

                    } elseif ($targetTotal < $currentTotal) {
                        // Remove stock: remove from nearest-expiry batches first
                        $toRemove = $currentTotal - $targetTotal;
                        // Nearest ED first; batches without ED last (sortBy would put NULL first)
                        $batchesAsc = $batches->sortBy(function ($b) {
                            return $b->expiration_date ?? '9999-12-31'; // Y-m-d
                        });
                        foreach ($batchesAsc as $b) {
                            if ($toRemove <= 0) break;
                            $available = (float) $b->stok;
                            $remQty = min($toRemove, $available);
                            if ($remQty <= 0) continue;
                            $stokBaru[$b->id] = round($available - $remQty, 4);
                            $catat($item, $b->batch, 'keluar', $remQty, $available - $remQty,
                                $this->buildStokOpnameKeterangan($opnameRef, $available, $available - $remQty, 'shortage ' . $this->formatStockNumber($remQty) . ' (aggregated)' . $suffix));
                            // Rounded: float leftovers (e.g. 1e-13) must not become extra tiny kartu stok rows
                            $toRemove = round($toRemove - $remQty, 4);
                        }
                    }

                    $updatedCount++;
                    continue;
                }

                $tulis();
                if (!$item->obatStokGudang) {
                    // Batch row removed since the import: re-create it with the counted stok
                    $targetStock = (float) $item->stok_fisik;
                    if ($targetStock > 0.000001) {
                        $stokService->tambahStok(
                            $item->obat_id,
                            $stokOpname->gudang_id,
                            $targetStock,
                            $item->batch_name,
                            $item->expiration_date,
                            null,
                            null,
                            null,
                            null,
                            'stok_opname',
                            $stokOpname->id,
                            $this->buildStokOpnameKeterangan("OPNAME-{$stokOpname->periode_bulan}-{$stokOpname->periode_tahun}", 0, $targetStock, 'surplus ' . $this->formatStockNumber($targetStock))
                        );
                        $updatedCount++;
                    }
                    continue;
                }

                $stokGudang = $item->obatStokGudang;

                // Use current gudang stock as the source of truth instead of the saved snapshot
                $currentStock = (float) $stokGudang->stok;
                [$targetStock, $catatanMode] = $hitungTarget($currentStock, $item);
                $suffix = (isset($dinolkanIds[$item->id]) ? ' - belum dihitung, jadi 0' : '')
                    . ($catatanMode ? ' - ' . $catatanMode : '');
                $delta = $targetStock - $currentStock; // positive -> need to add, negative -> need to remove

                // If there is no change, still record a kartu stok entry (qty 0)
                if (abs($delta) < 0.000001) {
                    \App\Models\ERM\KartuStok::create([
                        'obat_id' => $item->obat_id,
                        'gudang_id' => $stokOpname->gudang_id,
                        'tanggal' => now(),
                        'tipe' => 'stok_opname',
                        'qty' => 0,
                        'stok_setelah' => $currentStock,
                        'ref_type' => 'stok_opname',
                        'ref_id' => $stokOpname->id,
                        'batch' => $stokGudang->batch,
                        'keterangan' => $this->buildStokOpnameKeterangan(null, $currentStock, $targetStock, 'tidak ada perubahan' . $suffix),
                        'user_id' => Auth::id()
                    ]);
                    $updatedCount++;
                    continue;
                }

                // Generate stok opname reference number
                $opnameRef = "OPNAME-{$stokOpname->periode_bulan}-{$stokOpname->periode_tahun}";

                if ($delta > 0) {
                    // Need to add stock (found more than current system)
                    $stokService->tambahStok(
                        $item->obat_id,
                        $stokOpname->gudang_id,
                        $delta,
                        $stokGudang->batch,
                        $stokGudang->expiration_date,
                        null,
                        null,
                        null,
                        null,
                        'stok_opname',
                        $stokOpname->id,
                        $this->buildStokOpnameKeterangan($opnameRef, $currentStock, $targetStock, 'surplus ' . $this->formatStockNumber($delta) . $suffix)
                    );
                } elseif ($delta < 0) {
                    // Need to remove stock (found less than current system)
                    $qtyToRemove = abs($delta);

                    // kurangiStok expects there to be sufficient stock in the selected batch; using currentStock ensures this is valid
                    $stokService->kurangiStok(
                        $item->obat_id,
                        $stokOpname->gudang_id,
                        $qtyToRemove,
                        $stokGudang->batch,
                        'stok_opname',
                        $stokOpname->id,
                        $this->buildStokOpnameKeterangan($opnameRef, $currentStock, $targetStock, 'shortage ' . $this->formatStockNumber($qtyToRemove) . $suffix)
                    );
                }

                $updatedCount++;
            }
            
            $tulis();

            // From here on the value of this opname no longer follows the master HPP
            DB::table('erm_stok_opname_items as i')
                ->join('erm_obat as o', 'o.id', '=', 'i.obat_id')
                ->where('i.stok_opname_id', $stokOpname->id)
                ->update(['i.hpp' => DB::raw('COALESCE(o.hpp, 0)')]);

            // Mark stock opname as completed
            $stokOpname->update(['status' => 'selesai']);
            
            DB::commit();
            
            return response()->json([
                'success' => true, 
                'message' => "Stok {$updatedCount} obat sudah disesuaikan dengan hasil opname."
            ]);

        } catch (\Throwable $e) {
            // Throwable, not only Exception: a PHP Error must also roll back and answer with a message
            DB::rollback();
            Log::error('updateStokFromOpname failed', ['stok_opname_id' => $stokOpnameId, 'error' => $e->getMessage()]);
            return response()->json([
                'success' => false, 
                'message' => 'Gagal memperbarui stok: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * "periode 11/2026, tgl opname 30/11/2026" for the opname being submitted. The kartu stok row is dated
     * at Submit time (keeps stok_setelah in order), so this keeps the real periode visible.
     */
    private ?StokOpname $opnameDiSubmit = null;

    protected function buildStokOpnameKeterangan($opnameRef, $stokSebelum, $stokSetelah, $status = null)
    {
        $parts = [];

        // The ref (OPNAME-bulan-tahun) already names the periode; the tanggal opname is added because
        // the kartu stok row itself is dated at Submit time
        $tgl = ($this->opnameDiSubmit && $this->opnameDiSubmit->tanggal_opname)
            ? ' tgl ' . Carbon::parse($this->opnameDiSubmit->tanggal_opname)->format('d/m/Y')
            : '';
        if ($opnameRef) {
            $parts[] = 'Adjustment Stok Opname ' . $opnameRef . $tgl;
        } elseif ($this->opnameDiSubmit) {
            $parts[] = 'Stok opname tercatat OPNAME-' . $this->opnameDiSubmit->periode_bulan . '-' . $this->opnameDiSubmit->periode_tahun . $tgl;
        } else {
            $parts[] = 'Stok opname tercatat';
        }

        // Numbers before the notes: if the text is cut, only the notes get shortened
        $parts[] = 'stok sebelum: ' . $this->formatStockNumber($stokSebelum);
        $parts[] = 'stok setelah opname: ' . $this->formatStockNumber($stokSetelah);

        if ($status) {
            $parts[] = $status;
        }

        // erm_kartu_stok.keterangan is varchar(191): a longer text would fail the whole Submit
        return mb_strimwidth(implode(' - ', $parts), 0, 191, '…');
    }

    protected function formatStockNumber($value)
    {
        $formatted = number_format((float) $value, 4, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }
}
