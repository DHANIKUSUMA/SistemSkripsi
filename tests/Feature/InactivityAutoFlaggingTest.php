<?php

namespace Tests\Feature;

use App\Events\StatusKeaktifanBerubah;
use App\Models\Bimbingan;
use App\Models\Dosen;
use App\Models\KapasitasPembimbing;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanPembimbing;
use App\Models\User;
use App\Services\Skripsi\InactivityEvaluationService;
use App\Services\Skripsi\InactivityThresholdService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class InactivityAutoFlaggingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_boundary_value_analysis_classifies_inactivity_days_accurately(): void
    {
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        $cases = [
            13 => Mahasiswa::KEAKTIFAN_AKTIF,
            14 => Mahasiswa::KEAKTIFAN_PERINGATAN,
            15 => Mahasiswa::KEAKTIFAN_PERINGATAN,
            29 => Mahasiswa::KEAKTIFAN_PERINGATAN,
            30 => Mahasiswa::KEAKTIFAN_PASIF,
            31 => Mahasiswa::KEAKTIFAN_PASIF,
        ];

        $service = app(InactivityEvaluationService::class);

        foreach ($cases as $daysInactive => $expectedStatus) {
            $student = $this->createStudent();
            $student->aktivitas_terakhir_at = $now->subDays($daysInactive);
            $student->save();

            $result = $service->evaluateMahasiswa($student, $now);

            $this->assertSame($daysInactive, $result['hari_inaktif'], "Failed day count for {$daysInactive}");
            $this->assertSame($expectedStatus, $result['current_status'], "Failed status for {$daysInactive} days");
            $this->assertDatabaseHas('mahasiswa', [
                'id' => $student->id,
                'hari_inaktif' => $daysInactive,
                'status_keaktifan' => $expectedStatus,
            ]);
        }
    }

    public function test_inactivity_thresholds_are_read_from_configuration(): void
    {
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        app(InactivityThresholdService::class)->update(warningDays: 7, passiveDays: 21);

        $student = $this->createStudent();
        $student->aktivitas_terakhir_at = $now->subDays(7);
        $student->save();

        $result = app(InactivityEvaluationService::class)->evaluateMahasiswa($student, $now);

        $this->assertSame(Mahasiswa::KEAKTIFAN_PERINGATAN, $result['current_status']);
    }

    public function test_student_without_activity_uses_advisor_assignment_date_or_stays_active_if_unassigned(): void
    {
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        $unassignedStudent = $this->createStudent();
        $assignedStudentWithoutActivity = $this->createStudent();
        $advisor = $this->createAdvisor();
        $this->assignAdvisor(
            $assignedStudentWithoutActivity,
            $advisor,
            posisi: 1,
            tanggalPenetapan: $now->subDays(15)->toDateString()
        );

        $this->artisan('skripsi:evaluate-inactivity')
            ->assertExitCode(0);

        $this->assertDatabaseHas('mahasiswa', [
            'id' => $unassignedStudent->id,
            'status_keaktifan' => Mahasiswa::KEAKTIFAN_AKTIF,
            'hari_inaktif' => 0,
        ]);

        $this->assertDatabaseHas('mahasiswa', [
            'id' => $assignedStudentWithoutActivity->id,
            'status_keaktifan' => Mahasiswa::KEAKTIFAN_PERINGATAN,
            'hari_inaktif' => 15,
        ]);
    }

    public function test_scheduled_command_is_idempotent_and_dispatches_event_only_on_status_change(): void
    {
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);
        Event::fake([StatusKeaktifanBerubah::class]);

        $student = $this->createStudent();
        $student->aktivitas_terakhir_at = $now->subDays(32);
        $student->save();

        // First run transitions aktif -> pasif and dispatches event once.
        $this->artisan('skripsi:evaluate-inactivity')->assertExitCode(0);

        Event::assertDispatched(StatusKeaktifanBerubah::class, 1);
        Event::assertDispatched(StatusKeaktifanBerubah::class, function (StatusKeaktifanBerubah $event) use ($student): bool {
            return $event->mahasiswa->id === $student->id
                && $event->previousStatus === Mahasiswa::KEAKTIFAN_AKTIF
                && $event->currentStatus === Mahasiswa::KEAKTIFAN_PASIF
                && $event->hariInaktif === 32;
        });

        // Second run on same day keeps status pasif without duplicate event.
        $this->artisan('skripsi:evaluate-inactivity')->assertExitCode(0);

        Event::assertDispatched(StatusKeaktifanBerubah::class, 1);
    }

    public function test_login_and_viewing_pages_do_not_reset_inactivity_but_new_guidance_recalculates_status(): void
    {
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        $student = $this->createStudent(password: 'StudentPass123!');
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1, tanggalPenetapan: $now->subDays(40)->toDateString());

        $lastActivity = $now->subDays(31);
        $student->aktivitas_terakhir_at = $lastActivity;
        $student->save();

        $this->artisan('skripsi:evaluate-inactivity')->assertExitCode(0);
        $this->assertSame(Mahasiswa::KEAKTIFAN_PASIF, $student->fresh()->status_keaktifan);

        // Logging in and visiting dashboard / guidance page must NOT reset aktivitas_terakhir_at or status.
        $this->post('/login', [
            'email' => $student->user->email,
            'password' => 'StudentPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pasif')
            ->assertSee('31 hari sejak aktivitas');

        $this->get(route('mahasiswa.bimbingan.index'))->assertOk();

        $student->refresh();
        $this->assertSame(Mahasiswa::KEAKTIFAN_PASIF, $student->status_keaktifan);
        $this->assertSame(31, $student->hari_inaktif);
        $this->assertTrue($student->aktivitas_terakhir_at->equalTo($lastActivity));

        // Saving a new guidance record updates aktivitas_terakhir_at and immediately restores status to Aktif.
        Event::fake([StatusKeaktifanBerubah::class]);

        $this->post(route('mahasiswa.bimbingan.store'), [
            'pembimbing_skripsi_id' => $assignment->id,
            'tanggal_bimbingan' => $now->toDateString(),
            'topik' => 'Lanjutan Bab 3',
            'keterangan' => 'Melaporkan progres penyusunan metodologi.',
        ])->assertRedirect(route('mahasiswa.bimbingan.index'));

        $student->refresh();
        $this->assertSame(Mahasiswa::KEAKTIFAN_AKTIF, $student->status_keaktifan);
        $this->assertSame(0, $student->hari_inaktif);
        $this->assertTrue($student->aktivitas_terakhir_at->equalTo($now));

        Event::assertDispatched(StatusKeaktifanBerubah::class, function (StatusKeaktifanBerubah $event) use ($student): bool {
            return $event->mahasiswa->id === $student->id
                && $event->previousStatus === Mahasiswa::KEAKTIFAN_PASIF
                && $event->currentStatus === Mahasiswa::KEAKTIFAN_AKTIF;
        });

        // Status is consistently visible to Dosen and Korprodi.
        Bimbingan::where('mahasiswa_id', $student->id)->firstOrFail();

        $this->actingAs($advisor->user)
            ->get(route('dosen.bimbingan.index'))
            ->assertOk()
            ->assertSee('Aktif (0 hari)');

        $korprodi = User::factory()->create([
            'role' => 'korprodi',
            'program_studi' => $student->program_studi,
            'is_active' => true,
        ]);

        $this->actingAs($korprodi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pemantauan Status Keaktifan Mahasiswa')
            ->assertSee($student->user->name)
            ->assertSee('Aktif');
    }

    private function createStudent(string $password = 'password'): Mahasiswa
    {
        $user = User::factory()->create([
            'password' => $password,
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        return Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => fake()->unique()->numerify('########'),
            'program_studi' => 'Sistem Informasi',
            'angkatan' => 2022,
            'status_registrasi' => 'aktif',
        ])->load('user');
    }

    private function createAdvisor(): Dosen
    {
        $user = User::factory()->create([
            'email' => fake()->unique()->numerify('dosen####').'@trunojoyo.ac.id',
            'role' => 'dosen',
            'is_active' => true,
        ]);

        $advisor = Dosen::create([
            'user_id' => $user->id,
            'nidn' => fake()->unique()->numerify('##########'),
        ]);

        KapasitasPembimbing::create([
            'dosen_id' => $advisor->id,
            'kuota_maksimal' => 5,
            'is_available' => true,
        ]);

        return $advisor->load('user');
    }

    private function assignAdvisor(
        Mahasiswa $student,
        Dosen $advisor,
        int $posisi,
        string $tanggalPenetapan
    ): PembimbingSkripsi {
        $application = PengajuanPembimbing::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'posisi' => $posisi,
            'status' => 'approved',
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);

        return PembimbingSkripsi::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'posisi' => $posisi,
            'pengajuan_pembimbing_id' => $application->id,
            'tanggal_penetapan' => $tanggalPenetapan,
        ]);
    }
}
