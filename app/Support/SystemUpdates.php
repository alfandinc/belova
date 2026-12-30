<?php

namespace App\Support;

/**
 * Riwayat "Informasi Update" (topbar ⓘ button). One entry per release, NEWEST FIRST.
 *
 * To publish a new update:
 *  1. write its content in resources/views/partials/system_updates/{versi}.blade.php
 *  2. add an entry at the top of RILIS below.
 * The newest versi also drives the auto-open: every browser that has not seen it gets the modal once.
 */
class SystemUpdates
{
    public const RILIS = [
        ['versi' => '2026-12-30', 'judul' => 'Akuntansi: Jurnal Otomatis, Kas & Tutup Kasir 30/12/2026', 'tanggal' => '30 Des 2026'],
        ['versi' => '2026-12-29', 'judul' => 'Surat Sehat, Resume Medis & Kertas A4 / A5 29/12/2026', 'tanggal' => '29 Des 2026'],
        ['versi' => '2026-12-27', 'judul' => 'Stok Opname & Permintaan Lab 29/12/2026', 'tanggal' => '29 Des 2026'],
        ['versi' => '2026-12-25', 'judul' => 'Perbaikan Rawat Jalan, Asesmen & E-Resep 25/12/2026', 'tanggal' => '25 Des 2026'],
        ['versi' => '2026-12-22', 'judul' => 'Update Sistem 13/10 – 22/12/2026', 'tanggal' => '22 Des 2026'],
        ['versi' => '2026-10-12', 'judul' => 'Update Sistem 05/10 – 12/10/2026', 'tanggal' => '12 Okt 2026'],
        ['versi' => '2025-09-08', 'judul' => 'Update Sistem 08/09/2025', 'tanggal' => '8 Sep 2025'],
        ['versi' => '2025-06-26', 'judul' => 'Update Sistem 26/06/2025', 'tanggal' => '26 Jun 2025'],
    ];

    public static function semua(): array
    {
        return self::RILIS;
    }

    public static function terbaru(): array
    {
        return self::RILIS[0];
    }

    public static function cari(string $versi): ?array
    {
        foreach (self::RILIS as $rilis) {
            if ($rilis['versi'] === $versi) {
                return $rilis;
            }
        }
        return null;
    }

    public static function view(string $versi): string
    {
        return 'partials.system_updates.' . $versi;
    }
}
