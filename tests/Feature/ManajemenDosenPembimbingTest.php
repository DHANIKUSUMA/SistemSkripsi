<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\KapasitasPembimbing;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanPembimbing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenDosenPembimbingTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_available_advisors_with_active_counts_and_quotas(): void
    {
        $student = $this->createStudent();
        $availableAdvisor = $this->createAdvisor(
            email: 'advisor.available@trunojoyo.ac.id',
            quota: 3
        );
        $this->assignStudentTo($availableAdvisor);
        $this->createPendingApplication($this->createStudent(), $availableAdvisor);

        $fullAdvisor = $this->createAdvisor(
            email: 'advisor.full@trunojoyo.ac.id',
            quota: 1
        );
        $this->assignStudentTo($fullAdvisor);

        $unavailableAdvisor = $this->createAdvisor(
            email: 'advisor.unavailable@trunojoyo.ac.id',
            available: false
        );

        $this->actingAs($student->user)
            ->get(route('mahasiswa.pengajuan-pembimbing.index'))
            ->assertOk()
            ->assertSee('advisor.available@trunojoyo.ac.id')
            ->assertSee('1 dari 3 mahasiswa')
            ->assertDontSee('advisor.full@trunojoyo.ac.id')
            ->assertDontSee('advisor.unavailable@trunojoyo.ac.id');
    }

    public function test_student_can_submit_only_one_pending_application(): void
    {
        $student = $this->createStudent();
        $firstAdvisor = $this->createAdvisor();
        $secondAdvisor = $this->createAdvisor();

        $this->actingAs($student->user)
            ->post(route('mahasiswa.pengajuan-pembimbing.store'), [
                'dosen_id' => $firstAdvisor->id,
                'catatan_mahasiswa' => 'Topik skripsi sistem informasi.',
            ])
            ->assertRedirect(route('mahasiswa.pengajuan-pembimbing.index'));

        $this->post(route('mahasiswa.pengajuan-pembimbing.store'), [
            'dosen_id' => $secondAdvisor->id,
        ])->assertUnprocessable();

        $this->assertDatabaseCount('pengajuan_pembimbing', 1);
        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'mahasiswa_id' => $student->id,
            'dosen_id' => $firstAdvisor->id,
            'status' => 'pending',
            'catatan_mahasiswa' => 'Topik skripsi sistem informasi.',
        ]);
    }

    public function test_student_cannot_apply_if_assigned_or_to_an_ineligible_advisor(): void
    {
        $assignedStudent = $this->createStudent();
        $assignedAdvisor = $this->createAdvisor();
        $this->assignStudentTo($assignedAdvisor, $assignedStudent);

        $this->actingAs($assignedStudent->user)
            ->post(route('mahasiswa.pengajuan-pembimbing.store'), [
                'dosen_id' => $assignedAdvisor->id,
            ])
            ->assertUnprocessable();

        $student = $this->createStudent();
        $unavailableAdvisor = $this->createAdvisor(available: false);
        $fullAdvisor = $this->createAdvisor(quota: 1);
        $this->assignStudentTo($fullAdvisor);
        $externalAdvisor = $this->createAdvisor(email: 'advisor.external@example.com');

        $this->actingAs($student->user);

        foreach ([$unavailableAdvisor, $fullAdvisor, $externalAdvisor] as $advisor) {
            $this->post(route('mahasiswa.pengajuan-pembimbing.store'), [
                'dosen_id' => $advisor->id,
            ])->assertUnprocessable();
        }

        $this->assertDatabaseMissing('pengajuan_pembimbing', [
            'mahasiswa_id' => $student->id,
            'status' => 'pending',
        ]);
    }

    public function test_dosen_can_approve_pending_application_and_create_assignment(): void
    {
        $student = $this->createStudent();
        $advisor = $this->createAdvisor(quota: 1);
        $application = $this->createPendingApplication($student, $advisor);

        $this->actingAs($advisor->user)
            ->patch(route('dosen.pengajuan-pembimbing.approve', $application->id))
            ->assertRedirect();

        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'id' => $application->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('pembimbing_skripsi', [
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'pengajuan_pembimbing_id' => $application->id,
        ]);

        $this->patch(route('dosen.pengajuan-pembimbing.approve', $application->id))
            ->assertUnprocessable();
        $this->assertDatabaseCount('pembimbing_skripsi', 1);
    }

    public function test_dosen_cannot_approve_when_capacity_is_full(): void
    {
        $advisor = $this->createAdvisor(quota: 1);
        $this->assignStudentTo($advisor);

        $student = $this->createStudent();
        $application = $this->createPendingApplication($student, $advisor);

        $this->actingAs($advisor->user)
            ->patch(route('dosen.pengajuan-pembimbing.approve', $application->id))
            ->assertUnprocessable();

        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'id' => $application->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('pembimbing_skripsi', 1);
    }

    public function test_dosen_cannot_approve_when_not_available(): void
    {
        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $application = $this->createPendingApplication($student, $advisor);

        $advisor->kapasitasPembimbing()->update(['is_available' => false]);

        $this->actingAs($advisor->user)
            ->patch(route('dosen.pengajuan-pembimbing.approve', $application->id))
            ->assertUnprocessable();

        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'id' => $application->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('pembimbing_skripsi', [
            'mahasiswa_id' => $student->id,
        ]);
    }

    public function test_rejection_requires_a_reason_and_preserves_history_for_resubmission(): void
    {
        $student = $this->createStudent();
        $firstAdvisor = $this->createAdvisor();
        $secondAdvisor = $this->createAdvisor();
        $application = $this->createPendingApplication($student, $firstAdvisor);

        $this->actingAs($firstAdvisor->user)
            ->patch(route('dosen.pengajuan-pembimbing.reject', $application->id), [])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->patch(route('dosen.pengajuan-pembimbing.reject', $application->id), [
            'alasan_penolakan' => 'Topik belum sesuai bidang keahlian.',
        ])->assertRedirect();

        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'id' => $application->id,
            'status' => 'rejected',
            'alasan_penolakan' => 'Topik belum sesuai bidang keahlian.',
        ]);

        $this->actingAs($student->user)
            ->post(route('mahasiswa.pengajuan-pembimbing.store'), [
                'dosen_id' => $secondAdvisor->id,
            ])
            ->assertRedirect(route('mahasiswa.pengajuan-pembimbing.index'));

        $this->assertDatabaseCount('pengajuan_pembimbing', 2);
        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'id' => $application->id,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'mahasiswa_id' => $student->id,
            'dosen_id' => $secondAdvisor->id,
            'status' => 'pending',
        ]);
    }

    public function test_korprodi_cannot_reduce_quota_below_active_supervisions(): void
    {
        $advisor = $this->createAdvisor(quota: 2);
        $this->assignStudentTo($advisor);
        $this->assignStudentTo($advisor);
        $coordinator = User::factory()->create([
            'role' => 'korprodi',
            'is_active' => true,
        ]);

        $this->actingAs($coordinator)
            ->put(route('korprodi.kapasitas-pembimbing.update', $advisor->id), [
                'kuota_maksimal' => 1,
                'is_available' => 1,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('kapasitas_pembimbing', [
            'dosen_id' => $advisor->id,
            'kuota_maksimal' => 2,
        ]);

        $this->put(route('korprodi.kapasitas-pembimbing.update', $advisor->id), [
            'kuota_maksimal' => 3,
            'is_available' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('kapasitas_pembimbing', [
            'dosen_id' => $advisor->id,
            'kuota_maksimal' => 3,
            'is_available' => 0,
        ]);
    }

    public function test_role_and_advisor_ownership_restrict_feature_access(): void
    {
        $student = $this->createStudent();
        $owner = $this->createAdvisor();
        $otherAdvisor = $this->createAdvisor();
        $application = $this->createPendingApplication($student, $otherAdvisor);

        $this->actingAs($student->user)
            ->get(route('dosen.pengajuan-pembimbing.index'))
            ->assertForbidden();

        $this->actingAs($owner->user)
            ->patch(route('dosen.pengajuan-pembimbing.approve', $application->id))
            ->assertNotFound();

        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'id' => $application->id,
            'status' => 'pending',
        ]);

        $this->actingAs($owner->user)
            ->get(route('korprodi.kapasitas-pembimbing.index'))
            ->assertForbidden();
    }

    private function createStudent(): Mahasiswa
    {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        return Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => fake()->unique()->numerify('########'),
            'program_studi' => 'Sistem Informasi',
            'angkatan' => 2022,
            'status_registrasi' => 'aktif',
        ]);
    }

    private function createAdvisor(
        ?string $email = null,
        int $quota = 3,
        bool $available = true
    ): Dosen {
        $user = User::factory()->create([
            'email' => $email ?? fake()->unique()->numerify('dosen####').'@trunojoyo.ac.id',
            'role' => 'dosen',
            'is_active' => true,
        ]);
        $advisor = Dosen::create([
            'user_id' => $user->id,
            'nidn' => fake()->unique()->numerify('##########'),
        ]);

        KapasitasPembimbing::create([
            'dosen_id' => $advisor->id,
            'kuota_maksimal' => $quota,
            'is_available' => $available,
        ]);

        return $advisor->load('user');
    }

    private function createPendingApplication(Mahasiswa $student, Dosen $advisor): PengajuanPembimbing
    {
        return PengajuanPembimbing::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'status' => 'pending',
            'catatan_mahasiswa' => null,
            'tanggal_pengajuan' => now(),
        ]);
    }

    private function assignStudentTo(Dosen $advisor, ?Mahasiswa $student = null): void
    {
        $student ??= $this->createStudent();
        $application = PengajuanPembimbing::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'status' => 'approved',
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);

        PembimbingSkripsi::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'pengajuan_pembimbing_id' => $application->id,
            'tanggal_penetapan' => now()->toDateString(),
        ]);
    }
}
