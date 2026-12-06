<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\KapasitasPembimbing;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanPembimbing;
use App\Models\SesiLab;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KorprodiRekapSesiLabTest extends TestCase
{
    use RefreshDatabase;

    public function test_k06_recap_counts_only_verified_sessions_and_displays_pending_rejected_separately(): void
    {
        $korprodi = User::factory()->create([
            'role' => 'korprodi',
            'program_studi' => 'Sistem Informasi',
            'is_active' => true,
        ]);

        $advisor = $this->createAdvisor();

        // Mahasiswa A (K-06): 1 verified, 2 pending, 1 rejected -> 1/5
        $studentA = $this->createStudent('Mahasiswa A', '220411100101', 'Sistem Informasi');
        $assignA = $this->assignAdvisor($studentA, $advisor);
        $this->createSessions($studentA, $assignA, 1, SesiLab::STATUS_VERIFIED);
        $this->createSessions($studentA, $assignA, 2, SesiLab::STATUS_PENDING, 10);
        $this->createSessions($studentA, $assignA, 1, SesiLab::STATUS_REJECTED, 20);

        // Mahasiswa B: 4 verified -> 4/5 (belum memenuhi)
        $studentB = $this->createStudent('Mahasiswa B', '220411100102', 'Sistem Informasi');
        $assignB = $this->assignAdvisor($studentB, $advisor);
        $this->createSessions($studentB, $assignB, 4, SesiLab::STATUS_VERIFIED);

        // Mahasiswa C: 5 verified -> 5/5 (memenuhi)
        $studentC = $this->createStudent('Mahasiswa C', '220411100103', 'Sistem Informasi');
        $assignC = $this->assignAdvisor($studentC, $advisor);
        $this->createSessions($studentC, $assignC, 5, SesiLab::STATUS_VERIFIED);

        $this->actingAs($korprodi)
            ->get(route('korprodi.rekap-sesi-lab.index'))
            ->assertOk()
            ->assertSee('Mahasiswa A')
            ->assertSee('1/5')
            ->assertSee('Menunggu verifikasi:')
            ->assertSee('Ditolak:')
            ->assertSee('Mahasiswa B')
            ->assertSee('4/5')
            ->assertSee('Mahasiswa C')
            ->assertSee('5/5')
            ->assertSee('Memenuhi Minimum');

        // Detail page shows accurate breakdown and session statuses for Mahasiswa A.
        $this->get(route('korprodi.rekap-sesi-lab.show', $studentA))
            ->assertOk()
            ->assertSee('1/5 sesi terverifikasi')
            ->assertSee('Menunggu verifikasi: 2 | Ditolak: 1')
            ->assertSee('Terverifikasi')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Ditolak');
    }

    public function test_korprodi_can_search_and_filter_by_achievement_status(): void
    {
        $korprodi = User::factory()->create([
            'role' => 'korprodi',
            'program_studi' => 'Sistem Informasi',
            'is_active' => true,
        ]);
        $advisor = $this->createAdvisor();

        $metStudent = $this->createStudent('Rina Terpenuhi', '220411100201', 'Sistem Informasi');
        $this->createSessions($metStudent, $this->assignAdvisor($metStudent, $advisor), 5, SesiLab::STATUS_VERIFIED);

        $unmetStudent = $this->createStudent('Budi Belum', '220411100202', 'Sistem Informasi');
        $this->createSessions($unmetStudent, $this->assignAdvisor($unmetStudent, $advisor), 2, SesiLab::STATUS_VERIFIED);

        $this->actingAs($korprodi)
            ->get(route('korprodi.rekap-sesi-lab.index', ['status_capaian' => 'met']))
            ->assertOk()
            ->assertSee('Rina Terpenuhi')
            ->assertDontSee('Budi Belum');

        $this->get(route('korprodi.rekap-sesi-lab.index', ['status_capaian' => 'unmet']))
            ->assertOk()
            ->assertSee('Budi Belum')
            ->assertDontSee('Rina Terpenuhi');

        $this->get(route('korprodi.rekap-sesi-lab.index', ['search' => '220411100202']))
            ->assertOk()
            ->assertSee('Budi Belum')
            ->assertDontSee('Rina Terpenuhi');
    }

    public function test_korprodi_recap_is_isolated_to_their_program_studi_and_restricted_by_role(): void
    {
        $korprodiSI = User::factory()->create([
            'role' => 'korprodi',
            'program_studi' => 'Sistem Informasi',
            'is_active' => true,
        ]);

        $studentSI = $this->createStudent('Mahasiswa Prodi SI', '220411100301', 'Sistem Informasi');
        $studentTI = $this->createStudent('Mahasiswa Prodi TI', '220411100302', 'Teknik Informatika');

        $this->actingAs($korprodiSI)
            ->get(route('korprodi.rekap-sesi-lab.index'))
            ->assertOk()
            ->assertSee('Mahasiswa Prodi SI')
            ->assertDontSee('Mahasiswa Prodi TI');

        $this->get(route('korprodi.rekap-sesi-lab.index', [
            'program_studi' => 'Teknik Informatika',
        ]))
            ->assertOk()
            ->assertSee('Mahasiswa Prodi SI')
            ->assertDontSee('Mahasiswa Prodi TI');

        $this->get(route('korprodi.rekap-sesi-lab.show', $studentTI))
            ->assertForbidden();

        $unmappedKorprodi = User::factory()->create([
            'role' => 'korprodi',
            'is_active' => true,
        ]);
        $this->actingAs($unmappedKorprodi)
            ->get(route('korprodi.rekap-sesi-lab.index'))
            ->assertOk()
            ->assertSee('Tidak ada data mahasiswa yang sesuai.')
            ->assertDontSee('Mahasiswa Prodi SI')
            ->assertDontSee('Mahasiswa Prodi TI');

        $this->get(route('korprodi.rekap-sesi-lab.show', $studentSI))
            ->assertForbidden();

        // Non-korprodi roles cannot access recap.
        $this->actingAs($studentSI->user)
            ->get(route('korprodi.rekap-sesi-lab.index'))
            ->assertForbidden();

        $dosen = $this->createAdvisor();
        $this->actingAs($dosen->user)
            ->get(route('korprodi.rekap-sesi-lab.index'))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)
            ->get(route('korprodi.rekap-sesi-lab.show', $studentSI))
            ->assertForbidden();
    }

    private function createStudent(string $name, string $nim, string $prodi): Mahasiswa
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        return Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => $nim,
            'program_studi' => $prodi,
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
            'kuota_maksimal' => 10,
            'is_available' => true,
        ]);

        return $advisor->load('user');
    }

    private function assignAdvisor(Mahasiswa $student, Dosen $advisor): PembimbingSkripsi
    {
        $application = PengajuanPembimbing::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'posisi' => 1,
            'status' => 'approved',
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);

        return PembimbingSkripsi::create([
            'mahasiswa_id' => $student->id,
            'dosen_id' => $advisor->id,
            'posisi' => 1,
            'pengajuan_pembimbing_id' => $application->id,
            'tanggal_penetapan' => now()->toDateString(),
        ]);
    }

    private function createSessions(
        Mahasiswa $student,
        PembimbingSkripsi $assignment,
        int $count,
        string $status,
        int $dayOffset = 0
    ): void {
        for ($i = 1; $i <= $count; $i++) {
            $day = str_pad((string) ($dayOffset + $i), 2, '0', STR_PAD_LEFT);

            SesiLab::create([
                'mahasiswa_id' => $student->id,
                'pembimbing_skripsi_id' => $assignment->id,
                'dosen_id' => $assignment->dosen_id,
                'tanggal_sesi' => "2026-12-{$day}",
                'waktu_mulai' => '08:00:00',
                'waktu_selesai' => '10:00:00',
                'ruang_lab' => 'Lab Sistem Informasi',
                'deskripsi_progres' => "Progres sesi ke-{$i}",
                'status' => $status,
            ]);
        }
    }
}
