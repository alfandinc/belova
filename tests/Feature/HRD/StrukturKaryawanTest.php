<?php

namespace Tests\Feature\HRD;

use App\Models\HRD\Division;
use App\Models\HRD\Employee;
use App\Models\HRD\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Modal Atasan & Bawahan on Data Karyawan. Runs on the local database inside a transaction that is rolled back.
 * Run without the config / route cache:
 *   XDEBUG_MODE=off APP_CONFIG_CACHE=storage/x.php APP_ROUTES_CACHE=storage/y.php php artisan test tests/Feature/HRD
 */
class StrukturKaryawanTest extends TestCase
{
    use DatabaseTransactions;

    private Position $kepala;
    private Position $koordinator;
    private Position $staf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::role('Hrd')->firstOrFail());

        $divisi = Division::firstOrFail();
        $this->kepala = $this->posisi('Uji Kepala', $divisi, null);
        $this->koordinator = $this->posisi('Uji Koordinator', $divisi, $this->kepala);
        $this->staf = $this->posisi('Uji Staf', $divisi, $this->koordinator);
    }

    private function posisi(string $nama, Division $divisi, ?Position $atasan): Position
    {
        $posisi = new Position(['name' => $nama, 'level' => 'Staff', 'is_active' => true]);
        if (Schema::hasColumn('hrd_position', 'division_id')) { // legacy column, still required locally
            $posisi->setAttribute('division_id', $divisi->id);
        }
        $posisi->save();
        $posisi->syncDivisionHierarchy([], [], [['division_id' => $divisi->id, 'parent_position_id' => $atasan?->id]]);

        return $posisi;
    }

    private function karyawan(string $nama, ?Position $posisi, string $status = 'tetap'): Employee
    {
        $employee = Employee::create(['nama' => $nama, 'status' => $status, 'tanggal_masuk' => '2024-01-01']);
        if ($posisi) {
            $employee->positions()->attach($posisi->id, ['is_primary' => 1]);
        }

        return $employee;
    }

    private function struktur(Employee $employee)
    {
        return $this->getJson("/hrd/employee/{$employee->id}/struktur");
    }

    public function test_atasan_dan_bawahan_langsung_saja(): void
    {
        $this->karyawan('Zz Kepala', $this->kepala);
        $koordinator = $this->karyawan('Zz Koordinator', $this->koordinator);
        $this->karyawan('Zz Staf Satu', $this->staf);
        $this->karyawan('Zz Staf Keluar', $this->staf, 'tidak aktif');

        $html = $this->struktur($koordinator)->assertOk()->json('html');
        $this->assertStringContainsString('Zz Kepala', $html);
        $this->assertStringContainsString('Zz Staf Satu', $html);
        $this->assertStringNotContainsString('Zz Staf Keluar', $html);
        $this->assertLessThan(strpos($html, 'Zz Staf Satu'), strpos($html, 'Zz Kepala'));

        // The top position only sees one level down
        $kepala = Employee::where('nama', 'Zz Kepala')->first();
        $html = $this->struktur($kepala)->assertOk()->json('html');
        $this->assertStringContainsString('Zz Koordinator', $html);
        $this->assertStringNotContainsString('Zz Staf Satu', $html);
        $this->assertStringContainsString('tidak memiliki atasan langsung', $html);
    }

    /** Text of one jabatan section of the modal. */
    private function bagian(string $html, Position $posisi): string
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $node = (new \DOMXPath($dom))->query('//*[@data-posisi="' . $posisi->id . '"]')->item(0);
        $this->assertNotNull($node, "Jabatan {$posisi->name} tidak ada di modal");

        return preg_replace('/\s+/', ' ', $node->textContent);
    }

    public function test_rangkap_jabatan_dikelompokkan_per_jabatan(): void
    {
        $divisi = Division::firstOrFail();
        $kepalaLain = $this->posisi('Uji Kepala Lain', $divisi, null);
        $jabatanLain = $this->posisi('Uji Jabatan Lain', $divisi, $kepalaLain);
        $jabatanKosong = $this->posisi('Uji Jabatan Kosong', $divisi, $this->posisi('Uji Atasan Kosong', $divisi, null));

        $this->karyawan('Zz Kepala', $this->kepala);
        // This atasan has a second jabatan that has nothing to do with the employee
        $this->karyawan('Zz Kepala Lain', $kepalaLain)->positions()->attach($this->staf->id, ['is_primary' => 0]);
        $rangkap = $this->karyawan('Zz Rangkap', $this->koordinator);
        $rangkap->positions()->attach([$jabatanLain->id => ['is_primary' => 0], $jabatanKosong->id => ['is_primary' => 0]]);

        $html = $this->struktur($rangkap)->assertOk()->json('html');

        $koordinator = $this->bagian($html, $this->koordinator);
        $this->assertStringContainsString('Zz Kepala Uji Kepala', $koordinator);
        $this->assertStringContainsString('Utama', $koordinator);
        // Bawahan of this jabatan only, shown with the jabatan that makes them bawahan
        $this->assertStringContainsString('Zz Kepala Lain Uji Staf', $koordinator);
        $this->assertStringNotContainsString('Uji Kepala Lain', $koordinator);

        $lain = $this->bagian($html, $jabatanLain);
        $this->assertStringContainsString('Zz Kepala Lain Uji Kepala Lain', $lain);
        $this->assertStringNotContainsString('Uji Staf', $lain);
        $this->assertStringNotContainsString('Utama', $lain);
        $this->assertStringContainsString('Tidak ada bawahan langsung', $lain);

        $this->assertStringContainsString('belum ada yang mengisi: Uji Atasan Kosong', $this->bagian($html, $jabatanKosong));
    }

    public function test_jabatan_atasan_dipegang_sendiri(): void
    {
        $rangkap = $this->karyawan('Zz Rangkap', $this->kepala);
        $rangkap->positions()->attach($this->koordinator->id, ['is_primary' => 0]);

        $html = $this->struktur($rangkap)->assertOk()->json('html');

        $this->assertStringContainsString('dipegang oleh karyawan ini sendiri', $this->bagian($html, $this->koordinator));
        $this->assertStringContainsString('tidak memiliki atasan langsung', $this->bagian($html, $this->kepala));
    }

    public function test_posisi_atasan_belum_terisi(): void
    {
        $html = $this->struktur($this->karyawan('Zz Staf', $this->staf))->assertOk()->json('html');

        $this->assertStringContainsString('Uji Koordinator', $html);
        $this->assertStringContainsString('belum ada yang mengisi', $html);
        $this->assertStringContainsString('Tidak ada bawahan langsung', $html);
    }

    public function test_karyawan_tanpa_posisi(): void
    {
        $html = $this->struktur($this->karyawan('Zz Tanpa Posisi', null))->assertOk()->json('html');

        $this->assertStringContainsString('belum punya posisi', $html);
    }

    public function test_hanya_role_yang_boleh_membuka_data_karyawan(): void
    {
        $employee = $this->karyawan('Zz Staf', $this->staf);
        $user = User::factory()->create();
        $user->assignRole('Employee');

        $this->actingAs($user);
        $this->assertNotSame(200, $this->struktur($employee)->status());
    }
}
