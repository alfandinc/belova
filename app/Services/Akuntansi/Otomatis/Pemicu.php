<?php

namespace App\Services\Akuntansi\Otomatis;

use App\Models\Akuntansi\BadanUsaha;
use App\Models\Akuntansi\Cek;
use App\Models\Finance\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Called by every action that takes, changes or cancels a payment. The journal is made right after the payment is
 * committed. Whatever goes wrong here stays here: a payment never fails, waits long or shows an error because of the books.
 * What is missed is made up for by the nightly run (ProsesService).
 */
class Pemicu
{
    public static function invoice(int|string|null $invoiceId): void
    {
        if (!$invoiceId) {
            return;
        }
        try {
            DB::afterCommit(fn () => self::jalankan((int) $invoiceId));
        } catch (\Throwable $e) {
            Log::error('Akuntansi: pemicu gagal', ['invoice_id' => $invoiceId, 'error' => $e->getMessage()]);
        }
    }

    public static function kunjungan(int|string|null $visitationId): void
    {
        try {
            self::invoice($visitationId ? Invoice::where('visitation_id', $visitationId)->orderByDesc('id')->value('id') : null);
        } catch (\Throwable $e) {
            Log::error('Akuntansi: pemicu gagal', ['visitation_id' => $visitationId, 'error' => $e->getMessage()]);
        }
    }

    private static function jalankan(int $invoiceId): void
    {
        $tunggu = null;
        try {
            if (!Cek::siap() || !BadanUsaha::where('is_active', true)->exists()) {
                return;
            }
            // The kasir never waits long for someone else's lock
            $tunggu = DB::selectOne('SELECT @@SESSION.innodb_lock_wait_timeout AS t')->t;
            DB::statement('SET SESSION innodb_lock_wait_timeout = 3');
            app(Selaras::class)->invoice($invoiceId);
        } catch (\Throwable $e) {
            self::gagal('invoice', $invoiceId, $e);
        } finally {
            if ($tunggu !== null) {
                try {
                    DB::statement('SET SESSION innodb_lock_wait_timeout = ' . (int) $tunggu);
                } catch (\Throwable) {
                }
            }
        }
    }

    /** Keep the failure where Finance sees it. */
    public static function gagal(string $type, int $id, \Throwable $e): void
    {
        $pesan = $e instanceof \Illuminate\Validation\ValidationException ? implode(' ', array_merge(...array_values($e->errors()))) : 'Kesalahan sistem, dicoba lagi otomatis malam ini.';
        Log::error('Akuntansi: jurnal otomatis gagal', ['sumber' => "{$type}:{$id}", 'error' => $e->getMessage()]);
        try {
            $nomor = $type === 'invoice' ? DB::table('finance_invoices as i')->leftJoin('erm_visitations as v', 'v.id', '=', 'i.visitation_id')->leftJoin('akuntansi_unit as u', 'u.klinik_id', '=', 'v.klinik_id')
                ->where('i.id', $id)->first(['i.invoice_number', 'i.transaction_date', 'u.badan_usaha_id']) : null;
            Cek::catat('galat', $type, $id, ($nomor ? "Invoice {$nomor->invoice_number}: " : "Paket #{$id}: ") . $pesan, $nomor?->badan_usaha_id, $nomor?->transaction_date ? substr($nomor->transaction_date, 0, 10) : null);
        } catch (\Throwable $e) {
            Log::error('Akuntansi: masalah tidak tercatat', ['sumber' => "{$type}:{$id}", 'error' => $e->getMessage()]);
        }
    }
}
