<?php

namespace App\Support;

use App\Models\ERM\Pasien;
use Carbon\Carbon;

/**
 * The patient's identity as printed on every letter (resume medis, surat diagnosa, istirahat, mondok, sehat, rujuk), so all
 * letters say the same. A value that is missing or cannot be right (birth date 1900-01-01 or in the future, a NIK that is
 * not 16 digits) is printed as '-', never as a wrong fact.
 */
class IdentitasPasien
{
    private const LABEL_EN = [
        'NIK' => 'National ID Number', 'Nomor SIM' => 'Driving License Number', 'Nomor Paspor' => 'Passport Number',
        'Nomor KIA' => 'Child ID Number', 'Identitas' => 'ID Number',
    ];

    /** Words in an address that stay in capitals; Roman numerals and single letters ("Blok A") do too */
    private const SINGKATAN = [
        'RT', 'RW', 'PT', 'CV', 'RS', 'RSUD', 'SD', 'SDN', 'SMP', 'SMPN', 'SMA', 'SMAN', 'SMK', 'SMKN', 'SPBU', 'TNI', 'AD', 'AU', 'AL',
        'DKI', 'DIY', 'NTB', 'NTT', 'UNS', 'UMS', 'UGM', 'UII', 'ISI', 'ATMI', 'LIPI', 'PKU', 'BPD', 'BRI', 'BNI', 'BCA', 'BTN', 'BSD', 'BCL',
        'JNE', 'SKH', 'KH', 'HOS', 'WR', 'MT', 'HR', 'AH', 'RM', 'RA',
    ];

    /**
     * @param Carbon $tanggal date of the letter; the age is the age on that day
     * @return array{nama: string, no_rm: string, label_id: string, no_id: string, lahir: string, umur: string, lahir_umur: string, gender: string, alamat: string, telp: string, pekerjaan: string}
     */
    public static function untuk(Pasien $pasien, Carbon $tanggal, bool $en = false): array
    {
        $lahir = self::lahir($pasien, $tanggal);
        $tglLahir = $lahir ? $lahir->locale($en ? 'en' : 'id')->translatedFormat($en ? 'F j, Y' : 'j F Y') : '-';
        $umur = $lahir ? self::umur($lahir, $tanggal, $en) : '-';
        $label = $pasien->identity_label ?? 'Identitas';

        return [
            'nama' => self::nama($pasien->nama),
            'no_rm' => str_pad((string) $pasien->id, 6, '0', STR_PAD_LEFT),
            'label_id' => $en ? (self::LABEL_EN[$label] ?? 'ID Number') : $label,
            'no_id' => self::nomorIdentitas($pasien),
            'lahir' => $tglLahir,
            'umur' => $umur,
            'lahir_umur' => $lahir ? "$tglLahir ($umur)" : '-',
            // erm_pasiens.gender holds 'Laki-laki' / 'Perempuan', or nothing for many older patients
            'gender' => match ($pasien->gender) {
                'Laki-laki' => $en ? 'Male' : 'Laki-laki',
                'Perempuan' => $en ? 'Female' : 'Perempuan',
                default => '-',
            },
            'alamat' => self::alamat($pasien->full_alamat),
            'telp' => self::telp($pasien->no_hp),
            'pekerjaan' => trim((string) $pasien->pekerjaan) ?: '-',
        ];
    }

    /** One space between words, a space after the title ("NY.SITI"), in capitals as on the KTP */
    private static function nama(?string $nama): string
    {
        $nama = trim((string) preg_replace('/\s+/u', ' ', (string) $nama));
        $nama = preg_replace('/^(TN|NY|NN|AN|BY|SDR|SDRI)\.(?=\S)/i', '$1. ', $nama);

        return $nama !== '' ? mb_strtoupper($nama) : '-';
    }

    /**
     * "JL. MAWAR II RT 01, KOTA SURAKARTA" as "Jl. Mawar II RT 01, Kota Surakarta". A word somebody already typed with both
     * capitals and small letters stays as it is.
     */
    private static function alamat(?string $alamat): string
    {
        $alamat = trim((string) preg_replace('/\s+/u', ' ', (string) $alamat));
        $alamat = preg_replace_callback("/\p{L}+(?:['’]\p{L}+)*/u", function (array $m) {
            $kata = $m[0];
            $besar = mb_strtoupper($kata);
            if ($kata !== $besar && $kata !== mb_strtolower($kata)) {
                return $kata;
            }
            if (mb_strlen($kata) === 1 || in_array($besar, self::SINGKATAN, true) || preg_match('/^X{0,3}(IX|IV|V?I{0,3})$/', $besar)) {
                return $besar;
            }

            return mb_substr($besar, 0, 1) . mb_strtolower(mb_substr($besar, 1));
        }, $alamat);
        // "DI Yogyakarta" (Daerah Istimewa) and Jl. DI Panjaitan
        $alamat = preg_replace('/\bDi (?=Yogyakarta|Panjaitan)/u', 'DI ', $alamat);

        return $alamat !== '' ? $alamat : '-';
    }

    private static function nomorIdentitas(Pasien $pasien): string
    {
        $nomor = preg_replace('/[\s.]+/', '', (string) $pasien->identity_number);
        // NIK and KIA have 16 digits; SIM and paspor differ per kind
        $benar = in_array($pasien->identity_document, [Pasien::IDENTITY_DOCUMENT_KTP, Pasien::IDENTITY_DOCUMENT_KIA], true)
            ? preg_match('/^\d{16}$/', $nomor) : preg_match('/^[A-Za-z0-9-]{6,}$/', $nomor);

        return $benar && !preg_match('/^(.)\1+$/', $nomor) ? $nomor : '-';
    }

    private static function lahir(Pasien $pasien, Carbon $tanggal): ?Carbon
    {
        if (!$pasien->tanggal_lahir) {
            return null;
        }
        $lahir = Carbon::parse($pasien->tanggal_lahir)->startOfDay();

        // 1900-01-01 was filled in for patients whose birth date was unknown
        return $lahir->toDateString() > '1900-01-01' && $lahir->lte($tanggal) ? $lahir : null;
    }

    /** Years; for a child under 5 also the months, for a baby the months or days */
    private static function umur(Carbon $lahir, Carbon $tanggal, bool $en): string
    {
        $d = $lahir->diff($tanggal);
        $kata = fn (int $n, string $id, string $eng) => $n . ' ' . ($en ? $eng . ($n === 1 ? '' : 's') : $id);
        if ($d->y >= 5) {
            return $kata($d->y, 'tahun', 'year');
        }
        if ($d->y > 0) {
            return $kata($d->y, 'tahun', 'year') . ($d->m ? ' ' . $kata($d->m, 'bulan', 'month') : '');
        }

        return $d->m > 0 ? $kata($d->m, 'bulan', 'month') : $kata($d->d, 'hari', 'day');
    }

    /** 62812... as 0812...; '-' for something that is no phone number */
    private static function telp(?string $telp): string
    {
        $angka = preg_replace('/^62/', '0', preg_replace('/\D/', '', (string) $telp));

        return strlen($angka) >= 9 && !preg_match('/^0*$/', $angka) ? $angka : '-';
    }
}
