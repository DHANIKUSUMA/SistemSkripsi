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
use App\Services\Skripsi\SkripsiProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaProgressDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_without_profile_or_phase_sees_zero_percent_progress(): void
    {
        $userWithoutProfile = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        $this->actingAs($userWithoutProfile)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('0%')
            ->assertSee('0 dari 4 fase selesai')
            ->assertSee('Profil Mahasiswa Belum Tersedia');

        $newStudent = $this->createStudent();

        $this->actingAs($newStudent->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('0%')
            ->assertSee('0 dari 4 fase selesai')
            ->assertSee('Penetapan Pembimbing')
            ->assertSee('Fase Saat Ini')
            ->assertSee('Berikutnya');
    }

    public function test_progress_percentage_and_phase_badges_change_as_thesis_phases_progress(): void
    {
        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $service = app(SkripsiProgressService::class);

        // 0% - belum ada fase selesai
        $this->assertSame(0, $service->calculateForMahasiswa($student)['percentage']);

        // Fase awal (25%): penetapan pembimbing
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        $this->actingAs($student->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('25%')
            ->assertSee('1 dari 4 fase selesai')
            ->assertSee('Selesai')
            ->assertSee('Fase Saat Ini')
            ->assertSee('Berikutnya');

        // Fase tengah awal (50%): draf revisi di-ACC
        $draft = DrafRevisi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'versi' => 1,
            'nama_file_asli' => 'proposal-acc.pdf',
            'path_file' => "bimbingan-draf/{$student->id}/proposal-acc.pdf",
            'mime_type' => 'application/pdf',
            'ukuran_file' => 1024,
            'tanggal_unggah' => now(),
            'status' => DrafRevisi::STATUS_APPROVED,
        ]);

        $semproRequest = PengajuanTahapSkripsi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'draf_revisi_id' => $draft->id,
            'tahap' => PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL,
            'status' => PengajuanTahapSkripsi::STATUS_PENDING,
            'tanggal_pengajuan' => now(),
        ]);

        $this->actingAs($student->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('50%')
            ->assertSee('2 dari 4 fase selesai');

        // Fase tengah lanjut (75%): setelah ACC Seminar Proposal oleh dosen pembimbing
        $this->actingAs($advisor->user)
            ->patch(route('dosen.pengajuan-tahap.approve', $semproRequest))
            ->assertRedirect();

        $this->actingAs($student->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('75%')
            ->assertSee('3 dari 4 fase selesai');

        // Fase akhir (100%): setelah ACC Sidang Skripsi
        $sidangRequest = PengajuanTahapSkripsi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'draf_revisi_id' => $draft->id,
            'tahap' => PengajuanTahapSkripsi::TAHAP_SIDANG,
            'status' => PengajuanTahapSkripsi::STATUS_PENDING,
            'tanggal_pengajuan' => now(),
        ]);

        $this->actingAs($advisor->user)
            ->patch(route('dosen.pengajuan-tahap.approve', $sidangRequest))
            ->assertRedirect();

        $this->actingAs($student->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('100%')
            ->assertSee('4 dari 4 fase selesai')
            ->assertSee('ACC Sidang Skripsi (Selesai)')
            ->assertDontSee('Berikutnya');
    }

    public function test_student_dashboard_isolates_progress_data_between_students(): void
    {
        $studentA = $this->createStudent(statusRegistrasi: 'cuti');
        $studentB = $this->createStudent(statusRegistrasi: 'aktif', tahapSkripsi: Mahasiswa::TAHAP_ACC_SIDANG);
        $studentB->aktivitas_terakhir_at = now();
        $studentB->save();

        $this->actingAs($studentA->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('0%')
            ->assertSee('0 dari 4 fase selesai')
            ->assertSee('Cuti')
            ->assertSee('Belum ada aktivitas tercatat')
            ->assertDontSee('100%')
            ->assertDontSee('4 dari 4 fase selesai')
            ->assertDontSee('ACC Sidang Skripsi (Selesai)');
    }

    private function createStudent(
        string $statusRegistrasi = 'aktif',
        string $tahapSkripsi = Mahasiswa::TAHAP_BIMBINGAN
    ): Mahasiswa {
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        $mahasiswa = Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => fake()->unique()->numerify('########'),
            'program_studi' => 'Sistem Informasi',
            'angkatan' => 2022,
            'status_registrasi' => $statusRegistrasi,
        ]);

        $mahasiswa->tahap_skripsi = $tahapSkripsi;
        $mahasiswa->save();

        return $mahasiswa;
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
}
