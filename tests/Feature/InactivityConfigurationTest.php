<?php

namespace Tests\Feature;

use App\Events\StatusKeaktifanBerubah;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\Skripsi\InactivityEvaluationService;
use App\Services\Skripsi\InactivityThresholdService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InactivityConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_proposal_defaults_when_no_persisted_configuration_exists(): void
    {
        DB::table('inactivity_configurations')->delete();

        $this->actingAs($this->createUser('admin'))
            ->get(route('admin.inactivity-configuration.index'))
            ->assertOk()
            ->assertSee('value="14"', false)
            ->assertSee('value="30"', false);

        $this->assertSame([
            'warning_days' => 14,
            'passive_days' => 30,
        ], app(InactivityThresholdService::class)->current());
    }

    public function test_admin_can_save_thresholds_and_the_next_pb08_evaluation_uses_them_idempotently(): void
    {
        Event::fake([StatusKeaktifanBerubah::class]);
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->put(route('admin.inactivity-configuration.update'), [
                'warning_days' => 7,
                'passive_days' => 21,
            ])
            ->assertRedirect(route('admin.inactivity-configuration.index'))
            ->assertSessionHas('success', 'Threshold auto-flagging berhasil diperbarui.');

        $this->assertDatabaseHas('inactivity_configurations', [
            'id' => 1,
            'warning_days' => 7,
            'passive_days' => 21,
        ]);
        $this->get(route('admin.inactivity-configuration.index'))
            ->assertOk()
            ->assertSee('value="7"', false)
            ->assertSee('value="21"', false);
        Event::assertNotDispatched(StatusKeaktifanBerubah::class);

        $student = $this->createStudent();
        $student->aktivitas_terakhir_at = now()->subDays(7);
        $student->save();

        $evaluation = app(InactivityEvaluationService::class);
        $result = $evaluation->evaluateMahasiswa($student);

        $this->assertSame(Mahasiswa::KEAKTIFAN_PERINGATAN, $result['current_status']);
        Event::assertDispatched(StatusKeaktifanBerubah::class, 1);

        $evaluation->evaluateMahasiswa($student->fresh());
        Event::assertDispatched(StatusKeaktifanBerubah::class, 1);
    }

    public function test_threshold_changes_do_not_duplicate_warning_notifications_for_the_same_inactivity_period(): void
    {
        $thresholds = app(InactivityThresholdService::class);
        $thresholds->update(warningDays: 7, passiveDays: 21);

        $student = $this->createStudent();
        $student->aktivitas_terakhir_at = now()->subDays(7);
        $student->save();

        $evaluation = app(InactivityEvaluationService::class);
        $evaluation->evaluateMahasiswa($student);
        $this->assertDatabaseCount('notifications', 1);

        $thresholds->update(warningDays: 8, passiveDays: 21);
        $evaluation->evaluateMahasiswa($student->fresh());

        $thresholds->update(warningDays: 7, passiveDays: 21);
        $evaluation->evaluateMahasiswa($student->fresh());

        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseCount('notification_deduplications', 1);
    }

    #[DataProvider('invalidThresholds')]
    public function test_admin_cannot_save_non_positive_or_inconsistent_thresholds(
        int $warningDays,
        int $passiveDays,
    ): void {
        $this->actingAs($this->createUser('admin'))
            ->from(route('admin.inactivity-configuration.index'))
            ->put(route('admin.inactivity-configuration.update'), [
                'warning_days' => $warningDays,
                'passive_days' => $passiveDays,
            ])
            ->assertRedirect(route('admin.inactivity-configuration.index'))
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('inactivity_configurations', [
            'id' => 1,
            'warning_days' => 14,
            'passive_days' => 30,
        ]);
    }

    public static function invalidThresholds(): array
    {
        return [
            'zero warning threshold' => [0, 30],
            'negative warning threshold' => [-1, 30],
            'zero passive threshold' => [7, 0],
            'negative passive threshold' => [7, -1],
            'reversed thresholds' => [30, 14],
            'equal thresholds' => [14, 14],
        ];
    }

    #[DataProvider('nonAdminRoles')]
    public function test_only_admin_can_access_threshold_configuration(string $role): void
    {
        $this->actingAs($this->createUser($role))
            ->get(route('admin.inactivity-configuration.index'))
            ->assertForbidden();

        $this->actingAs($this->createUser($role))
            ->put(route('admin.inactivity-configuration.update'), [
                'warning_days' => 7,
                'passive_days' => 21,
            ])
            ->assertForbidden();
    }

    public static function nonAdminRoles(): array
    {
        return [
            'mahasiswa' => ['mahasiswa'],
            'dosen' => ['dosen'],
            'korprodi' => ['korprodi'],
        ];
    }

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createStudent(): Mahasiswa
    {
        $user = $this->createUser('mahasiswa');

        return Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => fake()->unique()->numerify('########'),
            'program_studi' => 'Sistem Informasi',
            'angkatan' => 2022,
            'status_registrasi' => 'aktif',
        ]);
    }
}
