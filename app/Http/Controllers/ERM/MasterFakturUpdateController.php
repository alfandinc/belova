<?php

namespace App\Http\Controllers\ERM;

use App\Exports\ERM\MasterFakturTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\ERM\MasterFakturHargaImport;
use App\Models\ERM\MasterFaktur;
use App\Models\ERM\MasterFakturBatch;
use App\Models\ERM\MasterFakturRiwayat;
use App\Models\ERM\Obat;
use App\Models\ERM\ObatHargaPengajuan;
use App\Models\ERM\ObatHnaRiwayat;
use App\Models\ERM\Pemasok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Fast price updates for Master Pembelian (distributor raises prices) and the riwayat harga:
 *  - Update massal: every price of one pemasok + x% / + Rp x (computed in the browser from items()).
 *  - Upload Excel: template per pemasok, preview, then saved through MasterFakturController::penawaranSave.
 *  - Riwayat per obat + pemasok, list of updates (batches) and cancelling one.
 */
class MasterFakturUpdateController extends Controller
{
    /** Batches that can be cancelled (saldo awal, faktur and pembatalan cannot). */
    private const BISA_DIBATALKAN = ['manual', 'penawaran', 'massal', 'upload'];

    /** Master Pembelian rows of one pemasok (optionally one principal) for the update massal preview. */
    public function items(Request $request)
    {
        $request->validate([
            'pemasok_id' => 'required|integer|exists:erm_pemasok,id',
            'principal_id' => 'nullable|integer',
        ]);

        $rows = MasterFaktur::with(['obat' => fn ($q) => $q->withInactive()->with('principal:id,nama')])
            ->where('pemasok_id', $request->pemasok_id)
            ->when($request->filled('principal_id'), fn ($q) => $q->whereHas('obat', fn ($o) => $o->withInactive()->where('principal_id', $request->principal_id)))
            ->get()
            ->sortBy(fn ($mf) => $mf->obat->nama ?? '')
            ->map(fn ($mf) => $this->itemRow($mf))
            ->values();

        return response()->json(['data' => $rows]);
    }

    private function itemRow(MasterFaktur $mf): array
    {
        return [
            'id' => $mf->id,
            'obat_id' => $mf->obat_id,
            'kode' => $mf->obat->kode_obat ?? null,
            'nama' => $mf->obat->nama ?? '-',
            'satuan' => $mf->obat->satuan_stok ?? null,
            'aktif' => (bool) ($mf->obat->status_aktif ?? false),
            'principal' => $mf->obat->principal->nama ?? null,
            'qty_per_box' => (int) $mf->qty_per_box,
            'harga' => (float) $mf->harga,
            'diskon' => (float) $mf->diskon,
            'diskon_type' => $mf->diskon_type === 'percent' ? 'percent' : 'nominal',
        ];
    }

    public function template(Request $request)
    {
        $request->validate(['pemasok_id' => 'required|integer|exists:erm_pemasok,id']);
        $pemasok = Pemasok::findOrFail($request->pemasok_id);

        return Excel::download(
            new MasterFakturTemplateExport($pemasok->id),
            'update_harga_' . str($pemasok->nama)->slug('_') . '_' . now()->format('Ymd') . '.xlsx'
        );
    }

