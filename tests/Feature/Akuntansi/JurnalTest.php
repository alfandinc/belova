<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Akun;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\Riwayat;
use App\Services\Akuntansi\AkunService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanService;

class JurnalTest extends AkuntansiTestCase
{
    private JurnalService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(JurnalService::class);
    }

    public function test_number_is_given_on_approval_and_has_no_gaps(): void
    {
        $draf = $this->service->simpan($this->isiJurnal(), $this->user);
        $this->assertNull($draf->nomor);
        $this->service->hapus($draf, $this->user);

        $this->assertSame('JU/US1/2027/01/0001', $this->disetujui()->nomor);
        $this->assertSame('JU/US1/2027/01/0002', $this->disetujui()->nomor);
        $this->assertSame('JU/US1/2027/02/0001', $this->disetujui(['tanggal' => '2027-02-01'])->nomor);
        $this->assertSame('JP/US1/2027/01/0001', $this->disetujui(['jenis' => 'penyesuaian'])->nomor);
    }

    public function test_unbalanced_draft_can_be_kept_but_not_submitted(): void
    {
        $data = $this->isiJurnal();
        $data['baris'][1]['kredit'] = '1500000.49';
        $jurnal = $this->service->simpan($data, $this->user);
        $this->assertSame(Jurnal::DRAF, $jurnal->status);
        $this->assertDitolak('belum sama', fn () => $this->service->ajukan($jurnal, $this->user));
    }

    public function test_amounts_are_exact_cents(): void
    {
        $data = $this->isiJurnal();
        $data['baris'] = [
            ['akun_id' => $this->akun('6104')->id, 'unit_id' => $this->klinik->id, 'debit' => '0.1'],
            ['akun_id' => $this->akun('6105')->id, 'unit_id' => $this->klinik->id, 'debit' => '0.2'],
            ['akun_id' => $this->kas->akun_id, 'kredit' => '0.3'],
        ];
        $this->assertSame('0.30', $this->disetujui($data)->fresh()->total);

        foreach (['1.005', '-5', '1.500.000', '1e9', '99999999999999'] as $salah) {
            $data['baris'][0]['debit'] = $salah;
            $this->assertDitolak('ominal', fn () => $this->service->simpan($data, $this->user));
        }
    }

    public function test_lines_must_make_sense(): void
    {
        $lain = $this->badanUsaha('Usaha Dua', 'US2');
        $kasLain = $this->kasBank($lain, 'Kas Dua');
        $beban = $this->akun('6104')->id;
        $kasus = [
            'akun induk' => ['akun_id' => $this->akun('6100')->id, 'unit_id' => $this->klinik->id, 'debit' => '10'],
            'milik badan usaha lain' => ['akun_id' => $kasLain->akun_id, 'debit' => '10'],
            'unit Umum milik badan usaha lain' => ['akun_id' => $beban, 'unit_id' => $lain->unit()->first()->id, 'debit' => '10'],
            'debit atau kredit saja' => ['akun_id' => $beban, 'unit_id' => $this->klinik->id, 'debit' => '10', 'kredit' => '10'],
            'nominal belum diisi' => ['akun_id' => $beban, 'unit_id' => $this->klinik->id],
            'akun belum dipilih' => ['akun_id' => '', 'debit' => '10'],
            'tidak ditemukan' => ['akun_id' => 999999999, 'debit' => '10'],
        ];
        foreach ($kasus as $pesan => $baris) {
            $this->assertDitolak($pesan, fn () => $this->service->simpan($this->isiJurnal(['baris' => [$baris, ['akun_id' => $this->kas->akun_id, 'kredit' => '10']]]), $this->user));
        }
        $this->assertDitolak('pilih unit', fn () => $this->disetujui(['baris' => [['akun_id' => $beban, 'debit' => '10'], ['akun_id' => $this->kas->akun_id, 'kredit' => '10']]]));
    }

    public function test_account_deactivated_after_submitting_blocks_approval(): void
    {
        $jurnal = $this->service->ajukan($this->service->simpan($this->isiJurnal(), $this->user), $this->user);
        Akun::where('kode', '6104')->update(['is_active' => false]);
        $this->assertDitolak('6104 Beban Sewa tidak aktif', fn () => $this->service->setujui($jurnal, $this->user));
        $this->assertNull($jurnal->fresh()->nomor);
    }

    public function test_approved_journal_never_changes(): void
    {
        $jurnal = $this->disetujui();
        $this->assertDitolak('tidak bisa diubah', fn () => $this->service->simpan($this->isiJurnal(), $this->user, $jurnal));
        $this->assertDitolak('tidak bisa dihapus', fn () => $this->service->hapus($jurnal, $this->user));
        $this->assertDitolak('tidak sedang menunggu', fn () => $this->service->setujui($jurnal, $this->user));
    }

    public function test_rejected_journal_can_be_fixed_and_submitted_again(): void
    {
        $jurnal = $this->service->ajukan($this->service->simpan($this->isiJurnal(), $this->user), $this->user);
        $this->assertDitolak('sedang menunggu', fn () => $this->service->hapus($jurnal, $this->user));
        $this->assertDitolak('Alasan', fn () => $this->service->tolak($jurnal, $this->user, ' '));
        $this->service->tolak($jurnal, $this->user, 'Salah akun');
        $this->assertSame('Salah akun', $jurnal->fresh()->alasan_tolak);

        $this->service->simpan($this->isiJurnal(['keterangan' => 'Benar']), $this->user, $jurnal->fresh());
        $jurnal = $this->service->setujui($this->service->ajukan($jurnal->fresh(), $this->user), $this->user);
        $this->assertNull($jurnal->alasan_tolak);
        $this->assertSame(['dibuat', 'diajukan', 'ditolak', 'diubah', 'diajukan', 'disetujui'], Riwayat::where(['objek_type' => 'jurnal', 'objek_id' => $jurnal->id])->orderBy('id')->pluck('aksi')->all());
    }

    public function test_reversal_brings_the_balance_back_to_zero_once(): void
    {
        $jurnal = $this->disetujui();
        $saldo = app(AkunService::class)->saldo($this->bu->id);
        $this->assertSame(150000050, $saldo[$this->akun('6104')->id]);
        $this->assertSame(150000050, $saldo[$this->akun('6100')->id], 'the parent is the sum of its accounts');
        $this->assertSame(-150000050, $saldo[$this->kas->akun_id]);

        // an account that is inactive by now does not stand in the way
        app(PengaturanService::class)->simpanKasBank($this->isiKas($this->bu, 'Kas Satu', false), $this->user, $this->kas);
        $this->assertDitolak('sebelum tanggal', fn () => $this->service->balik($jurnal, '2027-01-04', $this->user, 'x'));
        $pembalik = $this->service->balik($jurnal, '2027-02-03', $this->user, 'Dobel');
        $this->assertSame('JB/US1/2027/02/0001', $pembalik->nomor);
        $this->assertSame([0], array_values(array_unique(app(AkunService::class)->saldo())));

        $this->assertDitolak('sudah pernah dibalik', fn () => $this->service->balik($jurnal, '2027-02-03', $this->user, 'Lagi'));
        $this->assertDitolak('tidak bisa dibalik lagi', fn () => $this->service->balik($pembalik, '2027-02-03', $this->user, 'Lagi'));
    }

    public function test_drafts_do_not_count_in_balances(): void
    {
        $this->service->ajukan($this->service->simpan($this->isiJurnal(), $this->user), $this->user);
        $this->assertSame(0, app(AkunService::class)->saldo()[$this->kas->akun_id]);
    }
}
