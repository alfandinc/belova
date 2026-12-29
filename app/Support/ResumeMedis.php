<?php

namespace App\Support;

use App\Models\ERM\Alergi;
use App\Models\ERM\HasilEksternal;
use App\Models\ERM\LabHasil;
use App\Models\ERM\RadiologiHasil;
use App\Models\ERM\RadiologiPermintaan;
use App\Models\ERM\Visitation;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * What the Resume Medis of a visit says: per heading of the letter its lines. The headings cover Permenkes 24/2022 pasal 26
 * ayat (6): identitas pasien; hasil pemeriksaan fisik dan penunjang; diagnosis, pengobatan dan rencana tindak lanjut; nama
 * dan tanda tangan (identitas and tanda tangan are in the template). The layout of the letter itself stays as it always was
 * (user's wish). Only what was really recorded is printed, nothing is filled in with a default.
 */
class ResumeMedis
{
    private const ASESMEN = ['asesmenDalam', 'asesmenTht', 'asesmenAnak', 'asesmenEstetika', 'asesmenSaraf', 'asesmenGigi', 'asesmenUmum'];

    private const ORGAN = [
        'kepala' => 'Kepala', 'leher' => 'Leher', 'thorax' => 'Thorax', 'jantung' => 'Jantung', 'paru' => 'Paru', 'abdomen' => 'Abdomen',
        'genitalia' => 'Genitalia', 'ext_atas' => 'Ekstremitas atas', 'ext_bawah' => 'Ekstremitas bawah', 'extremitas' => 'Ekstremitas',
    ];

    /** Kinds of racikan in words a patient and another clinic understand */
    private const WADAH = ['M F Pulveres' => 'bungkus puyer', 'M F Capsules' => 'kapsul', 'Cream / Lotion' => 'krim/losion', 'Botol' => 'botol'];

    private ?object $asesmen;

    /** CPPT of the dokter, oldest first */
    private Collection $cppt;

    public function __construct(private Visitation $visitation)
    {
        $this->asesmen = self::asesmenDokter($visitation);
        $this->cppt = $visitation->cpptDokter();
    }

    /** Relations a resume reads; the visit has to be loaded with them */
    public static function relations(): array
    {
        // An obat that was deactivated later was still prescribed
        $semuaObat = fn ($q) => $q->withoutGlobalScope('active');

        return [
            ...self::ASESMEN, 'asesmenPenunjang', 'asesmenPerawat', 'cppts', 'riwayatTindakan.tindakan',
            'resepDokter.obat' => $semuaObat, 'resepDokter.wadah', 'resepFarmasi.obat' => $semuaObat, 'resepFarmasi.wadah',
            'labPermintaan.labTest:id,nama',
        ];
    }

    private static function asesmenDokter(Visitation $visitation): ?object
    {
        return collect(self::ASESMEN)->map(fn ($relation) => $visitation->$relation)->filter()->first();
    }

    /** Why this visit has no resume (null = it can be printed): the dokter signs it, so the dokter has to have recorded the visit */
    public static function alasanBelumBisa(Visitation $visitation): ?string
    {
        if ((int) $visitation->status_kunjungan === Visitation::STATUS_DIBATALKAN) {
            return 'Kunjungan ini dibatalkan, jadi tidak ada resume medisnya.';
        }
        if (Carbon::parse($visitation->tanggal_visitation)->toDateString() > now()->toDateString()) {
            return 'Tanggal kunjungan ini belum tiba, jadi resume medisnya belum ada.';
        }
        if (!self::asesmenDokter($visitation) && $visitation->cpptDokter()->isEmpty()) {
            return 'Dokter belum mengisi asesmen atau CPPT kunjungan ini, jadi resume medisnya belum bisa dibuat.';
        }

        return null;
    }

    public function data(): array
    {
        return [
            'anamnesis' => $this->anamnesis(),
            'pemeriksaan' => $this->pemeriksaan(),
            'odontogram' => $this->odontogram(),
            'penunjang' => $this->penunjang(),
            'diagnosis' => $this->diagnosis(),
            'terapi' => array_merge($this->obat(), self::baris(['Tindakan' => implode(', ', $this->tindakan())])),
            'tindak_lanjut' => $this->tindakLanjut(),
        ];
    }

    /** Text of a field, null when it is empty or only a filler. Lists (also stored as JSON) become "a, b". */
    private static function teks($nilai): ?string
    {
        if (is_string($nilai) && preg_match('/^\s*[\[{]/', $nilai) && is_array($isi = json_decode($nilai, true))) {
            $nilai = $isi;
        }
        if (is_array($nilai)) {
            $nilai = collect($nilai)->flatten()->map(fn ($n) => trim((string) $n))->filter()->implode(', ');
        }
        $nilai = trim((string) $nilai);

        return in_array($nilai, ['', '-', '--', 'null'], true) ? null : $nilai;
    }

    /** The value with its unit; a value that already holds other text stays as it was written */
    private static function satuan($nilai, string $satuan): ?string
    {
        $nilai = self::teks($nilai);

        return $nilai !== null && preg_match('/^[\d.,\/ ]+$/', $nilai) ? $nilai . ' ' . $satuan : $nilai;
    }

    /** A slider of the asesmen estetika (0 / 50 / 100) in the words of the form */
    private static function geser($nilai, array $kata): ?string
    {
        return is_numeric($nilai) ? $kata[max(0, min(2, (int) round($nilai / 50)))] : null;
    }

    private static function sama(?string $a, ?string $b): bool
    {
        return mb_strtolower(trim((string) $a)) === mb_strtolower(trim((string) $b));
    }

    /** "Label: value" of every filled value; without a label only the value */
    private static function baris(array $isi): array
    {
        return collect($isi)->filter()->map(fn ($nilai, $label) => is_string($label) ? $label . ': ' . $nilai : $nilai)->values()->all();
    }

    private function alergi(): ?string
    {
        $alergi = Alergi::with('zataktif')->where('pasien_id', $this->visitation->pasien_id)->where('status', 'ada')->get();
        if ($alergi->isEmpty()) {
            return null;
        }

        return $alergi->flatMap(fn ($a) => [self::teks($a->zataktif->nama ?? null), self::teks($a->katakunci)])
            ->filter()->unique(fn ($n) => mb_strtolower($n))->implode(', ') ?: 'ada, zatnya tidak dicatat';
    }

    /** The first diagnosa of the asesmen is the diagnosis utama; what a CPPT holds has no such order */
    private function diagnosis(): array
    {
        $penunjang = $this->visitation->asesmenPenunjang;
        $semua = $this->visitation->diagnosaList();
        if ($semua && self::sama($semua[0], $penunjang?->diagnosakerja_1)) {
            $semua = self::baris(['Diagnosis utama' => array_shift($semua), 'Diagnosis sekunder' => implode('; ', $semua)]);
        }

        return array_merge($semua, self::baris(['Diagnosis banding' => self::teks($penunjang?->diagnosa_banding)]));
    }

    private function anamnesis(): array
    {
        $a = $this->asesmen;
        // asesmen estetika keeps it as JSON; the imported rows hold plain text, which the cast reads as null
        $keluhan = self::teks($a?->keluhan_utama ?? $a?->getRawOriginal('keluhan_utama'));
        $catatan = $this->cppt->map(fn ($c) => self::teks($c->s))->filter()->unique();
        // A visit with only a CPPT: what the dokter wrote under S; else the keluhan the perawat noted
        $subjektif = $keluhan === null ? $catatan->shift() : null;
        $keluhan ??= $subjektif ?? self::teks($this->visitation->asesmenPerawat?->keluhan_utama);
        $sekarang = self::teks($a?->riwayat_penyakit_sekarang);

        return self::baris([
            $subjektif,
            'Keluhan utama' => $subjektif === null ? $keluhan : null,
            'Riwayat penyakit sekarang' => self::sama($sekarang, $keluhan) ? null : $sekarang,
            'Riwayat penyakit dahulu' => self::teks($a?->riwayat_penyakit_dahulu),
            'Riwayat penyakit keluarga' => self::teks($a?->riwayat_penyakit_keluarga),
            'Riwayat perawatan sebelumnya' => self::teks($a?->riwayat_perawatan),
            'Riwayat pengobatan' => self::teks($a?->obat_dikonsumsi),
            'Riwayat alergi' => $this->alergi(),
            // Asesmen estetika: what matters for the choice of obat and tindakan
            'Kehamilan / menyusui' => in_array($a?->kontrasepsi, ['Hamil', 'Sedang hamil', 'Program hamil', 'Menyusui'], true) ? $a->kontrasepsi : null,
            'Keterangan tambahan' => $catatan->reject(fn ($c) => self::sama($c, $keluhan))->implode("\n"),
            // SBAR: the second part is the background, not an examination
            'Latar belakang' => $this->cppt->where('jenis_dokumen', 2)->map(fn ($c) => self::teks($c->o))->filter()->unique()->implode("\n"),
        ]);
    }

    private function pemeriksaan(): array
    {
        $a = $this->asesmen;
        $dokter = DataImpor::pemeriksaanDokter($a);
        $perawat = DataImpor::vitalPerawat($this->visitation->asesmenPerawat);
        // The dokter's own value first, the perawat's for what the dokter left empty
        $vital = fn ($kolomDokter, $kolomPerawat) => self::teks($dokter[$kolomDokter] ?? null) ?? self::teks($perawat[$kolomPerawat]);
        $badan = function ($kolom, $satuan) use ($a, $perawat) {
            $nilai = self::teks($a?->$kolom) ?? self::teks($perawat[$kolom]);

            return $nilai !== null && (float) str_replace(',', '.', $nilai) > 0 ? self::satuan($nilai, $satuan) : null;
        };
        $gabung = fn (array $isi, string $antara = ', ') => collect($isi)->filter()->map(fn ($nilai, $label) => $label . ' ' . $nilai)->implode($antara);

        $gcs = array_map([self::class, 'teks'], array_intersect_key($dokter, array_flip(['e', 'v', 'm'])));
        $total = self::teks($dokter['hsl'] ?? null);
        $gcsLengkap = count(array_filter($gcs)) === 3 ? "E{$gcs['e']} V{$gcs['v']} M{$gcs['m']}" : null;

        // Organs written "dbn" together on one line, the findings each on their own
        $organ = collect(self::ORGAN)->mapWithKeys(fn ($label, $kolom) => [$label => self::teks($dokter[$kolom] ?? $a?->$kolom)])->filter();
        [$normal, $temuan] = $organ->partition(fn ($nilai) => preg_match('/^(dbn|dalam batas normal|normal)\.?$/i', $nilai));

        $o = $this->cppt->where('jenis_dokumen', '!=', 2)->map(fn ($c) => self::teks($c->o))->filter()->unique();
        // Nothing measured in an asesmen: the tanda vital are in what the perawat wrote in the CPPT
        $tandaVital = $gabung([
            'TD' => self::satuan($vital('td', 'td'), 'mmHg'),
            'nadi' => self::satuan($vital('n', 'nadi'), 'x/menit'),
            'RR' => self::satuan($vital('r', 'rr'), 'x/menit'),
            'suhu' => self::satuan($vital('s', 'suhu'), '°C'),
        ]);
        $cpptPerawat = $tandaVital === ''
            ? $this->visitation->cppts->diff($this->cppt)->where('jenis_dokumen', '!=', 2)->map(fn ($c) => self::teks($c->o))->filter()->unique()->implode("\n")
            : null;
        $kesadaran = $this->visitation->asesmenPerawat?->user_id ? self::teks($this->visitation->asesmenPerawat->kesadaran) : null;
        $gcs = $gcsLengkap ? 'GCS ' . ($total ? "$total ($gcsLengkap)" : $gcsLengkap) : null;
        $normal = mb_strtolower($normal->keys()->implode(', '));
        $tb = $badan('tb', 'cm');
        $bb = $badan('bb', 'kg');

        return self::baris([
            'Keadaan umum' => self::teks($dokter['keadaan_umum'] ?? null),
            'Kesadaran' => implode(', ', array_filter([$kesadaran, $gcs])),
            'Tanda vital' => $tandaVital,
            'Antropometri' => $gabung(['BB' => $bb, 'TB' => $tb, 'IMT' => $this->imt($bb, $tb), 'Lingkar kepala' => self::satuan($a?->lk, 'cm'), 'Gizi' => self::teks($a?->gizi)]),
            $normal !== '' ? mb_strtoupper(mb_substr($normal, 0, 1)) . mb_substr($normal, 1) . ': dalam batas normal' : null,
        ] + $temuan->all() + [
            'Pemeriksaan tambahan' => self::teks($a?->pemeriksaan_fisik_tambahan),
            'Status neurologis' => $this->neurologis($gabung),
            'Status dermatologis' => $gabung([
                'jenis kulit' => self::kecil($a?->jenis_kulit), 'kelembapan' => self::geser($a?->kelembaban, ['kurang', 'cukup', 'baik']), 'kekenyalan' => self::geser($a?->kekenyalan, ['kendor', 'normal', 'kuat']),
                'kerutan:' => self::kecil($a?->area_kerutan), 'kelainan:' => self::kecil($a?->kelainan_kulit),
            ], '; '),
            'Status lokalis' => self::teks($a?->ket_status_lokalis),
            'Catatan pemeriksaan' => $o->implode("\n"),
            'Catatan perawat' => $cpptPerawat,
        ]);
    }

    /** Body mass index of an adult, from the recorded weight and height */
    private function imt(?string $bb, ?string $tb): ?string
    {
        $bb = (float) str_replace(',', '.', (string) $bb);
        $tb = (float) str_replace(',', '.', (string) $tb);
        $lahir = $this->visitation->pasien?->tanggal_lahir;
        $dewasa = $lahir && Carbon::parse($lahir)->addYears(18)->lte(Carbon::parse($this->visitation->tanggal_visitation));

        return $dewasa && $bb >= 20 && $bb <= 300 && $tb >= 100 && $tb <= 250 ? number_format($bb / ($tb / 100) ** 2, 1, ',', '.') . ' kg/m²' : null;
    }

    /** Choices of a form in small letters inside a sentence ("Pori besar" -> "pori besar", "PIE/PIH" stays) */
    private static function kecil($nilai): ?string
    {
        $nilai = self::teks($nilai);

        return $nilai === null ? null : preg_replace_callback('/(?<=^|, )\p{Lu}(?=\p{Ll})/u', fn ($m) => mb_strtolower($m[0]), $nilai);
    }

    /** Asesmen saraf made in this app; the imported ones are too mixed up to print more than the general examination */
    private function neurologis(callable $gabung): ?string
    {
        $a = $this->visitation->asesmenSaraf;
        if (!$a || DataImpor::sarafBergeser($a)) {
            return null;
        }
        $deret = fn (string $awal, int $n) => collect(range(1, $n))->map(fn ($i) => self::teks($a->{$awal . $i}))->filter()->implode(' / ');

        return $gabung([
            'pupil' => $a->isokor ? 'isokor' : ($a->anisokor ? 'anisokor' : null),
            'refleks cahaya' => $deret('reflek_cahaya', 2), 'refleks kornea' => $deret('reflek_cornea', 2),
            'nervus kranialis' => self::teks($a->nervus), 'kaku kuduk' => self::teks($a->kaku_kuduk), 'Brudzinski' => self::teks($a->brudzinki), 'Kernig' => self::teks($a->kernig),
            'vertebra' => self::teks($a->vertebra), 'kekuatan motorik' => $deret('gerak', 4), 'refleks fisiologis' => $deret('reflek_fisio', 4),
            'refleks patologis' => $deret('reflek_pato', 4), 'klonus' => self::teks($a->clonus), 'sensibilitas' => self::teks($a->sensibilitas),
        ]) ?: null;
    }

    /** Gigi: odontogram + status intra oral (only when the dentist filled them in) */
    private function odontogram(): ?array
    {
        $gigi = $this->visitation->asesmenGigi;

        return $gigi && ($gigi->odontogram !== null || $gigi->intra_oral)
            ? ['data' => Odontogram::clean($gigi->odontogram) ?? [], 'intra_oral' => $gigi->intra_oral ?? []]
            : null;
    }

    /** Requested examinations and their results */
    private function penunjang(): array
    {
        $id = $this->visitation->id;
        $lab = $this->visitation->labPermintaan->pluck('labTest.nama')->filter()->unique();
        $radiologi = RadiologiPermintaan::with('radiologiTest:id,nama')->where('visitation_id', $id)->get()->pluck('radiologiTest.nama')->filter()->unique();

        $hasilLab = LabHasil::where('visitation_id', $id)->orderBy('id')->get()->map(function ($h) {
            $detail = collect(is_array($h->hasil_detail) ? $h->hasil_detail : [])
                ->filter(fn ($t) => is_array($t) && self::teks($t['nama_test'] ?? null) && self::teks($t['hasil'] ?? null) !== null)
                ->map(fn ($t) => trim($t['nama_test'] . ' ' . $t['hasil'] . ' ' . ($t['satuan'] ?? ''))
                    . (self::teks($t['nilai_rujukan'] ?? null) ? ' (nilai rujukan ' . $t['nilai_rujukan'] . ')' : '')
                    . (['H' => ' tinggi', 'L' => ' rendah'][$t['flag'] ?? ''] ?? ''))->implode('; ');

            return self::hasil($h->nama_pemeriksaan, $detail, $h->catatan);
        });
        $hasilLuar = HasilEksternal::where('visitation_id', $id)->orderBy('id')->get()
            ->map(fn ($h) => self::hasil($h->nama_pemeriksaan, $h->catatan, null) . (self::teks($h->asal_lab) ? ' (' . $h->asal_lab . ')' : ''));
        $hasilRadiologi = RadiologiHasil::where('visitation_id', $id)->orderBy('id')->get()->map(fn ($h) => self::hasil($h->nama_pemeriksaan, $h->deskripsi, null));
        $catatan = $this->visitation->asesmenPenunjang;

        return self::baris([
            'Pemeriksaan laboratorium' => $lab->implode(', '),
            'Hasil laboratorium' => $hasilLab->push(self::teks($catatan?->lab_catatan))->filter()->implode("\n"),
            'Pemeriksaan radiologi' => $radiologi->implode(', '),
            'Hasil radiologi' => $hasilRadiologi->push(self::teks($catatan?->radiologi_catatan))->filter()->implode("\n"),
            'USG' => self::teks($catatan?->usg_catatan),
            'EKG' => self::teks($catatan?->rekamjantung_catatan),
            'Hasil pemeriksaan dari luar' => $hasilLuar->filter()->implode("\n"),
        ]);
    }

    private static function hasil($nama, $isi, $catatan): string
    {
        $isi = collect([self::teks($isi), self::teks($catatan)])->filter()->implode('. ');

        return trim((self::teks($nama) ?? 'Pemeriksaan') . ($isi !== '' ? ': ' . $isi : ''));
    }

    private function tindakan(): array
    {
        return $this->visitation->riwayatTindakan->map(fn ($r) => $r->tindakan?->nama)->filter()->countBy()
            ->map(fn ($kali, $nama) => $nama . ($kali > 1 ? " ({$kali}x)" : ''))->values()->all();
    }

    /** "obat, jumlah, aturan pakai" per obat of the resep farmasi (what the patient got); the dokter's resep when farmasi has not made one */
    private function obat(): array
    {
        $resep = $this->visitation->resepFarmasi->isNotEmpty() ? $this->visitation->resepFarmasi : $this->visitation->resepDokter;
        $angka = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
        $nama = fn ($r) => $r->obat->nama ?? 'Obat #' . $r->obat_id;
        // Many obat have their strength unit as satuan: "10 mg" for 10 tablets would read as a dose, so only the number then
        $kemasan = fn ($r) => in_array(strtolower(trim((string) $r->obat?->satuan)), ['mg', 'g', 'mcg', 'ml', 'iu', 'lainnya'], true) ? '' : (string) $r->obat?->satuan;

        $satuan = $resep->filter(fn ($r) => !(int) $r->racikan_ke)->map(fn ($r) => [
            $nama($r),
            (float) $r->jumlah > 0 ? trim($angka($r->jumlah) . ' ' . $kemasan($r)) : null,
            self::teks($r->aturan_pakai),
        ]);
        $racikan = $resep->filter(fn ($r) => (int) $r->racikan_ke)->groupBy('racikan_ke')->sortKeys()->map(function ($isi, $ke) use ($nama, $angka) {
            $r = $isi->first();

            return [
                'Racikan ' . $ke . ' (' . $isi->map(fn ($i) => $nama($i) . (self::teks($i->dosis) ? ' ' . $i->dosis : ''))->implode(' + ') . ')',
                (float) $r->bungkus > 0 ? $angka($r->bungkus) . ' ' . (self::WADAH[$r->wadah->nama ?? ''] ?? $r->wadah->nama ?? 'bungkus') : null,
                $isi->map(fn ($i) => self::teks($i->aturan_pakai))->filter()->first(),
            ];
        });

        return $satuan->concat($racikan)->map(fn ($bagian) => implode(', ', array_filter($bagian)))->values()->all();
    }

    private function tindakLanjut(): array
    {
        $p = $this->visitation->asesmenPenunjang;
        $rencana = collect([self::teks($p?->standing_order)])
            ->concat($this->cppt->map(fn ($c) => self::teks($c->p)))->filter()->unique(fn ($t) => mb_strtolower($t));
        $instruksi = $this->cppt->map(fn ($c) => self::teks($c->instruksi))->filter()->unique()->reject(fn ($i) => $rencana->contains(fn ($r) => self::sama($r, $i)));

        // rtl: one of the form's choices (the imported rows hold a number there)
        $rtl = in_array($p?->rtl, ['Rawat Jalan', 'Rawat Inap', 'Rujuk'], true) ? $p->rtl : null;
        $rincian = match ($rtl) {
            'Rawat Inap' => [self::teks($p->ruang) ? 'ruang ' . $p->ruang : null, self::teks($p->dpip) ? 'DPJP ' . $p->dpip : null],
            'Rujuk' => [self::teks($p->rujuk_ke) ? 'ke ' . self::teks($p->rujuk_ke) : null, self::teks($p->rujuk_rs)],
            default => [],
        };
        $kontrol = $rtl === 'Rujuk' ? collect([self::teks($p->homecare), self::teks($p->tanggal_homecare) ? Carbon::parse($p->tanggal_homecare)->translatedFormat('j F Y') : null]) : collect();

        return self::baris([
            $rencana->concat($instruksi)->implode("\n"),
            'Anjuran' => self::teks($this->asesmen?->anjuran),
            // Rawat jalan is what this letter is about
            'Rencana tindak lanjut' => $rtl && $rtl !== 'Rawat Jalan' ? trim($rtl . ' ' . implode(', ', array_filter($rincian))) : null,
            'Dirujuk ke' => $rtl !== 'Rujuk' ? self::teks($p?->rujuk_rs) : null,
            'Kontrol' => $kontrol->filter()->implode(', '),
        ]);
    }
}
