<?php

namespace Tests\Feature\Akuntansi;

use App\Models\Akuntansi\Jurnal;
use App\Models\User;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PeriodeService;

class AksesTest extends AkuntansiTestCase
{
    private function masuk(string ...$role): void
    {
        $this->user->syncRoles($role);
        $this->actingAs(User::find($this->user->id));
    }

    private function draf(): Jurnal
    {
        return app(JurnalService::class)->simpan($this->isiJurnal(), $this->user);
    }

    public function test_other_roles_have_no_access(): void
    {
        $this->masuk('Kasir');
        foreach (['pengaturan', 'akun', 'jurnal', 'jurnal/data', 'pemetaan', "periode/{$this->bu->id}"] as $url) {
            $this->getJson("/akuntansi/{$url}")->assertForbidden();
        }
    }

    public function test_finance_fills_in_but_does_not_decide(): void
    {
        $this->masuk('Finance');
        $jurnal = $this->postJson('/akuntansi/jurnal', $this->isiJurnal())->assertOk()->json('id');
        $this->postJson("/akuntansi/jurnal/{$jurnal}/ajukan")->assertOk();
        $periode = app(PeriodeService::class)->tahun($this->bu, 2027)->first();
        $this->postJson("/akuntansi/jurnal/{$jurnal}/setujui")->assertForbidden();
        $this->postJson("/akuntansi/jurnal/{$jurnal}/tolak", ['alasan' => 'x'])->assertForbidden();
        $this->postJson("/akuntansi/jurnal/{$jurnal}/balik", ['alasan' => 'x', 'tanggal' => '2027-01-05'])->assertForbidden();
        $this->postJson("/akuntansi/periode/{$periode->id}/tutup")->assertForbidden();
        $this->postJson("/akuntansi/periode/{$periode->id}/buka", ['alasan' => 'x'])->assertForbidden();
        $this->postJson('/akuntansi/badan-usaha', [])->assertForbidden();
        $this->deleteJson("/akuntansi/unit/{$this->klinik->id}")->assertForbidden();
        $this->assertSame(Jurnal::MENUNGGU, Jurnal::find($jurnal)->status);
    }

    public function test_admin_pages_and_actions_work_over_http(): void
    {
        $this->masuk('Admin');
        $this->withoutExceptionHandling();
        foreach (['pengaturan', 'akun', 'jurnal'] as $url) {
            $this->get("/akuntansi/{$url}")->assertOk();
        }
        $this->withExceptionHandling();

        $jurnal = $this->draf();
        $this->postJson("/akuntansi/jurnal/{$jurnal->id}/ajukan")->assertOk();
        $this->postJson("/akuntansi/jurnal/{$jurnal->id}/setujui")->assertOk()->assertJsonFragment(['message' => 'Jurnal disetujui dengan nomor JU/US1/2027/01/0001.']);
        $this->deleteJson("/akuntansi/jurnal/{$jurnal->id}")->assertUnprocessable();
        $this->getJson("/akuntansi/jurnal/{$jurnal->id}")->assertOk()->assertJsonPath('baris.0.debit', '1500000.50')->assertJsonCount(3, 'riwayat');
        $this->getJson('/akuntansi/jurnal/data?draw=1&start=0&length=10&search[value]=sewa&order[0][column]=0&order[0][dir]=desc')->assertOk()
            ->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.nomor', 'JU/US1/2027/01/0001');
        $this->getJson('/akuntansi/akun/data')->assertOk()->assertJsonFragment(['saldo' => 1500000.5]);
        $this->getJson("/akuntansi/pemetaan?badan_usaha_id={$this->bu->id}")->assertOk()->assertJsonFragment(['ikut' => '4101 Pendapatan Tindakan']);
        $this->getJson("/akuntansi/saldo-awal/{$this->bu->id}")->assertOk()->assertJsonPath('jurnal', null);
        $this->getJson("/akuntansi/periode/{$this->bu->id}")->assertOk()->assertJsonCount(12, 'periode')->assertJsonPath('periode.0.disetujui', 1);
        $this->postJson("/akuntansi/jurnal/{$jurnal->id}/balik", ['tanggal' => '2027-01-06', 'alasan' => 'Dobel'])->assertOk();
    }

    public function test_opening_journal_is_not_edited_from_the_journal_form(): void
    {
        $this->masuk('Admin');
        $id = $this->postJson("/akuntansi/saldo-awal/{$this->bu->id}", ['baris' => [['akun_id' => $this->kas->akun_id, 'debit' => '1000']]])->assertOk()->json('id');
        $this->putJson("/akuntansi/jurnal/{$id}", $this->isiJurnal())->assertUnprocessable();
        $this->postJson('/akuntansi/jurnal', $this->isiJurnal(['jenis' => 'saldo_awal']))->assertUnprocessable();
    }

    public function test_old_addresses_lead_to_the_new_pages(): void
    {
        $this->masuk('Finance');
        $this->get('/finance/akun')->assertRedirect('/akuntansi/akun');
        $this->get('/finance/jurnal')->assertRedirect('/akuntansi/jurnal');
    }
}
