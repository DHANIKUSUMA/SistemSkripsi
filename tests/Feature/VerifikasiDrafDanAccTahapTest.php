<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DrafRevisi;
use App\Models\KapasitasPembimbing;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanPembimbing;
use App\Models\PengajuanTahapSkripsi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifikasiDrafDanAccTahapTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_advisor_can_verify_draft_with_revision_notes_or_acc_and_student_can_read_notes(): void
    {
        Storage::fake(DrafRevisi::PRIVATE_DISK);

        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        $drafV1 = $this->createDraft($student, $assignment, versi: 1, fileName: 'draf-v1.pdf');

        // Requesting revision without notes fails validation.
        $this->actingAs($advisor->user)
            ->patch(route('dosen.draf-revisi.verify', $drafV1), [
                'keputusan' => DrafRevisi::STATUS_NEEDS_REVISION,
            ])
            ->assertSessionHasErrors('catatan_revisi');

        // Requesting revision with notes saves notes and shows them to student.
        $this->patch(route('dosen.draf-revisi.verify', $drafV1), [
            'keputusan' => DrafRevisi::STATUS_NEEDS_REVISION,
            'catatan_revisi' => 'Perbaiki tinjauan pustaka pada Bab 2.',
        ])->assertRedirect();

        $this->assertDatabaseHas('draf_revisi', [
            'id' => $drafV1->id,
            'status' => DrafRevisi::STATUS_NEEDS_REVISION,
            'catatan_revisi' => 'Perbaiki tinjauan pustaka pada Bab 2.',
            'diverifikasi_oleh_dosen_id' => $advisor->id,
        ]);
        $this->assertNotNull($drafV1->fresh()->tanggal_verifikasi);

        // Duplicate decision on already decided draft is blocked.
        $this->patch(route('dosen.draf-revisi.verify', $drafV1), [
            'keputusan' => DrafRevisi::STATUS_APPROVED,
        ])->assertUnprocessable();

        $this->actingAs($student->user)
            ->get(route('mahasiswa.bimbingan.index'))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee('Perbaiki tinjauan pustaka pada Bab 2.');

        // New draft version v2 can be approved (ACC).
        $drafV2 = $this->createDraft($student, $assignment, versi: 2, fileName: 'draf-v2.pdf');

        $this->actingAs($advisor->user)
            ->patch(route('dosen.draf-revisi.verify', $drafV2), [
                'keputusan' => DrafRevisi::STATUS_APPROVED,
                'catatan_revisi' => 'Sudah siap untuk seminar proposal.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('draf_revisi', [
            'id' => $drafV2->id,
            'status' => DrafRevisi::STATUS_APPROVED,
            'catatan_revisi' => 'Sudah siap untuk seminar proposal.',
            'diverifikasi_oleh_dosen_id' => $advisor->id,
        ]);
    }

    public function test_single_advisor_acc_advances_phase_from_seminar_proposal_to_sidang_without_requiring_both_advisors(): void
    {
        $student = $this->createStudent();
        $advisorOne = $this->createAdvisor();
        $advisorTwo = $this->createAdvisor();
        $assignmentOne = $this->assignAdvisor($student, $advisorOne, posisi: 1);
        $assignmentTwo = $this->assignAdvisor($student, $advisorTwo, posisi: 2);

        $approvedDraft = $this->createDraft(
            $student,
            $assignmentOne,
            versi: 1,
            status: DrafRevisi::STATUS_APPROVED
        );

        // Student submits Seminar Proposal ACC request to Pembimbing 1.
        $this->actingAs($student->user)
            ->post(route('mahasiswa.pengajuan-tahap.store'), [
                'pembimbing_skripsi_id' => $assignmentOne->id,
                'tahap' => PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL,
                'draf_revisi_id' => $approvedDraft->id,
                'catatan_mahasiswa' => 'Mohon ACC seminar proposal.',
            ])
            ->assertRedirect(route('mahasiswa.bimbingan.index'));

        $semproRequest = PengajuanTahapSkripsi::where('mahasiswa_id', $student->id)
            ->where('tahap', PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL)
            ->firstOrFail();

        // Pembimbing 1 approves alone -> phase immediately advances to acc_seminar_proposal.
        $this->actingAs($advisorOne->user)
            ->patch(route('dosen.pengajuan-tahap.approve', $semproRequest))
            ->assertRedirect();

        $this->assertDatabaseHas('pengajuan_tahap_skripsi', [
            'id' => $semproRequest->id,
            'status' => PengajuanTahapSkripsi::STATUS_APPROVED,
            'diputuskan_oleh_dosen_id' => $advisorOne->id,
        ]);
        $this->assertSame(Mahasiswa::TAHAP_ACC_SEMINAR_PROPOSAL, $student->fresh()->tahap_skripsi);

        // Duplicate approve request is rejected without duplicate decision.
        $this->patch(route('dosen.pengajuan-tahap.approve', $semproRequest))
            ->assertUnprocessable();

        // Now student can submit Sidang ACC request (can target Pembimbing 1 or 2).
        $this->actingAs($student->user)
            ->post(route('mahasiswa.pengajuan-tahap.store'), [
                'pembimbing_skripsi_id' => $assignmentTwo->id,
                'tahap' => PengajuanTahapSkripsi::TAHAP_SIDANG,
                'draf_revisi_id' => $approvedDraft->id,
            ])
            ->assertRedirect(route('mahasiswa.bimbingan.index'));

        $sidangRequest = PengajuanTahapSkripsi::where('mahasiswa_id', $student->id)
            ->where('tahap', PengajuanTahapSkripsi::TAHAP_SIDANG)
            ->firstOrFail();

        $this->actingAs($advisorTwo->user)
            ->patch(route('dosen.pengajuan-tahap.approve', $sidangRequest))
            ->assertRedirect();

        $this->assertSame(Mahasiswa::TAHAP_ACC_SIDANG, $student->fresh()->tahap_skripsi);
    }

    public function test_stage_request_cannot_be_approved_without_approved_draft_or_in_wrong_phase(): void
    {
        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        $unapprovedDraft = $this->createDraft(
            $student,
            $assignment,
            versi: 1,
            status: DrafRevisi::STATUS_SUBMITTED
        );

        // Student cannot submit before any draft is ACC.
        $this->actingAs($student->user)
            ->post(route('mahasiswa.pengajuan-tahap.store'), [
                'pembimbing_skripsi_id' => $assignment->id,
                'tahap' => PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL,
                'draf_revisi_id' => $unapprovedDraft->id,
            ])
            ->assertUnprocessable();

        // Student cannot skip straight to Sidang while in bimbingan phase.
        $approvedDraft = $this->createDraft(
            $student,
            $assignment,
            versi: 2,
            status: DrafRevisi::STATUS_APPROVED
        );

        $this->post(route('mahasiswa.pengajuan-tahap.store'), [
            'pembimbing_skripsi_id' => $assignment->id,
            'tahap' => PengajuanTahapSkripsi::TAHAP_SIDANG,
            'draf_revisi_id' => $approvedDraft->id,
        ])->assertUnprocessable();

        // Even if an invalid pending record exists for wrong phase or unapproved draft, advisor approval fails.
        $wrongPhasePending = PengajuanTahapSkripsi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'draf_revisi_id' => $approvedDraft->id,
            'tahap' => PengajuanTahapSkripsi::TAHAP_SIDANG,
            'status' => PengajuanTahapSkripsi::STATUS_PENDING,
            'tanggal_pengajuan' => now(),
        ]);

        $unapprovedDraftPending = PengajuanTahapSkripsi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'draf_revisi_id' => $unapprovedDraft->id,
            'tahap' => PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL,
            'status' => PengajuanTahapSkripsi::STATUS_PENDING,
            'tanggal_pengajuan' => now(),
        ]);

        $this->actingAs($advisor->user)
            ->patch(route('dosen.pengajuan-tahap.approve', $wrongPhasePending))
            ->assertUnprocessable();

        $this->patch(route('dosen.pengajuan-tahap.approve', $unapprovedDraftPending))
            ->assertUnprocessable();

        $this->assertSame(Mahasiswa::TAHAP_BIMBINGAN, $student->fresh()->tahap_skripsi);
    }

    public function test_advisor_can_reject_stage_request_with_notes_and_duplicate_reject_is_blocked(): void
    {
        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);
        $approvedDraft = $this->createDraft($student, $assignment, versi: 1, status: DrafRevisi::STATUS_APPROVED);

        $requestModel = PengajuanTahapSkripsi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'draf_revisi_id' => $approvedDraft->id,
            'tahap' => PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL,
            'status' => PengajuanTahapSkripsi::STATUS_PENDING,
            'tanggal_pengajuan' => now(),
        ]);

        $this->actingAs($advisor->user)
            ->patch(route('dosen.pengajuan-tahap.reject', $requestModel), [])
            ->assertSessionHasErrors('catatan_dosen');

        $this->patch(route('dosen.pengajuan-tahap.reject', $requestModel), [
            'catatan_dosen' => 'Lengkapi instrumen penelitian sebelum sempro.',
        ])->assertRedirect();

        $this->assertDatabaseHas('pengajuan_tahap_skripsi', [
            'id' => $requestModel->id,
            'status' => PengajuanTahapSkripsi::STATUS_REJECTED,
            'catatan_dosen' => 'Lengkapi instrumen penelitian sebelum sempro.',
            'diputuskan_oleh_dosen_id' => $advisor->id,
        ]);
        $this->assertSame(Mahasiswa::TAHAP_BIMBINGAN, $student->fresh()->tahap_skripsi);

        // Duplicate decision after reject is rejected.
        $this->patch(route('dosen.pengajuan-tahap.approve', $requestModel))
            ->assertUnprocessable();

        // Student sees rejection notes.
        $this->actingAs($student->user)
            ->get(route('mahasiswa.bimbingan.index'))
            ->assertOk()
            ->assertSee('Lengkapi instrumen penelitian sebelum sempro.');
    }

    public function test_non_assigned_advisor_and_other_roles_cannot_view_or_decide_drafts_or_stage_requests(): void
    {
        $student = $this->createStudent();
        $assignedAdvisor = $this->createAdvisor();
        $unrelatedAdvisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $assignedAdvisor, posisi: 1);

        $draft = $this->createDraft($student, $assignment, versi: 1, fileName: 'rahasia-bimbingan.pdf');
        $stageRequest = PengajuanTahapSkripsi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $assignedAdvisor->id,
            'draf_revisi_id' => $draft->id,
            'tahap' => PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL,
            'status' => PengajuanTahapSkripsi::STATUS_PENDING,
            'tanggal_pengajuan' => now(),
        ]);

        // Unrelated advisor does not see student's files or requests and gets 403 on decision endpoints.
        $this->actingAs($unrelatedAdvisor->user)
            ->get(route('dosen.bimbingan.index'))
            ->assertOk()
            ->assertDontSee('rahasia-bimbingan.pdf')
            ->assertDontSee($student->user->name);

        $this->patch(route('dosen.draf-revisi.verify', $draft), [
            'keputusan' => DrafRevisi::STATUS_APPROVED,
        ])->assertForbidden();

        $this->patch(route('dosen.pengajuan-tahap.approve', $stageRequest))
            ->assertForbidden();

        $this->patch(route('dosen.pengajuan-tahap.reject', $stageRequest), [
            'catatan_dosen' => 'Tidak berwenang',
        ])->assertForbidden();

        // Student cannot invoke advisor decision endpoints.
        $this->actingAs($student->user)
            ->patch(route('dosen.draf-revisi.verify', $draft), [
                'keputusan' => DrafRevisi::STATUS_APPROVED,
            ])->assertForbidden();

        $this->patch(route('dosen.pengajuan-tahap.approve', $stageRequest))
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

    private function assignAdvisor(Mahasiswa $student, Dosen $advisor, int $posisi): PembimbingSkripsi
    {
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
            'tanggal_penetapan' => now()->toDateString(),
        ]);
    }

    private function createDraft(
        Mahasiswa $student,
        PembimbingSkripsi $assignment,
        int $versi,
        string $status = DrafRevisi::STATUS_SUBMITTED,
        string $fileName = 'draf.pdf'
    ): DrafRevisi {
        return DrafRevisi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $assignment->dosen_id,
            'versi' => $versi,
            'nama_file_asli' => $fileName,
            'path_file' => "bimbingan-draf/{$student->id}/{$fileName}",
            'mime_type' => 'application/pdf',
            'ukuran_file' => 2048,
            'tanggal_unggah' => now(),
            'status' => $status,
        ]);
    }
}
