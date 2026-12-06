<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\Skripsi\InactivityEvaluationService;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_accounts_are_seeded_idempotently_and_students_receive_evaluated_statuses(): void
    {
        User::factory()->create([
            'email' => 'existing@example.test',
        ]);
        $legacyAdmin = User::factory()->create([
            'email' => 'admin@demo.test',
            'role' => 'admin',
        ]);
        $legacyStudent = User::factory()->create([
            'email' => '240411100001@student.demo.test',
            'role' => 'mahasiswa',
        ]);
        $legacyStudentProfile = Mahasiswa::create([
            'user_id' => $legacyStudent->id,
            'nim' => '240411100001',
            'program_studi' => 'Sistem Informasi',
            'angkatan' => 2024,
            'status_registrasi' => 'aktif',
        ]);

        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $this->assertDatabaseCount('users', 13);
        $this->assertDatabaseCount('dosen', 5);
        $this->assertDatabaseCount('mahasiswa', 5);
        $this->assertDatabaseHas('users', [
            'email' => 'existing@example.test',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'admin@demo.test',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $legacyAdmin->id,
            'email' => 'admin@trunojoyo.ac.id',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => '240411100001@student.demo.test',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $legacyStudent->id,
            'email' => '240411100001@student.trunojoyo.ac.id',
        ]);
        $this->assertDatabaseHas('mahasiswa', [
            'id' => $legacyStudentProfile->id,
            'user_id' => $legacyStudent->id,
            'nim' => '240411100001',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'doni.abdul.fatah@trunojoyo.ac.id',
            'name' => 'Doni Abdul Fatah, S.Kom., M.Kom.',
            'role' => 'korprodi',
            'program_studi' => 'Sistem Informasi',
        ]);

        $demoUsers = User::where('email', 'like', '%@trunojoyo.ac.id')
            ->orWhere('email', 'like', '%@student.trunojoyo.ac.id')
            ->get();

        $this->assertCount(12, $demoUsers);
        $this->assertSame(1, $demoUsers->where('role', 'admin')->count());
        $this->assertSame(1, $demoUsers->where('role', 'korprodi')->count());
        $this->assertSame(5, $demoUsers->where('role', 'dosen')->count());
        $this->assertSame(5, $demoUsers->where('role', 'mahasiswa')->count());

        foreach ($demoUsers as $user) {
            $this->assertTrue(Hash::check('password', $user->password));
        }

        $studentsByStatus = Mahasiswa::query()
            ->selectRaw('status_keaktifan, COUNT(*) as total')
            ->groupBy('status_keaktifan')
            ->pluck('total', 'status_keaktifan');

        $this->assertSame(2, (int) $studentsByStatus->get(Mahasiswa::KEAKTIFAN_AKTIF));
        $this->assertSame(2, (int) $studentsByStatus->get(Mahasiswa::KEAKTIFAN_PERINGATAN));
        $this->assertSame(1, (int) $studentsByStatus->get(Mahasiswa::KEAKTIFAN_PASIF));

        $inactivityEvaluator = app(InactivityEvaluationService::class);

        foreach (Mahasiswa::all() as $student) {
            $this->assertSame(
                $inactivityEvaluator->determineStatus($student->hari_inaktif),
                $student->status_keaktifan,
            );
        }
    }
}
