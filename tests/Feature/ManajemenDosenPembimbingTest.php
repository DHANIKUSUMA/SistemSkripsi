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
        $firstAvailableAdvisor = $this->createAdvisor(
            email: 'advisor.available1@trunojoyo.ac.id',
            quota: 3
        );
        $this->assignStudentTo($firstAvailableAdvisor, posisi: 1);
        $this->createPendingApplication($this->createStudent(), $firstAvailableAdvisor, posisi: 1);

        $secondAvailableAdvisor = $this->createAdvisor(
            email: 'advisor.available2@trunojoyo.ac.id',
            quota: 2
        );

        $fullAdvisor = $this->createAdvisor(
            email: 'advisor.full@trunojoyo.ac.id',
            quota: 1
        );
        $this->assignStudentTo($fullAdvisor, posisi: 2);

        $this->createAdvisor(
            email: 'advisor.unavailable@trunojoyo.ac.id',
            available: false
        );

        $this->actingAs($student->user)
            ->get(route('mahasiswa.pengajuan-pembimbing.index'))
            ->assertOk()
            ->assertSee('advisor.available1@trunojoyo.ac.id')
            ->assertSee('1 dari 3 mahasiswa')
            ->assertSee('advisor.available2@trunojoyo.ac.id')
            ->assertSee('Dosen Pembimbing 1')
            ->assertSee('Dosen Pembimbing 2')
            ->assertDontSee('advisor.full@trunojoyo.ac.id')
            ->assertDontSee('advisor.unavailable@trunojoyo.ac.id');
    }

    public function test_student_must_submit_two_distinct_advisors_together_and_cannot_resubmit_while_pending(): void
    {
        $student = $this->createStudent();
        $firstAdvisor = $this->createAdvisor();
        $secondAdvisor = $this->createAdvisor();
        $thirdAdvisor = $this->createAdvisor();

        // Missing Pembimbing 2 or picking identical advisor is rejected.
        $this->actingAs($student->user)
            ->post(route('mahasiswa.pengajuan-pembimbing.store'), [
                'dosen_pembimbing_1_id' => $firstAdvisor->id,
                'dosen_pembimbing_2_id' => $firstAdvisor->id,
            ])
            ->assertSessionHasErrors(['dosen_pembimbing_1_id', 'dosen_pembimbing_2_id']);

        $this->post(route('mahasiswa.pengajuan-pembimbing.store'), [
            'dosen_pembimbing_1_id' => $firstAdvisor->id,
            'dosen_pembimbing_2_id' => $secondAdvisor->id,
            'catatan_mahasiswa' => 'Topik skripsi sistem informasi.',
        ])
            ->assertRedirect(route('mahasiswa.pengajuan-pembimbing.index'));

        $this->post(route('mahasiswa.pengajuan-pembimbing.store'), [
            'dosen_pembimbing_1_id' => $thirdAdvisor->id,
            'dosen_pembimbing_2_id' => $secondAdvisor->id,
        ])->assertUnprocessable();

        $this->assertDatabaseCount('pengajuan_pembimbing', 2);
        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'mahasiswa_id' => $student->id,
            'dosen_id' => $firstAdvisor->id,
            'posisi' => 1,
            'status' => 'pending',
            'catatan_mahasiswa' => 'Topik skripsi sistem informasi.',
        ]);
        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'mahasiswa_id' => $student->id,
            'dosen_id' => $secondAdvisor->id,
            'posisi' => 2,
            'status' => 'pending',
            'catatan_mahasiswa' => 'Topik skripsi sistem informasi.',
        ]);
    }

    public function test_student_cannot_apply_if_fully_assigned_or_to_an_ineligible_advisor(): void
    {
        $assignedStudent = $this->createStudent();
        $assignedAdvisorOne = $this->createAdvisor();
        $assignedAdvisorTwo = $this->createAdvisor();
        $this->assignStudentTo($assignedAdvisorOne, $assignedStudent, posisi: 1);
        $this->assignStudentTo($assignedAdvisorTwo, $assignedStudent, posisi: 2);

        $this->actingAs($assignedStudent->user)
            ->post(route('mahasiswa.pengajuan-pembimbing.store'), [
                'dosen_pembimbing_1_id' => $assignedAdvisorOne->id,
                'dosen_pembimbing_2_id' => $assignedAdvisorTwo->id,
            ])
            ->assertUnprocessable();

        $student = $this->createStudent();
        $eligibleAdvisor = $this->createAdvisor();
        $unavailableAdvisor = $this->createAdvisor(available: false);
        $fullAdvisor = $this->createAdvisor(quota: 1);
        $this->assignStudentTo($fullAdvisor, posisi: 1);
        $externalAdvisor = $this->createAdvisor(email: 'advisor.external@example.com');

        $this->actingAs($student->user);

        foreach ([$unavailableAdvisor, $fullAdvisor, $externalAdvisor] as $ineligible) {
            $this->post(route('mahasiswa.pengajuan-pembimbing.store'), [
                'dosen_pembimbing_1_id' => $eligibleAdvisor->id,
                'dosen_pembimbing_2_id' => $ineligible->id,
            ])->assertUnprocessable();
        }

        $this->assertDatabaseMissing('pengajuan_pembimbing', [
            'mahasiswa_id' => $student->id,
            'status' => 'pending',
        ]);
    }

    public function test_both_advisors_can_approve_and_combined_quota_counts_both_positions(): void
    {
        $student = $this->createStudent();
        $advisorOne = $this->createAdvisor(quota: 1);
        $advisorTwo = $this->createAdvisor(quota: 1);
        $applicationOne = $this->createPendingApplication($student, $advisorOne, posisi: 1);
        $applicationTwo = $this->createPendingApplication($student, $advisorTwo, posisi: 2);

        $this->actingAs($advisorOne->user)
            ->get(route('dosen.pengajuan-pembimbing.index'))
            ->assertOk()
            ->assertSee('Pembimbing 1');

        $this->actingAs($advisorOne->user)
            ->patch(route('dosen.pengajuan-pembimbing.approve', $applicationOne->id))
            ->assertRedirect();

        $this->actingAs($advisorTwo->user)
            ->patch(route('dosen.pengajuan-pembimbing.approve', $applicationTwo->id))
            ->assertRedirect();

        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'id' => $applicationOne->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'id' => $applicationTwo->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('pembimbing_skripsi', [
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisorOne->id,
            'posisi' => 1,
            'pengajuan_pembimbing_id' => $applicationOne->id,
        ]);
        $this->assertDatabaseHas('pembimbing_skripsi', [
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisorTwo->id,
            'posisi' => 2,
            'pengajuan_pembimbing_id' => $applicationTwo->id,
        ]);

        // Combined quota: advisorTwo is now full (1/1 as Pembimbing 2) and cannot approve another student.
        $anotherStudent = $this->createStudent();
        $extraApplication = $this->createPendingApplication($anotherStudent, $advisorTwo, posisi: 1);

        $this->actingAs($advisorTwo->user)
            ->patch(route('dosen.pengajuan-pembimbing.approve', $extraApplication->id))
            ->assertUnprocessable();

        $this->patch(route('dosen.pengajuan-pembimbing.approve', $applicationTwo->id))
            ->assertUnprocessable();
        $this->assertDatabaseCount('pembimbing_skripsi', 2);
    }

    public function test_dosen_cannot_approve_when_capacity_is_full(): void
    {
        $advisor = $this->createAdvisor(quota: 1);
        $this->assignStudentTo($advisor, posisi: 2);

        $student = $this->createStudent();
        $application = $this->createPendingApplication($student, $advisor, posisi: 1);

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
        $application = $this->createPendingApplication($student, $advisor, posisi: 1);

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

    public function test_partial_rejection_requires_reason_and_allows_replacing_only_rejected_position(): void
    {
        $student = $this->createStudent();
        $firstAdvisor = $this->createAdvisor();
        $secondAdvisor = $this->createAdvisor();
        $replacementAdvisor = $this->createAdvisor();

        $this->actingAs($student->user)
            ->post(route('mahasiswa.pengajuan-pembimbing.store'), [
                'dosen_pembimbing_1_id' => $firstAdvisor->id,
                'dosen_pembimbing_2_id' => $secondAdvisor->id,
            ])
            ->assertRedirect();

        $app1 = PengajuanPembimbing::where('mahasiswa_id', $student->id)->where('posisi', 1)->firstOrFail();
        $app2 = PengajuanPembimbing::where('mahasiswa_id', $student->id)->where('posisi', 2)->firstOrFail();

        // Pembimbing 1 approves.
        $this->actingAs($firstAdvisor->user)
            ->patch(route('dosen.pengajuan-pembimbing.approve', $app1->id))
            ->assertRedirect();

        // Pembimbing 2 rejects (reason required).
        $this->actingAs($secondAdvisor->user)
            ->patch(route('dosen.pengajuan-pembimbing.reject', $app2->id), [])
            ->assertSessionHasErrors('alasan_penolakan');

        $this->patch(route('dosen.pengajuan-pembimbing.reject', $app2->id), [
            'alasan_penolakan' => 'Topik belum sesuai bidang keahlian.',
        ])->assertRedirect();

        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'id' => $app2->id,
            'status' => 'rejected',
            'alasan_penolakan' => 'Topik belum sesuai bidang keahlian.',
        ]);

        // Student sees approved Pembimbing 1, rejection reason, and replacement form for Pembimbing 2.
        $this->actingAs($student->user)
            ->get(route('mahasiswa.pengajuan-pembimbing.index'))
            ->assertOk()
            ->assertSee('Pilih Pengganti Pembimbing 2')
            ->assertSee('Topik belum sesuai bidang keahlian.');

        // Cannot pick firstAdvisor again for Pembimbing 2.
        $this->post(route('mahasiswa.pengajuan-pembimbing.store'), [
            'dosen_id' => $firstAdvisor->id,
        ])->assertUnprocessable();

        // Picking replacementAdvisor succeeds for Pembimbing 2.
        $this->post(route('mahasiswa.pengajuan-pembimbing.store'), [
            'dosen_id' => $replacementAdvisor->id,
        ])->assertRedirect(route('mahasiswa.pengajuan-pembimbing.index'));

        $this->assertDatabaseHas('pengajuan_pembimbing', [
            'mahasiswa_id' => $student->id,
            'dosen_id' => $replacementAdvisor->id,
            'posisi' => 2,
            'status' => 'pending',
        ]);
    }

    public function test_korprodi_cannot_reduce_quota_below_active_supervisions(): void
    {
        $advisor = $this->createAdvisor(quota: 2);
        $this->assignStudentTo($advisor, posisi: 1);
        $this->assignStudentTo($advisor, posisi: 2);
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
        $application = $this->createPendingApplication($student, $otherAdvisor, posisi: 1);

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

    private function createPendingApplication(Mahasiswa $student, Dosen $advisor, int $posisi = 1): PengajuanPembimbing
    {
        return PengajuanPembimbing::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'posisi' => $posisi,
            'status' => 'pending',
            'catatan_mahasiswa' => null,
            'tanggal_pengajuan' => now(),
        ]);
    }

    private function assignStudentTo(Dosen $advisor, ?Mahasiswa $student = null, int $posisi = 1): void
    {
        $student ??= $this->createStudent();
        $application = PengajuanPembimbing::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'posisi' => $posisi,
            'status' => 'approved',
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);

        PembimbingSkripsi::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'posisi' => $posisi,
            'pengajuan_pembimbing_id' => $application->id,
            'tanggal_penetapan' => now()->toDateString(),
        ]);
    }
}
