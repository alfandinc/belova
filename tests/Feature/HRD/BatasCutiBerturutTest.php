<?php

namespace Tests\Feature\HRD;

use App\Helpers\HrdConfig;
use App\Models\HRD\Employee;
use App\Models\HRD\JatahLibur;
use App\Models\HRD\PengajuanLibur;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Runs on the local database inside a transaction that is rolled back; hrd_config.json is read from a temporary folder.
 * Run without the config / route cache:
 *   XDEBUG_MODE=off APP_CONFIG_CACHE=storage/x.php APP_ROUTES_CACHE=storage/y.php php artisan test tests/Feature/HRD
 */
class BatasCutiBerturutTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;
    private Employee $employee;
    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir() . '/belova-hrd-' . uniqid();
        File::makeDirectory($this->tmp . '/app', 0777, true);
        $this->app->useStoragePath($this->tmp);
        HrdConfig::setLeaveDailyCapacity(100);

        $this->employee = Employee::whereHas('user')->orderBy('id')->firstOrFail();
        $this->user = $this->employee->user;
        $this->employee->ensureJatahLibur();
        JatahLibur::where('employee_id', $this->employee->id)->update(['jatah_cuti_tahunan' => 30]);
        PengajuanLibur::where('employee_id', $this->employee->id)->delete();
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    private function hari(int $n): string
    {
        return today()->addDays(30 + $n)->toDateString();
    }

    private function ajukan(int $mulai, int $selesai)
    {
        return $this->withHeader('X-Requested-With', 'XMLHttpRequest')->postJson('/hrd/libur', [
            'jenis_libur' => 'cuti_tahunan', 'tanggal_mulai' => $this->hari($mulai), 'tanggal_selesai' => $this->hari($selesai), 'alasan' => 'tes',
        ]);
    }

    public function test_default_is_two_days(): void
    {
        $this->assertSame(2, HrdConfig::getLeaveMaxConsecutiveDays());
        $this->ajukan(0, 2)->assertStatus(422)->assertJsonFragment(['message' => 'Cuti/libur maksimal 2 hari berturut-turut. Anda mengajukan 3 hari.']);
        $this->ajukan(0, 1)->assertOk();
    }

    public function test_back_to_back_requests_count_as_one(): void
    {
        $this->ajukan(0, 1)->assertOk();
        $pesan = 'Cuti/libur maksimal 2 hari berturut-turut. Digabung dengan pengajuan Anda yang bersambung, totalnya menjadi 3 hari.';
        $this->ajukan(2, 2)->assertStatus(422)->assertJsonFragment(['message' => $pesan]);
        $this->ajukan(-1, -1)->assertStatus(422)->assertJsonFragment(['message' => $pesan]);
        $this->ajukan(3, 4)->assertOk(); // one working day in between
        // Fills the gap: 2 + 1 + 2 days
        $this->getJson('/hrd/libur/check-capacity?start=' . $this->hari(2) . '&end=' . $this->hari(2))
            ->assertOk()->assertJson(['consecutiveDays' => 5, 'maxConsecutiveDays' => 2]);
    }

    public function test_rejected_requests_do_not_count(): void
    {
        $this->ajukan(0, 1)->assertOk();
        PengajuanLibur::where('employee_id', $this->employee->id)->update(['status_manager' => 'ditolak']);
        $this->ajukan(2, 3)->assertOk();
    }

    public function test_setting_changes_or_removes_the_limit(): void
    {
        HrdConfig::setLeaveMaxConsecutiveDays(4);
        $this->ajukan(0, 4)->assertStatus(422);
        $this->ajukan(0, 3)->assertOk();
        HrdConfig::setLeaveMaxConsecutiveDays(0);
        $this->ajukan(10, 19)->assertOk();
    }

    public function test_hrd_saves_the_setting_and_others_cannot(): void
    {
        $url = '/hrd/master/jatah-libur/leave-capacity';
        $this->user->syncRoles(['Kasir']);
        $this->actingAs(User::find($this->user->id));
        $this->postJson($url, ['capacity' => 5, 'max_consecutive_days' => 9])->assertForbidden();

        $this->user->syncRoles(['Hrd']);
        $this->actingAs(User::find($this->user->id));
        $this->postJson($url, ['capacity' => 5, 'max_consecutive_days' => 3])->assertOk()->assertJson(['capacity' => 5, 'max_consecutive_days' => 3]);
        $this->getJson($url)->assertOk()->assertJson(['capacity' => 5, 'max_consecutive_days' => 3]);
        $this->postJson($url, ['capacity' => 5, 'max_consecutive_days' => -1])->assertStatus(422);
        $this->postJson($url, ['capacity' => 6])->assertOk()->assertJson(['capacity' => 6, 'max_consecutive_days' => 3]);

        $this->get('/hrd/libur')->assertOk()->assertSee('var maxBerturut = 3;', false);
        $this->get('/hrd/schedule')->assertOk()->assertSee('berturut-input', false);
    }
}
