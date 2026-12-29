<?php

namespace App\Services\ERM;

use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;

/**
 * Reads a free-form stok opname sheet (No / Kategori / Nama Barang / Satuan / Stok Riil, or the old
 * template with obat_id) and matches every row to an obat by name. Nothing is saved here: the
 * controller shows the result as a preview and the user confirms or picks the obat by hand.
 */
class StokOpnameExcelMatcher
{
    // Skor minimal agar obat muncul sebagai saran, dan agar saran teratas langsung dipilih
    private const SKOR_SARAN = 0.45;
    private const SKOR_PILIH = 0.7;
    // ...and only when it beats the runner-up by this much
    private const SELISIH_PILIH = 0.1;

    /** @var array<int, array{id:int,nama:string,satuan:?string,aktif:bool,compact:string,tokens:string[]}> */
    private array $obat = [];
    /** @var array<string, int[]> compact name => obat ids */
    private array $byCompact = [];
    /** @var array<string, int[]> token / 4-char prefix => obat ids */
    private array $index = [];
    /** @var array<int, float> obat id => total stok in the gudang (only obat with a stok row there) */
    private array $stokGudang = [];

    public function __construct(int $gudangId)
    {
        $rows = DB::table('erm_obat')
            ->select('id', 'nama', 'status_aktif', DB::raw("COALESCE(NULLIF(satuan_stok, ''), satuan) as satuan"))
            ->get();
        foreach ($rows as $r) {
            $norm = self::normalize($r->nama);
            $compact = str_replace(' ', '', $norm);
            if ($compact === '') {
                continue;
            }
            $tokens = array_values(array_unique(array_filter(explode(' ', $norm), fn ($t) => strlen($t) >= 2)));
            $this->obat[(int) $r->id] = [
                'id' => (int) $r->id,
                'nama' => (string) $r->nama,
                'satuan' => $r->satuan,
                'aktif' => (int) $r->status_aktif === 1,
                'compact' => $compact,
                'tokens' => $tokens,
            ];
            $this->byCompact[$compact][] = (int) $r->id;
            foreach ($tokens as $t) {
                foreach (self::indexKeys($t) as $k) {
                    $this->index[$k][(int) $r->id] = (int) $r->id;
                }
            }
        }

        $this->stokGudang = DB::table('erm_obat_stok_gudang')
            ->where('gudang_id', $gudangId)
            ->whereNull('deleted_at')
            ->groupBy('obat_id')
            ->select('obat_id', DB::raw('SUM(stok) as stok'))
            ->pluck('stok', 'obat_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /**
     * Lowercase, punctuation to spaces, and split glued letter/number parts ("A2Tokuyama" -> "a2 tokuyama").
     */
    public static function normalize(?string $s): string
    {
        $s = mb_strtolower(trim((string) $s));
        $s = preg_replace('/[^a-z0-9]+/u', ' ', $s);
        // "025/04" and "15-40" keep their digits; "a3tokuyama" -> "a3 tokuyama"
        $s = preg_replace('/([0-9])([a-z]{3,})/', '$1 $2', $s);

        return trim(preg_replace('/\s+/', ' ', $s));
    }

    private static function indexKeys(string $token): array
    {
        $keys = [];
        if (strlen($token) >= 3) {
            $keys[] = 't:' . $token;
        }
        // Prefix catches typos further on ("handscoon" vs "handschoon")
        if (strlen($token) >= 4 && !ctype_digit($token)) {
            $keys[] = 'p:' . substr($token, 0, 4);
        }

        return $keys;
    }

    /**
     * All obat for the manual picker: id, nama, satuan, di gudang, aktif.
     */
    public function daftarObat(): array
    {
        $list = [];
        foreach ($this->obat as $o) {
            $list[] = $this->ringkas($o['id']);
        }
        usort($list, fn ($a, $b) => strcasecmp($a['nama'], $b['nama']));

        return $list;
    }

    private function ringkas(int $id, ?float $skor = null): array
    {
        $o = $this->obat[$id];
        $r = [
            'id' => $id,
            'nama' => $o['nama'],
            'satuan' => $o['satuan'],
            'aktif' => $o['aktif'],
            'di_gudang' => array_key_exists($id, $this->stokGudang),
            'stok_sistem' => $this->stokGudang[$id] ?? 0,
        ];
        if ($skor !== null) {
            $r['skor'] = round($skor, 2);
        }

        return $r;
    }

    public function obatAda(int $id): bool
    {
        return isset($this->obat[$id]);
    }

    /**
     * Read the first sheet. Returns ['rows' => [...], 'kolom' => [...]] or throws \RuntimeException
     * with a message for the user when no usable header is found.
     */
    public function baca(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $data = $reader instanceof Csv
            ? self::bacaCsv($path)
            : $reader->load($path)->getSheet(0)->toArray(null, true, false, false);

        [$headerIdx, $kolom] = $this->cariHeader($data);
        if ($headerIdx === null) {
            throw new \RuntimeException('Kolom tidak dikenali. Baris judul harus punya kolom "Nama Barang" (atau Nama Obat) dan "Stok Riil" (atau Stok Fisik / Jumlah / Qty).');
        }

        $rows = [];
        $total = count($data);
        for ($i = $headerIdx + 1; $i < $total; $i++) {
            $line = $data[$i];
            $nama = isset($kolom['nama']) ? trim((string) ($line[$kolom['nama']] ?? '')) : '';
            $obatId = isset($kolom['obat_id']) ? trim((string) ($line[$kolom['obat_id']] ?? '')) : '';
            $qtyRaw = $line[$kolom['qty']] ?? null;
            if ($nama === '' && $obatId === '' && ($qtyRaw === null || trim((string) $qtyRaw) === '')) {
                continue; // empty line
            }
            $rows[] = [
                'baris' => $i + 1, // Excel row number
                'nama' => $nama,
                'obat_id_file' => ctype_digit($obatId) ? (int) $obatId : null,
                'satuan' => isset($kolom['satuan']) ? trim((string) ($line[$kolom['satuan']] ?? '')) : '',
                'qty_raw' => $qtyRaw === null ? '' : trim((string) $qtyRaw),
                'qty' => self::angka($qtyRaw),
                // "1.250" was read as 1250: shown in the preview so the user can check it
                'ribuan' => is_string($qtyRaw) && self::ribuan($qtyRaw),
            ];
        }

        return ['rows' => $rows, 'kolom' => $kolom];
    }

    /**
     * Csv rows with every cell as text: "1.250" would otherwise already be the number 1.25 when angka() sees it.
     */
    private static function bacaCsv(string $path): array
    {
        $isi = (string) file_get_contents($path);
        if (str_starts_with($isi, "\xFF\xFE")) {
            $isi = mb_convert_encoding(substr($isi, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($isi, "\xEF\xBB\xBF")) {
            $isi = substr($isi, 3);
        } elseif (!mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }
        // Separator = the one used most in the first lines (Excel Indonesia writes ";")
        $awal = implode("\n", array_slice(preg_split('/\R/', substr($isi, 0, 20000)), 0, 15));
        $jumlah = array_map(fn ($p) => substr_count($awal, $p), [',' => ',', ';' => ';', "\t" => "\t", '|' => '|']);
        arsort($jumlah);
        $pemisah = (string) array_key_first($jumlah);

        $f = fopen('php://temp', 'r+');
        fwrite($f, $isi);
        rewind($f);
        $data = [];
        while (($baris = fgetcsv($f, null, $pemisah, '"', '')) !== false) {
            $data[] = $baris;
        }
        fclose($f);

        return $data;
    }

    /**
     * Header row = first of the top 15 rows that has a name (or obat_id) column and a qty column.
     */
    private function cariHeader(array $data): array
    {
        $limit = min(15, count($data));
        for ($i = 0; $i < $limit; $i++) {
            $kolom = [];
            $qtyRank = PHP_INT_MAX;
            foreach ($data[$i] as $c => $v) {
                $h = self::normalize(is_scalar($v) ? (string) $v : '');
                if ($h === '') {
                    continue;
                }
                if (in_array($h, ['obat id', 'id obat', 'kode obat'], true)) {
                    $kolom['obat_id'] = $c;
                    continue;
                }
                if (!isset($kolom['nama']) && preg_match('/^(nama( barang| obat| item| produk)?|barang|item|obat|produk)$/', $h)) {
                    $kolom['nama'] = $c;
                    continue;
                }
                if (!isset($kolom['satuan']) && str_starts_with($h, 'satuan')) {
                    $kolom['satuan'] = $c;
                    continue;
                }
                // Most specific qty header wins; "stok sistem" is never the counted stok
                if (str_contains($h, 'sistem')) {
                    continue;
                }
                $rank = null;
                if (preg_match('/(riil|real|fisik)/', $h)) {
                    $rank = 1;
                } elseif (preg_match('/^(jumlah|qty|hasil hitung|hitung)/', $h)) {
                    $rank = 2;
                } elseif (preg_match('/^(stok|stock|sisa)( akhir)?$/', $h)) {
                    $rank = 3;
                }
                if ($rank !== null && $rank < $qtyRank) {
                    $qtyRank = $rank;
                    $kolom['qty'] = $c;
                }
            }
            if (isset($kolom['qty']) && (isset($kolom['nama']) || isset($kolom['obat_id']))) {
                return [$i, $kolom];
            }
        }

        return [null, []];
    }

    /**
     * Text with one kind of separator and groups of exactly three digits ("1.250", "12,000", "1.250.000").
     * Stok has at most 2 decimals, so three digits after the mark are thousands, not decimals.
     */
    private static function ribuan(string $s): bool
    {
        return (bool) preg_match('/^[1-9]\d{0,2}(\.\d{3})+$|^[1-9]\d{0,2}(,\d{3})+$/', trim($s));
    }

    /**
     * Number from a cell: 12 / 0.2 / "0,2" / "1.250" (1250) / "1.250,5" / "1,250.5". Null when blank or not
     * a number.
     */
    public static function angka($v): ?float
    {
        if ($v === null) {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = str_replace([' ', "\u{00A0}"], '', trim((string) $v));
        if ($s === '') {
            return null;
        }
        if (self::ribuan($s)) {
            $s = str_replace(['.', ','], '', $s);
        } elseif (str_contains($s, ',') && str_contains($s, '.')) {
            // Whichever comes last is the decimal mark
            $s = strrpos($s, ',') > strrpos($s, '.')
                ? str_replace(',', '.', str_replace('.', '', $s))
                : str_replace(',', '', $s);
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        }

        return is_numeric($s) ? (float) $s : null;
    }

    /**
     * Match one file row. status: cocok (same name / obat_id), mirip (close name, picked, check it),
     * pilih (unsure, user must choose), tidak_ketemu (no candidate), kosong (no qty), salah (bad qty).
     */
    public function cocokkan(array $row): array
    {
        $out = $row + ['status' => null, 'obat' => null, 'saran' => [], 'catatan' => null];

        if ($row['qty'] === null) {
            $out['status'] = $row['qty_raw'] === '' ? 'kosong' : 'salah';
            $out['catatan'] = $row['qty_raw'] === '' ? 'Stok kosong, baris dilewati (bukan 0).' : 'Stok bukan angka: "' . $row['qty_raw'] . '".';
        } elseif ($row['qty'] < 0) {
            $out['status'] = 'salah';
            $out['catatan'] = 'Stok tidak boleh negatif.';
        }

        // Old template: obat_id is exact
        if ($row['obat_id_file'] && isset($this->obat[$row['obat_id_file']])) {
            $out['obat'] = $this->ringkas($row['obat_id_file']);
            $out['status'] = $out['status'] ?? 'cocok';

            return $out;
        }

        $norm = self::normalize($row['nama']);
        $compact = str_replace(' ', '', $norm);
        if ($compact === '') {
            $out['status'] = $out['status'] ?? 'tidak_ketemu';
            $out['catatan'] = $out['catatan'] ?? 'Nama barang kosong.';

            return $out;
        }

        // 1. Same name (ignoring case, spaces and punctuation)
        $sama = $this->byCompact[$compact] ?? [];
        if (count($sama) > 1) {
            // Prefer the one stocked in this gudang, then the active one
            $diGudang = array_values(array_filter($sama, fn ($id) => array_key_exists($id, $this->stokGudang)));
            $aktif = array_values(array_filter($sama, fn ($id) => $this->obat[$id]['aktif']));
            $sama = count($diGudang) === 1 ? $diGudang : (count($diGudang) === 0 && count($aktif) === 1 ? $aktif : $sama);
        }
        if (count($sama) === 1) {
            $out['obat'] = $this->ringkas($sama[0]);
            $out['status'] = $out['status'] ?? 'cocok';

            return $out;
        }
        if (count($sama) > 1) {
            $out['saran'] = array_map(fn ($id) => $this->ringkas($id, 1.0), $sama);
            $out['status'] = $out['status'] ?? 'pilih';
            $out['catatan'] = $out['catatan'] ?? 'Ada ' . count($sama) . ' obat dengan nama sama, pilih salah satu.';

            return $out;
        }

        // 2. Similar names
        $tokens = array_values(array_unique(array_filter(explode(' ', $norm), fn ($t) => strlen($t) >= 2)));
        $kandidat = [];
        foreach ($tokens as $t) {
            foreach (self::indexKeys($t) as $k) {
                foreach ($this->index[$k] ?? [] as $id) {
                    $kandidat[$id] = true;
                }
            }
        }
        $skor = [];
        foreach (array_keys($kandidat) as $id) {
            $s = $this->skor($compact, $tokens, $this->obat[$id]);
            if (array_key_exists($id, $this->stokGudang)) {
                $s += 0.05;
            }
            if ($s >= self::SKOR_SARAN) {
                $skor[$id] = min($s, 0.99);
            }
        }
        arsort($skor);
        $skor = array_slice($skor, 0, 5, true);
        $out['saran'] = [];
        foreach ($skor as $id => $s) {
            $out['saran'][] = $this->ringkas($id, $s);
        }

        $top = array_values($skor);
        if ($top && $top[0] >= self::SKOR_PILIH && (count($top) === 1 || $top[0] - $top[1] >= self::SELISIH_PILIH)) {
            $out['obat'] = $out['saran'][0];
            $out['status'] = $out['status'] ?? 'mirip';
        } else {
            $out['status'] = $out['status'] ?? ($top ? 'pilih' : 'tidak_ketemu');
            if ($out['catatan'] === null) {
                $out['catatan'] = $top ? 'Nama tidak sama persis, pilih obat yang benar.' : 'Tidak ada obat dengan nama mirip di master.';
            }
        }

        return $out;
    }

    /**
     * 0..1: half token overlap (Dice), half character similarity of the names without spaces.
     */
    private function skor(string $compact, array $tokens, array $obat): float
    {
        similar_text($compact, $obat['compact'], $pct);
        $sama = 0;
        foreach ($tokens as $t) {
            foreach ($obat['tokens'] as $u) {
                if ($t === $u || (strlen($t) >= 4 && strlen($u) >= 4 && levenshtein($t, $u) <= 1)) {
                    $sama++;
                    break;
                }
            }
        }
        $jumlah = count($tokens) + count($obat['tokens']);
        $dice = $jumlah > 0 ? min(1, (2 * $sama) / $jumlah) : 0;

        return 0.5 * $dice + 0.5 * ($pct / 100);
    }
}