    /**
     * Read an uploaded template and return, per row, the current and the new price. Nothing is saved here.
     * Obat are found by ID (Master Pembelian row of this pemasok), then kode obat, then name.
     */
    public function uploadPreview(Request $request)
    {
        $request->validate([
            'pemasok_id' => 'required|integer|exists:erm_pemasok,id',
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'harga_ppn' => 'nullable|boolean',
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes' => 'File harus berformat .xlsx, .xls atau .csv.',
        ]);

        $pemasokId = (int) $request->pemasok_id;
        $ppnFactor = $request->boolean('harga_ppn') ? 1 + Obat::PPN_PERCENT / 100 : 1;

        $sheet = Excel::toCollection(new MasterFakturHargaImport, $request->file('file'))->first() ?? collect();
        // Data rows whose Diskon Baru cell is formatted as percent (Excel keeps 5% as 0.05)
        $diskonPersen = self::barisDiskonPersen($request->file('file')->getRealPath());
        if ($sheet->isEmpty()) {
            return response()->json(['message' => 'File kosong.'], 422);
        }
        $first = $sheet->first()->keys();
        if (!$first->contains('harga_per_satuan_baru') && !$first->contains('harga_per_box_baru')) {
            return response()->json(['message' => 'Kolom "Harga per Satuan Baru" / "Harga per Box Baru" tidak ditemukan. Gunakan template dari tombol Download Template.'], 422);
        }

        $masters = MasterFaktur::with(['obat' => fn ($q) => $q->withInactive()])->where('pemasok_id', $pemasokId)->get();
        $byId = $masters->keyBy('id');
        $byObat = $masters->keyBy('obat_id');
        $obatByKode = Obat::withInactive()->whereNotNull('kode_obat')->get(['id', 'kode_obat', 'nama', 'satuan_stok', 'status_aktif'])
            ->keyBy(fn ($o) => mb_strtoupper(trim($o->kode_obat)));

        // Rows identified only by name: matched in one go
        $parsed = [];
        $needName = [];
        foreach ($sheet as $i => $row) {
            $baris = $i + 2; // heading is row 1
            $id = $row['id'] ?? null;
            $kode = trim((string) ($row['kode_obat'] ?? ''));
            $nama = trim((string) ($row['nama_obat'] ?? ''));
            $id = is_numeric($id) ? (int) $id : null;
            if (!$id && $kode === '' && $nama === '') {
                continue; // empty / petunjuk row
            }

            $hargaSatuan = self::parseNum($row['harga_per_satuan_baru'] ?? null);
            $hargaBox = self::parseNum($row['harga_per_box_baru'] ?? null);
            $diskon = self::parseNum($row['diskon_baru'] ?? null);
            $tipe = trim((string) ($row['tipe_diskon_baru'] ?? ''));
            if ($diskon !== null && is_numeric($row['diskon_baru']) && isset($diskonPersen[$i])) {
                $diskon = round($diskon * 100, 4); // 0.05 shown as 5%
                if ($tipe === '') {
                    $tipe = 'persen';
                }
            }
            $isi = self::parseNum($row['isi_per_box_baru'] ?? null);
            if ($hargaSatuan === null && $hargaBox === null && $diskon === null && $tipe === '' && $isi === null) {
                continue; // nothing to change on this row
            }

            $mf = $id ? $byId->get($id) : null;
            $obatId = $mf->obat_id ?? null;
            if (!$obatId && $kode !== '' && ($o = $obatByKode->get(mb_strtoupper($kode)))) {
                $obatId = $o->id;
            }
            $p = compact('baris', 'kode', 'nama', 'hargaSatuan', 'hargaBox', 'diskon', 'tipe', 'isi', 'obatId');
            $p['isi_file'] = self::parseNum($row['isi_per_box'] ?? null);
            if (!$obatId) {
                $needName[] = count($parsed);
            }
            $parsed[] = $p;
        }

        if ($needName) {
            $matches = MasterFakturController::matchObatNames(array_map(fn ($k) => $parsed[$k]['nama'] ?: $parsed[$k]['kode'], $needName));
            foreach ($needName as $n => $k) {
                $m = $matches[$n] ?? null;
                if ($m && $m['match']) {
                    $parsed[$k]['obatId'] = $m['match']['id'];
                } else {
                    $parsed[$k]['saran'] = collect($m['candidates'] ?? [])->pluck('text')->take(3)->all();
                }
            }
        }

        $obats = Obat::withInactive()->whereIn('id', collect($parsed)->pluck('obatId')->filter()->unique())
            ->get(['id', 'kode_obat', 'nama', 'satuan_stok', 'status_aktif'])->keyBy('id');

        $rows = [];
        $errors = [];
        $seen = [];
        foreach ($parsed as $p) {
            $label = $p['nama'] ?: $p['kode'];
            if (!$p['obatId']) {
                $saran = !empty($p['saran']) ? ' Mungkin: ' . implode(', ', $p['saran']) . '.' : '';
                $errors[] = ['baris' => $p['baris'], 'nama' => $label, 'pesan' => 'Obat tidak ditemukan di master obat.' . $saran];
                continue;
            }
            if (isset($seen[$p['obatId']])) {
                $errors[] = ['baris' => $p['baris'], 'nama' => $label, 'pesan' => 'Obat sama dengan baris ' . $seen[$p['obatId']] . ', baris ini dilewati.'];
                continue;
            }
            $seen[$p['obatId']] = $p['baris'];

            $obat = $obats->get($p['obatId']);
            // Same rule as penawaranSave: without satuan stok the whole save would be refused
            if (!$obat || trim((string) $obat->satuan_stok) === '') {
                $errors[] = ['baris' => $p['baris'], 'nama' => $obat->nama ?? $label, 'pesan' => 'Satuan stok belum diisi di Master Obat, isi dulu lalu upload lagi.'];
                continue;
            }
            $mf = $byObat->get($p['obatId']);
            $isiLama = $mf ? (int) $mf->qty_per_box : null;
            $isiBaru = $p['isi'] !== null ? (int) round($p['isi']) : ($isiLama ?: (int) round($p['isi_file'] ?? 1));
            if ($isiBaru < 1) {
                $errors[] = ['baris' => $p['baris'], 'nama' => $label, 'pesan' => 'Isi per box minimal 1.'];
                continue;
            }

            if ($p['hargaSatuan'] !== null) {
                $harga = $p['hargaSatuan'] / $ppnFactor;
            } elseif ($p['hargaBox'] !== null) {
                $harga = $p['hargaBox'] / $isiBaru / $ppnFactor;
            } else {
                $harga = $mf ? (float) $mf->harga : null;
            }
            if ($harga === null) {
                $errors[] = ['baris' => $p['baris'], 'nama' => $label, 'pesan' => 'Obat belum punya harga dari pemasok ini: isi harga baru.'];
                continue;
            }

            $tipeLama = $mf ? ($mf->diskon_type === 'percent' ? 'percent' : 'nominal') : null;
            $tipe = self::tipeDiskon($p['tipe']) ?? $tipeLama ?? 'percent';
            $diskon = $p['diskon'] ?? ($mf ? (float) $mf->diskon : 0);
            if ($harga < 0 || $diskon < 0 || ($tipe === 'percent' && $diskon > 100)) {
                $errors[] = ['baris' => $p['baris'], 'nama' => $label, 'pesan' => 'Harga / diskon tidak valid (diskon persen maks 100).'];
                continue;
            }

            $rows[] = [
                'baris' => $p['baris'],
                'id' => $mf->id ?? null,
                'obat_id' => $p['obatId'],
                'kode' => $obat->kode_obat ?? null,
                'nama' => $obat->nama ?? $label,
                'satuan' => $obat->satuan_stok ?? null,
                'aktif' => (bool) ($obat->status_aktif ?? false),
                'nama_file' => $label !== ($obat->nama ?? '') ? $label : null,
                'qty_per_box' => $isiLama,
                'harga' => $mf ? (float) $mf->harga : null,
                'diskon' => $mf ? (float) $mf->diskon : null,
                'diskon_type' => $tipeLama,
                'baru' => [
                    'qty_per_box' => $isiBaru,
                    'harga' => round($harga, 2),
                    'diskon' => round((float) $diskon, 2),
                    'diskon_type' => $tipe,
                ],
            ];
        }

        return response()->json([
            'data' => $rows,
            'errors' => $errors,
            'nama_file' => $request->file('file')->getClientOriginalName(),
        ]);
    }

