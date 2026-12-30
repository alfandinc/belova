<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Cek;
use App\Models\Akuntansi\Jurnal;
use App\Models\Akuntansi\RincianAwal;
use App\Models\Akuntansi\TutupKasir;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** The pages of stage 2 over HTTP, with who may do what. */
class HalamanTest extends TransaksiTestCase
{
    private function masuk(string ...$role): void
    {
        $this->user->syncRoles($role);
        $this->actingAs(User::find($this->user->id));
    }

    private function isiKeluar(array $ganti = []): array
    {
        return $ganti + ['jenis' => 'kas_keluar', 'kas_bank_id' => $this->kas->id, 'tanggal' => '2027-03-05', 'jumlah' => '150000.00', 'akun_id' => $this->akun('6104')->id, 'unit_id' => $this->klinik->id, 'keterangan' => 'Beli galon'];
    }

    public function test_pages_open(): void
    {
        $this->masuk('Admin');
        $this->withoutExceptionHandling();
        foreach (['kas', 'tutup-kasir', 'perlu-dicek', 'jurnal', 'pengaturan'] as $url) {
            $this->get("/akuntansi/{$url}")->assertOk();
        }
    }

    public function test_cash_out_with_a_photo_from_request_to_approval(): void
    {
        Storage::fake('local');
        $this->masuk('Finance');
        $this->post('/akuntansi/kas', $this->isiKeluar(['lampiran' => UploadedFile::fake()->image('nota.jpg')]), ['Accept' => 'application/json'])->assertOk();
        $j = Jurnal::where('jenis', 'kas_keluar')->firstOrFail();
        Storage::disk('local')->assertExists($j->lampiran);
        $this->get("/akuntansi/kas/lampiran/{$j->id}")->assertOk();
        $this->postJson('/akuntansi/kas', $this->isiKeluar(['jumlah' => '0']))->assertUnprocessable();
        $this->post('/akuntansi/kas', $this->isiKeluar(['lampiran' => UploadedFile::fake()->create('x.php', 1, 'text/php')]), ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->postJson('/akuntansi/kas/setujui', ['ids' => [$j->id]])->assertForbidden();
        $this->putJson("/akuntansi/jurnal/{$j->id}", $this->isiJurnal())->assertUnprocessable();

        $this->masuk('Admin');
        $this->getJson("/akuntansi/kas/{$this->bu->id}/ringkas")->assertOk()->assertJsonPath('menunggu.0.akun_id', $this->akun('6104')->id)->assertJsonPath('kas.0.saldo', 0);
        $this->postJson("/akuntansi/jurnal/{$j->id}/tolak", ['alasan' => 'Nota kurang'])->assertOk();
        $this->postJson("/akuntansi/kas/ubah/{$j->id}", $this->isiKeluar(['jumlah' => '125000']))->assertOk();
        $this->assertNotNull($j->fresh()->lampiran, 'the photo stays');
        $this->postJson('/akuntansi/kas/setujui', ['ids' => [$j->id]])->assertOk()->assertJsonPath('gagal', 0);
        $this->getJson("/akuntansi/kas/{$this->kas->id}/mutasi?dari=2027-03-01&sampai=2027-03-31")->assertOk()->assertJsonPath('akhir', -12500000)->assertJsonPath('baris.0.lampiran', true);
    }

    public function test_transfer_and_payout(): void
    {
        $this->masuk('Finance');
        $this->postJson('/akuntansi/kas/transfer', ['dari_id' => $this->kas->id, 'ke_id' => $this->bank->id, 'tanggal' => '2027-03-05', 'jumlah' => '200000', 'melunasi' => false])->assertOk();
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 100000]], ['payment_method' => 'qris']);
        $this->uang($id, '2027-03-05 10:00:00', 100000, 'qris');
        $this->proses($id);
        $r = $this->getJson("/akuntansi/kas/{$this->bu->id}/ringkas")->assertOk()->json('belum_cair.0');
        $this->postJson('/akuntansi/kas/cair', ['badan_usaha_id' => $this->bu->id, 'ke_id' => $this->bank->id, 'tanggal' => '2027-03-06', 'diterima' => '99300', 'baris' => [['akun_id' => $r['akun_id'], 'unit_id' => $r['unit_id'], 'kunci' => $r['kunci'], 'jumlah' => '100000']]])->assertOk();
        $this->assertSame(['1101' => -200000.0, '1102' => 299300.0, '4102' => -100000.0, '6112' => 700.0], $this->saldo());
        $this->postJson('/akuntansi/proses', ['pemetaan' => true])->assertForbidden();
        $this->postJson('/akuntansi/proses')->assertOk()->assertJsonFragment(['message' => 'Selesai. Semua transaksi sudah ada di buku.']);
    }

    public function test_money_given_back_lowers_the_payout(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 100000]], ['payment_method' => 'shopee']);
        $this->uang($id, '2027-03-05 10:00:00', 100000, 'shopee');
        $this->uang($id, '2027-03-07 10:00:00', 30000, 'shopee', 'out', 'Retur pembelian');
        $this->retur($id, '2027-03-07 10:00:00', 30000);
        $this->proses($id);
        $this->masuk('Finance');
        $baris = collect($this->getJson("/akuntansi/kas/{$this->bu->id}/ringkas")->json('belum_cair'));
        $this->assertSame([10000000, -3000000], $baris->pluck('sen')->all());
        $this->postJson('/akuntansi/kas/cair', ['badan_usaha_id' => $this->bu->id, 'ke_id' => $this->bank->id, 'tanggal' => '2027-03-10', 'diterima' => '68000',
            'baris' => $baris->map(fn ($b) => ['akun_id' => $b['akun_id'], 'unit_id' => $b['unit_id'], 'kunci' => $b['kunci'], 'jumlah' => $b['sen'] > 0 ? '100000' : null])->all()])->assertOk();
        $this->assertSame(['1102' => 68000.0, '4102' => -100000.0, '4109' => 30000.0, '6112' => 2000.0], $this->saldo());
    }

    public function test_kasir_only_counts_their_own_till(): void
    {
        $premiere = DB::table('erm_klinik')->where('nama', 'like', '%premiere%')->value('id');
        $this->assertSame($premiere, $this->klinik->klinik_id);
        $id = $this->invoice('2027-04-09 10:00:00', [['obat', 150000]]);
        $this->uang($id, '2027-04-09 10:00:00', 150000);
        $this->proses($id);

        $this->masuk('Kasir');
        foreach (['kas', 'perlu-dicek', 'jurnal', "kas/{$this->bu->id}/ringkas"] as $url) {
            $this->getJson("/akuntansi/{$url}")->assertForbidden();
        }
        $this->withSession(['clinic_choice' => 'dental'])->getJson("/akuntansi/tutup-kasir/{$this->kas->id}?tanggal=2027-04-09")->assertForbidden();
        $this->withSession(['clinic_choice' => 'premiere'])->get('/akuntansi/tutup-kasir')->assertOk()->assertSee('Kas Satu');
        $r = $this->getJson("/akuntansi/tutup-kasir/{$this->kas->id}?tanggal=2027-04-09")->assertOk()->assertJsonPath('tutup', null)->assertJsonPath('belum', ['2027-04-09']);
        $this->assertStringNotContainsString('15000000', $r->getContent(), 'the kasir does not see the answer first');

        $id = $this->postJson("/akuntansi/tutup-kasir/{$this->kas->id}", ['tanggal' => '2027-04-09', 'pecahan' => ['100000' => '1']])->assertOk()->assertJsonPath('tutup.selisih', -5000000)->json('tutup.id');
        $this->postJson("/akuntansi/tutup-kasir/{$id}/jelaskan", ['catatan' => 'Kembalian salah'])->assertOk();
        $this->postJson("/akuntansi/tutup-kasir/{$id}/setujui")->assertForbidden();
        $this->masuk('Admin');
        $this->postJson("/akuntansi/tutup-kasir/{$id}/setujui")->assertOk();
        $this->assertSame(TutupKasir::DISETUJUI, TutupKasir::find($id)->status);
    }

    public function test_issues_and_comparison(): void
    {
        $id = $this->invoice('2027-04-05 10:00:00', [['tindakan', 300000]]);
        $this->uang($id, '2027-04-05 10:00:00', 300000);
        $asuransi = $this->invoice('2027-04-06 10:00:00', [['lab', 200000]], ['payment_method' => 'asuransi_brilife', 'amount_paid' => 200000]);
        $this->uang($asuransi, '2027-04-06 10:00:00', 200000, 'asuransi_brilife');
        $this->masuk('Finance');
        $this->getJson('/akuntansi/perlu-dicek/banding?bulan=2027-04')->assertOk()->assertJsonPath('klinik.0.omset', 50000000)->assertJsonPath('klinik.0.omset_buku', 0)->assertJsonCount(2, 'beda');
        $this->postJson('/akuntansi/proses')->assertOk();
        $r = $this->getJson('/akuntansi/perlu-dicek/banding?bulan=2027-04')->assertOk()->assertJsonCount(0, 'beda');
        $this->assertSame([50000000, 30000000], [$r->json('klinik.0.omset_buku'), $r->json('klinik.0.uang_buku')]);

        $data = $this->getJson('/akuntansi/perlu-dicek/data')->assertOk()->json('baris');
        $this->assertContains('Asuransi ditandai lunas, uangnya belum tercatat', array_column($data, 'jenis'));
        $cek = Cek::where('kode', 'asuransi_lunas')->firstOrFail();
        $this->postJson("/akuntansi/perlu-dicek/{$cek->id}/terima", ['alasan' => 'x'])->assertForbidden();
        $this->masuk('Admin');
        $this->postJson("/akuntansi/perlu-dicek/{$cek->id}/terima", ['alasan' => 'Sudah dicatat'])->assertOk();
        $this->postJson('/akuntansi/proses')->assertOk();
        $this->assertNotNull($cek->fresh()->diterima_at);
        Cek::catat('pemetaan', 'invoice', $id, 'x', $this->bu->id);
        $this->postJson('/akuntansi/perlu-dicek/' . Cek::where('kode', 'pemetaan')->value('id') . '/terima', ['alasan' => 'x'])->assertUnprocessable();
    }

    public function test_cancelled_pairs_are_hidden_and_the_source_is_linked(): void
    {
        $id = $this->invoice('2027-03-05 10:00:00', [['obat', 100000]]);
        $kas = $this->uang($id, '2027-03-05 10:00:00', 100000);
        $this->proses($id);
        $this->ubah('finance_transactions', $kas, ['metode_bayar' => 'transfer']);
        $this->proses($id);
        $this->masuk('Finance');
        $this->getJson('/akuntansi/jurnal/data?draw=1&length=50')->assertOk()->assertJsonPath('recordsTotal', 2);
        $this->getJson('/akuntansi/jurnal/data?draw=1&length=50&batal=1')->assertOk()->assertJsonPath('recordsTotal', 4);
        $j = $this->berlaku($id)[0];
        $r = $this->getJson("/akuntansi/jurnal/{$j->id}")->assertOk()->assertJsonPath('otomatis', true)->assertJsonPath('riwayat.0.oleh', 'Sistem');
        $this->assertStringContainsString('/finance/billing/create/TES', $r->json('sumber'));
        $this->getJson("/akuntansi/kas/{$this->kas->id}/mutasi?dari=2027-03-01&sampai=2027-03-31")->assertOk()->assertJsonCount(0, 'baris')->assertJsonPath('akhir', 0);
    }

    public function test_opening_receivables(): void
    {
        // unpaid on 1 January, partly paid in January; and one of asuransi
        $satu = $this->invoice('2026-12-20 10:00:00', [['tindakan', 500000]], ['payment_method' => 'piutang', 'amount_paid' => 100000]);
        $this->uang($satu, '2026-12-20 10:00:00', 100000);
        $this->uang($satu, '2027-01-10 10:00:00', 150000, 'transfer', 'in', 'Pembayaran piutang');
        $this->piutang($satu, 400000);
        DB::table('finance_piutangs')->where('invoice_id', $satu)->update(['paid_amount' => 150000]);
        $dua = $this->invoice('2026-12-21 10:00:00', [['lab', 200000]], ['payment_method' => 'asuransi_brilife', 'amount_paid' => 0]);
        $this->piutang($dua, 200000, 'asuransi_brilife');
        $lunas = $this->invoice('2026-12-22 10:00:00', [['lab', 70000]]);
        $this->uang($lunas, '2026-12-22 10:00:00', 70000);

        $this->masuk('Finance');
        $r = $this->getJson("/akuntansi/rincian-awal/{$this->bu->id}")->assertOk();
        $baris = collect($r->json('piutang'))->whereIn('id', [$satu, $dua, $lunas])->pluck('nilai', 'id')->all();
        $this->assertSame([$satu => 40000000, $dua => 20000000], $baris);
        $this->assertSame($this->akun('1202')->id, collect($r->json('piutang'))->firstWhere('id', $dua)['akun_id']);
        $this->postJson("/akuntansi/rincian-awal/{$this->bu->id}", ['akun' => [$satu => $this->akun('1202')->id]])->assertOk();
        $this->assertSame($this->akun('1202')->id, RincianAwal::where(['jenis' => 'piutang', 'sumber_id' => $satu])->value('akun_id'));
        $this->postJson("/akuntansi/rincian-awal/{$this->bu->id}", ['akun' => [$satu => $this->akun('6101')->id]])->assertUnprocessable();
    }
}
