<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\Skripsi\InactivityEvaluationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KorprodiInactivityDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_prodi_scoped_k02_summary_and_progress_phase(): void
    {
        $korprodi = $this->createKorprodi('Sistem Informasi');
        $this->createStudent('Mahasiswa A', 'Sistem Informasi', 2);
        $this->createStudent('Mahasiswa B', 'Sistem Informasi', 20);
        $this->createStudent('Mahasiswa C', 'Sistem Informasi', 34);
        $this->createStudent('Mahasiswa Luar Prodi', 'Teknik Informatika', 34);

        $this->actingAs($korprodi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mahasiswa A')
            ->assertSee('Mahasiswa B')
            ->assertSee('Mahasiswa C')
            ->assertDontSee('Mahasiswa Luar Prodi')
            ->assertSee('Penetapan Pembimbing')
            ->assertSee('(34 hari inaktif)')
            ->assertSeeInOrder(['Aktif', '1', 'Peringatan', '1', 'Pasif', '1']);
    }

    public function test_program_studi_query_parameter_cannot_expand_korprodi_scope(): void
    {
        $korprodi = $this->createKorprodi('Sistem Informasi');
        $this->createStudent('Mahasiswa Prodi Sendiri', 'Sistem Informasi', 2);
        $this->createStudent('Mahasiswa Prodi Lain', 'Teknik Informatika', 34);

        $this->actingAs($korprodi)
            ->get(route('dashboard', ['program_studi' => 'Teknik Informatika']))
            ->assertOk()
            ->assertSee('Mahasiswa Prodi Sendiri')
            ->assertDontSee('Mahasiswa Prodi Lain');
    }

    public function test_korprodi_without_program_study_mapping_sees_no_students(): void
    {
        $korprodi = User::factory()->create([
            'role' => 'korprodi',
            'is_active' => true,
        ]);
        $this->createStudent('Mahasiswa Tanpa Scope', 'Sistem Informasi', 34);

        $this->actingAs($korprodi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada mahasiswa yang cocok')
            ->assertDontSee('Mahasiswa Tanpa Scope');
    }

    public function test_k03_passive_filter_returns_only_student_c_with_34_inactive_days(): void
    {
        $korprodi = $this->createKorprodi('Sistem Informasi');
        $this->createStudent('Mahasiswa A', 'Sistem Informasi', 2);
        $this->createStudent('Mahasiswa B', 'Sistem Informasi', 20);
        $this->createStudent('Mahasiswa C', 'Sistem Informasi', 34);

        $this->actingAs($korprodi)
            ->get(route('dashboard', ['status' => Mahasiswa::KEAKTIFAN_PASIF]))
            ->assertOk()
            ->assertSee('Mahasiswa C')
            ->assertSee('(34 hari inaktif)')
            ->assertDontSee('Mahasiswa A')
            ->assertDontSee('Mahasiswa B')
            ->assertSeeInOrder(['Aktif', '0', 'Peringatan', '0', 'Pasif', '1']);
    }

    public function test_search_and_pagination_are_applied_to_the_database_query(): void
    {
        $korprodi = $this->createKorprodi('Sistem Informasi');

        for ($number = 1; $number <= 16; $number++) {
            $this->createStudent(
                'Mahasiswa '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'Sistem Informasi',
                2,
            );
        }

        $this->actingAs($korprodi)
            ->get(route('dashboard', ['search' => 'Mahasiswa', 'page' => 2]))
            ->assertOk()
            ->assertSee('Mahasiswa 16')
            ->assertDontSee('Mahasiswa 01');

        $this->actingAs($korprodi)
            ->get(route('dashboard', ['search' => 'Mahasiswa 16']))
            ->assertOk()
            ->assertSee('Mahasiswa 16')
            ->assertDontSee('Mahasiswa 15');
    }

    private function createKorprodi(string $programStudi): User
    {
        return User::factory()->create([
            'role' => 'korprodi',
            'program_studi' => $programStudi,
            'is_active' => true,
        ]);
    }

    private function createStudent(string $name, string $programStudi, int $inactiveDays): Mahasiswa
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        $student = Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => fake()->unique()->numerify('########'),
            'program_studi' => $programStudi,
            'angkatan' => 2022,
            'status_registrasi' => 'aktif',
        ]);

        $student->aktivitas_terakhir_at = now()->subDays($inactiveDays);
        $student->save();

        app(InactivityEvaluationService::class)->evaluateMahasiswa($student);

        return $student;
    }
}
