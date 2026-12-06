<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanPembimbing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_accounts_with_identities_roles_status_and_profiles(): void
    {
        $admin = $this->createAdmin();

        $studentUser = User::factory()->create([
            'name' => 'Mahasiswa Uji',
            'email' => '220411100050@student.trunojoyo.ac.id',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        Mahasiswa::create([
            'user_id' => $studentUser->id,
            'nim' => '220411100050',
            'program_studi' => 'Teknik Informatika',
            'angkatan' => 2022,
            'status_registrasi' => 'aktif',
        ]);

        $dosenUser = User::factory()->create([
            'name' => 'Dosen Uji',
            'email' => 'dosen.uji@trunojoyo.ac.id',
            'role' => 'dosen',
            'is_active' => false,
        ]);
        Dosen::create([
            'user_id' => $dosenUser->id,
            'nidn' => '0011223399',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Mahasiswa Uji')
            ->assertSee('220411100050')
            ->assertSee('Dosen Uji')
            ->assertSee('0011223399')
            ->assertSee('Nonaktif');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'dosen', 'status' => 'inactive']))
            ->assertOk()
            ->assertSee('Dosen Uji')
            ->assertDontSee('Mahasiswa Uji');
    }

    public function test_admin_can_create_mahasiswa_account_with_hashed_password_and_profile(): void
    {
        $admin = $this->createAdmin();
        $plaintextPassword = 'SecretPassword123!';

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Mahasiswa Baru',
                'email' => '  220411100051@STUDENT.TRUNOJOYO.AC.ID ',
                'password' => $plaintextPassword,
                'password_confirmation' => $plaintextPassword,
                'role' => 'mahasiswa',
                'is_active' => '1',
                'nim' => '220411100051',
                'program_studi' => 'Sistem Informasi',
                'angkatan' => 2022,
                'status_registrasi' => 'aktif',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $created = User::where('email', '220411100051@student.trunojoyo.ac.id')->firstOrFail();

        $this->assertSame('mahasiswa', $created->role);
        $this->assertTrue($created->is_active);
        $this->assertNotSame($plaintextPassword, $created->password);
        $this->assertTrue(Hash::check($plaintextPassword, $created->password));

        $this->assertDatabaseHas('mahasiswa', [
            'user_id' => $created->id,
            'nim' => '220411100051',
            'program_studi' => 'Sistem Informasi',
            'angkatan' => 2022,
            'status_registrasi' => 'aktif',
        ]);
        $this->assertDatabaseMissing('dosen', [
            'user_id' => $created->id,
        ]);
    }

    public function test_role_change_keeps_profiles_consistent_and_blocks_changes_when_thesis_history_exists(): void
    {
        $admin = $this->createAdmin();

        $user = User::factory()->create([
            'name' => 'Akun Transisi',
            'email' => 'transisi@trunojoyo.ac.id',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => '220411100060',
            'status_registrasi' => 'aktif',
        ]);

        // Change mahasiswa -> dosen: mahasiswa profile removed, dosen profile created.
        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'Akun Transisi',
                'email' => 'transisi@trunojoyo.ac.id',
                'role' => 'dosen',
                'is_active' => '1',
                'nidn' => '0077889900',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('mahasiswa', ['user_id' => $user->id]);
        $this->assertDatabaseHas('dosen', ['user_id' => $user->id, 'nidn' => '0077889900']);

        // Change dosen -> korprodi: dosen profile removed.
        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'Akun Transisi',
                'email' => 'transisi@trunojoyo.ac.id',
                'role' => 'korprodi',
                'is_active' => '1',
                'korprodi_program_studi' => 'Sistem Informasi',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('dosen', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('mahasiswa', ['user_id' => $user->id]);
        $this->assertSame('Sistem Informasi', $user->fresh()->program_studi);

        // Mahasiswa with thesis history cannot switch role away from mahasiswa.
        $studentWithHistory = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        $mhsProfile = Mahasiswa::create([
            'user_id' => $studentWithHistory->id,
            'nim' => '220411100061',
            'status_registrasi' => 'aktif',
        ]);
        $advisorUser = User::factory()->create(['role' => 'dosen', 'is_active' => true]);
        $advisor = Dosen::create(['user_id' => $advisorUser->id, 'nidn' => '0011002200']);
        $application = PengajuanPembimbing::create([
            'mahasiswa_id' => $mhsProfile->id,
            'dosen_id' => $advisor->id,
            'status' => 'approved',
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);
        PembimbingSkripsi::create([
            'mahasiswa_id' => $mhsProfile->id,
            'dosen_id' => $advisor->id,
            'pengajuan_pembimbing_id' => $application->id,
            'tanggal_penetapan' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $studentWithHistory), [
                'name' => $studentWithHistory->name,
                'email' => $studentWithHistory->email,
                'role' => 'dosen',
                'is_active' => '1',
                'nidn' => '0099112233',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('mahasiswa', $studentWithHistory->fresh()->role);
        $this->assertDatabaseHas('mahasiswa', ['user_id' => $studentWithHistory->id]);
    }

    public function test_deactivated_account_cannot_login_or_continue_with_active_session(): void
    {
        $admin = $this->createAdmin();

        $user = User::factory()->create([
            'email' => '220411100070@student.trunojoyo.ac.id',
            'password' => 'UserPass123!',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => '220411100070',
            'status_registrasi' => 'aktif',
        ]);

        // Active user accesses dashboard with active session.
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        // Admin deactivates the user via toggle-status.
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $user))
            ->assertRedirect();

        $this->assertFalse($user->fresh()->is_active);

        // Existing authenticated session is terminated on next request via active middleware.
        $this->actingAs($user->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        // Deactivated user cannot log in via local login form.
        $this->post('/login', [
            'email' => '220411100070@student.trunojoyo.ac.id',
            'password' => 'UserPass123!',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        // Admin re-activates the account and login works again.
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $user))
            ->assertRedirect();

        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_or_demote_self(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $admin))
            ->assertSessionHasErrors('status');

        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'dosen',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_duplicate_identifiers_and_invalid_roles_are_rejected(): void
    {
        $admin = $this->createAdmin();

        $existingStudent = User::factory()->create([
            'email' => 'existing.mhs@student.trunojoyo.ac.id',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        Mahasiswa::create([
            'user_id' => $existingStudent->id,
            'nim' => '220411100080',
            'status_registrasi' => 'aktif',
        ]);

        $existingDosen = User::factory()->create([
            'email' => 'existing.dosen@trunojoyo.ac.id',
            'role' => 'dosen',
            'is_active' => true,
        ]);
        Dosen::create([
            'user_id' => $existingDosen->id,
            'nidn' => '0088776655',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Duplikat',
                'email' => 'EXISTING.MHS@student.trunojoyo.ac.id',
                'role' => 'superadmin',
                'is_active' => '1',
                'nim' => '220411100080',
            ])
            ->assertSessionHasErrors(['email', 'role', 'nim']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Duplikat NIDN',
                'email' => 'baru.dosen@trunojoyo.ac.id',
                'role' => 'dosen',
                'is_active' => '1',
                'nidn' => '0088776655',
            ])
            ->assertSessionHasErrors(['nidn']);
    }

    public function test_admin_must_assign_a_program_study_to_korprodi_accounts(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Korprodi Baru',
                'email' => 'korprodi.baru@trunojoyo.ac.id',
                'role' => 'korprodi',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('program_studi');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Korprodi Baru',
                'email' => 'korprodi.baru@trunojoyo.ac.id',
                'role' => 'korprodi',
                'is_active' => '1',
                'korprodi_program_studi' => 'Sistem Informasi',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'korprodi.baru@trunojoyo.ac.id',
            'role' => 'korprodi',
            'program_studi' => 'Sistem Informasi',
        ]);
    }

    public function test_non_admin_and_guests_cannot_access_or_modify_user_management(): void
    {
        $targetUser = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->post(route('admin.users.store'), [])->assertRedirect(route('login'));

        foreach (['mahasiswa', 'dosen', 'korprodi'] as $role) {
            $actor = User::factory()->create([
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($actor)
                ->get(route('admin.users.index'))
                ->assertForbidden();

            $this->actingAs($actor)
                ->get(route('admin.users.create'))
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('admin.users.store'), [
                    'name' => 'Bypass',
                    'email' => "bypass.{$role}@trunojoyo.ac.id",
                    'role' => 'admin',
                    'is_active' => '1',
                ])
                ->assertForbidden();

            $this->actingAs($actor)
                ->get(route('admin.users.edit', $targetUser))
                ->assertForbidden();

            $this->actingAs($actor)
                ->put(route('admin.users.update', $targetUser), [
                    'name' => 'Changed',
                    'email' => $targetUser->email,
                    'role' => 'admin',
                    'is_active' => '0',
                ])
                ->assertForbidden();

            $this->actingAs($actor)
                ->patch(route('admin.users.toggle-status', $targetUser))
                ->assertForbidden();
        }
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