    /**
     * Data-row indexes (0 = first row under the heading) whose "Diskon Baru" cell has a percent number format.
     * Read with styles here because the Excel import reads data only. CSV has no formats: empty result.
     */
    private static function barisDiskonPersen(string $path): array
    {
        try {
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
        } catch (\Throwable $e) {
            return [];
        }
        $kolom = null;
        foreach ($sheet->getRowIterator(1, 1)->current()->getCellIterator() as $cell) {
            if (str((string) $cell->getValue())->slug('_')->toString() === 'diskon_baru') {
                $kolom = $cell->getColumn();
                break;
            }
        }
        if (!$kolom) {
            return [];
        }

        $hasil = [];
        $last = $sheet->getHighestDataRow();
        for ($r = 2; $r <= $last; $r++) {
            $cell = $sheet->getCell($kolom . $r);
            if (is_numeric($cell->getValue()) && str_contains($cell->getStyle()->getNumberFormat()->getFormatCode(), '%')) {
                $hasil[$r - 2] = true;
            }
        }

        return $hasil;
    }

    private static function tipeDiskon(string $v): ?string
    {
        $v = strtolower(trim($v));
        if ($v === '') {
            return null;
        }
        return in_array($v, ['persen', 'percent', '%', 'p'], true) ? 'percent' : 'nominal';
    }

    /** Excel cell to number: numbers as is, text the Indonesian way ("35.000", "Rp 9.909,91", "5%"). Empty = null. */
    private static function parseNum($v): ?float
    {
        if ($v === null) {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = preg_replace('/rp\.?/i', '', (string) $v);
        $s = preg_replace('/[\s%]/u', '', $s);
        if ($s === '') {
            return null;
        }
        $dot = strrpos($s, '.');
        $comma = strrpos($s, ',');
        if ($dot !== false && $comma !== false) {
            $s = $comma > $dot ? str_replace(',', '.', str_replace('.', '', $s)) : str_replace(',', '', $s);
        } elseif ($comma !== false) {
            $s = preg_match('/^\d{1,3}(,\d{3})+$/', $s) ? str_replace(',', '', $s) : str_replace(',', '.', $s);
        } elseif ($dot !== false && preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }

        return is_numeric($s) ? (float) $s : null;
    }

    // ---------- Cek margin setelah harga beli naik ----------

    /**
     * Obat whose margin would drop below the target if bought at the new price: modal baru = new harga per satuan
     * + PPN (as HNA becomes on the next faktur, ongkir not counted), compared with the current harga jual.
     * Only obat whose modal goes up are listed. $hargaBaru = [obat_id => harga per satuan excl PPN].
     */
    public static function cekMargin(array $hargaBaru): array
    {
        if (!$hargaBaru) {
            return [];
        }
        $target = (float) config('pembelian.target_margin_persen', 30);
        $step = max((int) config('pembelian.pembulatan_harga_jual', 100), 1);
        $menunggu = ObatHargaPengajuan::whereIn('obat_id', array_keys($hargaBaru))->where('status', 'menunggu')
            ->pluck('harga_baru', 'obat_id');

        $hasil = [];
        foreach (Obat::withInactive()->whereIn('id', array_keys($hargaBaru))->get(['id', 'kode_obat', 'nama', 'hna', 'hpp', 'harga_nonfornas']) as $obat) {
            $jual = (float) $obat->harga_nonfornas;
            $modalLama = HargaJualController::modal($obat);
            $modalBaru = Obat::hppFromHna((float) $hargaBaru[$obat->id]);
            if ($jual <= 0 || $modalBaru <= 0 || ($modalLama !== null && $modalBaru <= $modalLama + 0.005)) {
                continue;
            }
            $marginBaru = HargaJualController::margin($jual, $modalBaru);
            if ($marginBaru === null || $marginBaru >= $target) {
                continue;
            }

            $hasil[] = [
                'obat_id' => $obat->id,
                'kode' => $obat->kode_obat,
                'nama' => $obat->nama,
                'harga_jual' => $jual,
                'modal_lama' => $modalLama,
                'modal_baru' => $modalBaru,
                'margin_lama' => HargaJualController::margin($jual, $modalLama),
                'margin_baru' => $marginBaru,
                'saran' => ceil(round($modalBaru * (1 + $target / 100), 4) / $step) * $step,
                'pengajuan_menunggu' => isset($menunggu[$obat->id]) ? (float) $menunggu[$obat->id] : null,
            ];
        }

        return collect($hasil)->sortBy('margin_baru')->values()->all();
    }

    // ---------- Riwayat ----------

    /** Price history of one obat from one pemasok, newest first. */
    public function riwayat(Request $request)
    {
        $request->validate([
            'obat_id' => 'required|integer',
            'pemasok_id' => 'required|integer',
        ]);

        $rows = MasterFakturRiwayat::with(['batch.pembuat:id,name', 'batch.pembatal:id,name'])
            ->where('erm_master_faktur_riwayat.obat_id', $request->obat_id)
            ->where('erm_master_faktur_riwayat.pemasok_id', $request->pemasok_id)
            ->join('erm_master_faktur_batch as b', 'b.id', '=', 'erm_master_faktur_riwayat.batch_id')
            // In the order entered: a price entered late (tanggal berlaku in the past) still follows the one before it
            ->orderByDesc('erm_master_faktur_riwayat.id')
            ->select('erm_master_faktur_riwayat.*')
            ->limit(200)
            ->get()
            ->map(fn ($r) => $this->riwayatRow($r) + $this->batchInfo($r->batch));

        // Modal (HNA / HPP in Master Obat) changes only when a faktur is approved: shown next to the price list
        $obat = Obat::withInactive()->find($request->obat_id, ['id', 'hna', 'hpp', 'harga_nonfornas']);

        return response()->json([
            'data' => $rows,
            'hna' => ObatHnaRiwayat::untukObat((int) $request->obat_id),
            'obat' => $obat ? [
                'hna' => $obat->hna !== null ? (float) $obat->hna : null,
                'hpp' => $obat->hpp !== null ? (float) $obat->hpp : null,
                'harga_jual' => $obat->harga_nonfornas !== null ? (float) $obat->harga_nonfornas : null,
            ] : null,
        ]);
    }

    private function riwayatRow(MasterFakturRiwayat $r): array
    {
        return [
            'id' => $r->id,
            'aksi' => $r->aksi,
            'aksi_label' => MasterFakturRiwayat::AKSI[$r->aksi] ?? $r->aksi,
            'harga_lama' => $r->harga_lama,
            'harga_baru' => $r->harga_baru,
            'diskon_lama' => $r->diskon_lama,
            'diskon_baru' => $r->diskon_baru,
            'diskon_type_lama' => $r->diskon_type_lama,
            'diskon_type_baru' => $r->diskon_type_baru,
            'qty_per_box_lama' => $r->qty_per_box_lama,
            'qty_per_box_baru' => $r->qty_per_box_baru,
            'persen' => $r->harga_lama > 0 && $r->harga_baru !== null
                ? round(($r->harga_baru - $r->harga_lama) / $r->harga_lama * 100, 1) : null,
        ];
    }

    private function batchInfo(?MasterFakturBatch $b): array
    {
        if (!$b) {
            return [];
        }

        return [
            'batch_id' => $b->id,
            'sumber' => $b->sumber,
            'sumber_label' => $b->sumber_label,
            'tanggal_berlaku' => optional($b->tanggal_berlaku)->format('Y-m-d'),
            'dicatat_at' => optional($b->created_at)->format('Y-m-d H:i'),
            'oleh' => $b->pembuat->name ?? ($b->sumber === 'awal' ? 'Sistem' : '-'),
            'keterangan' => $b->keterangan,
            'nama_file' => $b->nama_file,
            'dibatalkan_at' => optional($b->dibatalkan_at)->format('Y-m-d H:i'),
            'dibatalkan_oleh' => $b->pembatal->name ?? null,
        ];
    }

    /** List of updates (batches), newest first; filter by pemasok / sumber / periode tanggal berlaku. */
    public function batches(Request $request)
    {
        $request->validate([
            'pemasok_id' => 'nullable|integer',
            'sumber' => 'nullable|string',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = MasterFakturBatch::with(['pemasok:id,nama', 'pembuat:id,name', 'pembatal:id,name'])
            ->withCount([
                'riwayat as naik' => fn ($q) => $q->where('aksi', 'ubah')->whereColumn('harga_baru', '>', 'harga_lama'),
                'riwayat as turun' => fn ($q) => $q->where('aksi', 'ubah')->whereColumn('harga_baru', '<', 'harga_lama'),
            ])
            ->when($request->filled('pemasok_id'), fn ($q) => $q->where('pemasok_id', $request->pemasok_id))
            ->when($request->filled('sumber'), fn ($q) => $q->where('sumber', $request->sumber))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal_berlaku', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal_berlaku', '<=', $request->sampai))
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $page = $query->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn ($b) => $this->batchInfo($b) + [
                'pemasok' => $b->pemasok->nama ?? '-',
                'jumlah_item' => $b->jumlah_item,
                'naik' => (int) $b->naik,
                'turun' => (int) $b->turun,
                'bisa_dibatalkan' => $this->bisaDibatalkan($b),
            ]),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    public function batch($id)
    {
        $batch = MasterFakturBatch::with(['pemasok:id,nama', 'pembuat:id,name', 'pembatal:id,name'])->findOrFail($id);
        $rows = $batch->riwayat()->with(['obat:id,kode_obat,nama,satuan_stok'])->get()
            ->sortBy(fn ($r) => $r->obat->nama ?? '')
            ->map(fn ($r) => $this->riwayatRow($r) + [
                'obat_id' => $r->obat_id,
                'kode' => $r->obat->kode_obat ?? null,
                'nama' => $r->obat->nama ?? '-',
                'satuan' => $r->obat->satuan_stok ?? null,
            ])
            ->values();

        return response()->json([
            'batch' => $this->batchInfo($batch) + [
                'pemasok' => $batch->pemasok->nama ?? '-',
                'jumlah_item' => $batch->jumlah_item,
                'bisa_dibatalkan' => $this->bisaDibatalkan($batch),
            ],
            'data' => $rows,
        ]);
    }

    private function bisaDibatalkan(MasterFakturBatch $b): bool
    {
        return in_array($b->sumber, self::BISA_DIBATALKAN, true) && !$b->dibatalkan_at;
    }

    /**
     * Put the prices of one update back to what they were. An item changed again after this update is left as is
     * (listed in the result). The undo is itself a batch ('batal') in the riwayat.
     */
    public function batalkan(Request $request, $id)
    {
        $request->validate(['alasan' => 'nullable|string|max:500']);

        $result = DB::transaction(function () use ($request, $id) {
            $batch = MasterFakturBatch::lockForUpdate()->findOrFail($id);
            if (!$this->bisaDibatalkan($batch)) {
                abort(response()->json(['message' => 'Update ini tidak bisa dibatalkan.'], 422));
            }

            $dilewati = [];
            $alasan = trim((string) $request->input('alasan', ''));
            $keterangan = 'Membatalkan update #' . $batch->id . ' (' . $batch->sumber_label . ', '
                . $batch->tanggal_berlaku->format('d/m/Y') . ')' . ($alasan !== '' ? ': ' . $alasan : '');

            MasterFakturBatch::jalankan([
                'pemasok_id' => $batch->pemasok_id,
                'sumber' => 'batal',
                'keterangan' => $keterangan,
                'batal_dari_batch_id' => $batch->id,
            ], function () use ($batch, &$dilewati) {
                foreach ($batch->riwayat()->with('obat:id,nama')->get() as $r) {
                    $current = MasterFaktur::where('obat_id', $r->obat_id)->where('pemasok_id', $r->pemasok_id)->lockForUpdate()->first();
                    $baru = ['harga' => $r->harga_baru, 'diskon' => $r->diskon_baru, 'diskon_type' => $r->diskon_type_baru, 'qty_per_box' => $r->qty_per_box_baru];
                    $lama = ['harga' => $r->harga_lama, 'diskon' => $r->diskon_lama, 'diskon_type' => $r->diskon_type_lama, 'qty_per_box' => $r->qty_per_box_lama];
                    $masihSama = $current && MasterFakturRiwayat::values($current->getAttributes()) == MasterFakturRiwayat::values($baru);

                    if ($r->aksi === 'hapus') {
                        if ($current) {
                            $dilewati[] = $r->obat->nama ?? ('#' . $r->obat_id);
                            continue;
                        }
                        MasterFaktur::create(['obat_id' => $r->obat_id, 'pemasok_id' => $r->pemasok_id] + $lama);
                    } elseif (!$masihSama) {
                        $dilewati[] = $r->obat->nama ?? ('#' . $r->obat_id);
                    } elseif ($r->aksi === 'buat') {
                        $current->delete();
                    } else {
                        $current->update($lama);
                    }
                }
            });

            $batch->update(['dibatalkan_at' => now(), 'dibatalkan_by' => Auth::id()]);

            return $dilewati;
        });

        $msg = 'Update dibatalkan, harga dikembalikan.';
        if ($result) {
            $msg .= ' ' . count($result) . ' obat tidak dikembalikan karena harganya sudah diubah lagi setelah update ini: ' . implode(', ', array_slice($result, 0, 10)) . (count($result) > 10 ? ', …' : '') . '.';
        }

        return response()->json(['success' => true, 'message' => $msg, 'dilewati' => $result]);
    }
}
