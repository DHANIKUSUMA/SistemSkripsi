<?php

namespace Tests\Feature;

use App\Events\SiakadSyncCompleted;
use App\Events\SiakadSyncFailed;
use App\Models\Dosen;
use App\Models\KapasitasPembimbing;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanPembimbing;
use App\Models\User;
use App\Services\Siakad\Exceptions\SiakadAuthenticationException;
use App\Services\Siakad\Exceptions\SiakadConfigurationException;
use App\Services\Siakad\Exceptions\SiakadConnectionException;
use App\Services\Siakad\Exceptions\SiakadInvalidResponseException;
use App\Services\Siakad\Exceptions\SiakadNotFoundException;
use App\Services\Siakad\SiakadSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SiakadSyncTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_TOKEN = 'secret-siakad-token-do-not-leak';

    public function test_sync_creates_mahasiswa_dosen_and_updates_registration_idempotently(): void
    {
        $this->configureSiakad();
        Event::fake([SiakadSyncCompleted::class, SiakadSyncFailed::class]);

        Http::fake([
            'https://siakad.example.test/api/mahasiswa*' => Http::sequence()
                ->push([
                    'data' => [
                        [
                            'nim' => '220411100001',
                            'email' => '220411100001@student.trunojoyo.ac.id',
                            'name' => 'Budi Santoso',
                            'program_studi' => 'Teknik Informatika',
                            'angkatan' => 2022,
                            'status_registrasi' => 'aktif',
                        ],
                    ],
                ], 200)
                ->push([
                    'data' => [
                        [
                            'nim' => '220411100001',
                            'email' => '220411100001@student.trunojoyo.ac.id',
                            'name' => 'Budi Santoso',
                            'program_studi' => 'Teknik Informatika',
                            'angkatan' => 2022,
                            'status_registrasi' => 'cuti',
                        ],
                    ],
                ], 200),
            'https://siakad.example.test/api/dosen*' => Http::sequence()
                ->push([
                    'data' => [
                        [
                            'nidn' => '0012038801',
                            'email' => 'dosen.budi@trunojoyo.ac.id',
                            'name' => 'Dr. Andi Wijaya',
                        ],
                    ],
                ], 200)
                ->push([
                    'data' => [
                        [
                            'nidn' => '0012038801',
                            'email' => 'dosen.budi@trunojoyo.ac.id',
                            'name' => 'Dr. Andi Wijaya',
                        ],
                    ],
                ], 200),
            'https://siakad.example.test/api/registrasi*' => Http::response([
                'data' => [
                    [
                        'nim' => '220411100001',
                        'status_registrasi' => 'cuti',
                    ],
                    [
                        'nim' => '999999999999',
                        'status_registrasi' => 'aktif',
                    ],
                ],
            ], 200),
        ]);

        $service = app(SiakadSyncService::class);

        $mahasiswaResult = $service->syncMahasiswa();
        $dosenResult = $service->syncDosen();
        $registrasiResult = $service->syncRegistrasiAkademik();

        $this->assertSame(1, $mahasiswaResult->created);
        $this->assertSame(1, $dosenResult->created);
        $this->assertSame(1, $registrasiResult->updated);
        $this->assertSame(1, $registrasiResult->notFound);

        $this->assertDatabaseHas('users', [
            'email' => '220411100001@student.trunojoyo.ac.id',
            'name' => 'Budi Santoso',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('mahasiswa', [
            'nim' => '220411100001',
            'program_studi' => 'Teknik Informatika',
            'angkatan' => 2022,
            'status_registrasi' => 'cuti',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'dosen.budi@trunojoyo.ac.id',
            'name' => 'Dr. Andi Wijaya',
            'role' => 'dosen',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('dosen', [
            'nidn' => '0012038801',
        ]);

        // Re-running sync with identical data must be idempotent without duplicates.
        $secondMahasiswa = $service->syncMahasiswa();
        $secondDosen = $service->syncDosen();

        $this->assertSame(0, $secondMahasiswa->created);
        $this->assertSame(0, $secondMahasiswa->updated);
        $this->assertSame(1, $secondMahasiswa->unchanged);
        $this->assertSame(0, $secondDosen->created);
        $this->assertSame(0, $secondDosen->updated);
        $this->assertSame(1, $secondDosen->unchanged);
        $this->assertDatabaseCount('mahasiswa', 1);
        $this->assertDatabaseCount('dosen', 1);

        Http::assertSent(function (ClientRequest $request): bool {
            return $request->hasHeader('Authorization', 'Bearer '.self::TEST_TOKEN);
        });

        Event::assertDispatched(SiakadSyncCompleted::class, 5);
        Event::assertNotDispatched(SiakadSyncFailed::class);
    }

    public function test_sync_supports_custom_field_mapping_and_matches_oauth_student_without_duplication(): void
    {
        $this->configureSiakad();
        Config::set('siakad.field_map.mahasiswa', [
            'nim' => 'kode_nim',
            'email' => 'surel',
            'name' => 'nama_lengkap',
            'program_studi' => 'prodi.nama',
            'angkatan' => 'tahun_masuk',
            'status_registrasi' => 'status_akademik',
        ]);

        $oauthUser = User::factory()->create([
            'name' => 'Siti OAuth',
            'email' => '220411100002@student.trunojoyo.ac.id',
            'google_id' => 'google-oauth-123',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        Mahasiswa::create([
            'user_id' => $oauthUser->id,
            'nim' => null,
            'status_registrasi' => 'aktif',
        ]);

        Http::fake([
            'https://siakad.example.test/api/mahasiswa*' => Http::response([
                'data' => [
                    'kode_nim' => '220411100002',
                    'surel' => '220411100002@student.trunojoyo.ac.id',
                    'nama_lengkap' => 'Siti Aminah',
                    'prodi' => ['nama' => 'Sistem Informasi'],
                    'tahun_masuk' => 2022,
                    'status_akademik' => 'aktif',
                ],
            ], 200),
        ]);

        $result = app(SiakadSyncService::class)->syncMahasiswa('220411100002@student.trunojoyo.ac.id');

        $this->assertSame(0, $result->created);
        $this->assertSame(1, $result->updated);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('mahasiswa', 1);
        $this->assertDatabaseHas('mahasiswa', [
            'user_id' => $oauthUser->id,
            'nim' => '220411100002',
            'program_studi' => 'Sistem Informasi',
            'angkatan' => 2022,
        ]);
        $this->assertSame('google-oauth-123', $oauthUser->fresh()->google_id);
    }

    public function test_sync_does_not_overwrite_local_roles_active_flags_google_email_or_thesis_data(): void
    {
        $this->configureSiakad();

        $korprodiUser = User::factory()->create([
            'name' => 'Korprodi Lama',
            'email' => 'korprodi.dosen@trunojoyo.ac.id',
            'google_id' => 'google-korprodi-1',
            'password' => Hash::make('local-secret'),
            'role' => 'korprodi',
            'is_active' => false,
        ]);
        $dosen = Dosen::create([
            'user_id' => $korprodiUser->id,
            'nidn' => '0011223344',
        ]);
        KapasitasPembimbing::create([
            'dosen_id' => $dosen->id,
            'kuota_maksimal' => 7,
            'is_available' => false,
        ]);

        $studentUser = User::factory()->create([
            'name' => 'Mahasiswa Skripsi',
            'email' => '220411100003@student.trunojoyo.ac.id',
            'google_id' => 'google-mhs-1',
            'role' => 'mahasiswa',
            'is_active' => false,
        ]);
        $mahasiswa = Mahasiswa::create([
            'user_id' => $studentUser->id,
            'nim' => '220411100003',
            'program_studi' => 'Sistem Informasi',
            'angkatan' => 2022,
            'status_registrasi' => 'aktif',
        ]);
        $pengajuan = PengajuanPembimbing::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'status' => 'approved',
            'tanggal_pengajuan' => now(),
            'tanggal_keputusan' => now(),
        ]);
        PembimbingSkripsi::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'pengajuan_pembimbing_id' => $pengajuan->id,
            'tanggal_penetapan' => now()->toDateString(),
        ]);

        Http::fake([
            'https://siakad.example.test/api/dosen*' => Http::response([
                'data' => [
                    [
                        'nidn' => '0011223344',
                        'email' => 'changed-by-siakad@trunojoyo.ac.id',
                        'name' => 'Dr. Korprodi Baru',
                    ],
                    [
                        'nidn' => '0099887766',
                        'email' => '220411100003@student.trunojoyo.ac.id',
                        'name' => 'Tidak Boleh Menimpa Mahasiswa',
                    ],
                ],
            ], 200),
            'https://siakad.example.test/api/mahasiswa*' => Http::response([
                'data' => [
                    [
                        'nim' => '220411100003',
                        'email' => 'changed-student@student.trunojoyo.ac.id',
                        'name' => 'Mahasiswa Skripsi Updated',
                        'program_studi' => 'Teknik Informatika',
                        'angkatan' => 2022,
                        'status_registrasi' => 'aktif',
                    ],
                ],
            ], 200),
        ]);

        $service = app(SiakadSyncService::class);
        $dosenResult = $service->syncDosen();
        $mahasiswaResult = $service->syncMahasiswa();

        $this->assertSame(1, $dosenResult->updated);
        $this->assertSame(1, $dosenResult->conflicts);
        $this->assertSame(1, $mahasiswaResult->updated);

        $korprodiUser->refresh();
        $this->assertSame('korprodi', $korprodiUser->role);
        $this->assertFalse($korprodiUser->is_active);
        $this->assertSame('korprodi.dosen@trunojoyo.ac.id', $korprodiUser->email);
        $this->assertSame('Dr. Korprodi Baru', $korprodiUser->name);

        $studentUser->refresh();
        $this->assertSame('mahasiswa', $studentUser->role);
        $this->assertFalse($studentUser->is_active);
        $this->assertSame('220411100003@student.trunojoyo.ac.id', $studentUser->email);

        $this->assertDatabaseHas('kapasitas_pembimbing', [
            'dosen_id' => $dosen->id,
            'kuota_maksimal' => 7,
            'is_available' => false,
        ]);
        $this->assertDatabaseHas('pembimbing_skripsi', [
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
        ]);
    }

    public function test_sync_handles_missing_configuration_http_errors_timeouts_and_invalid_responses_safely(): void
    {
        Event::fake([SiakadSyncCompleted::class, SiakadSyncFailed::class]);

        // 1. Missing configuration
        Config::set('siakad.base_url', null);
        Config::set('siakad.token', null);

        try {
            app(SiakadSyncService::class)->syncMahasiswa();
            $this->fail('Expected SiakadConfigurationException');
        } catch (SiakadConfigurationException $e) {
            $this->assertSame('configuration_error', $e->errorCode);
        }

        // 2. Authentication error (401), Not found (404), and Invalid JSON
        $this->configureSiakad();
        Http::fake([
            'https://siakad.example.test/api/mahasiswa*' => Http::sequence()
                ->push(['message' => 'Unauthorized'], 401)
                ->push(['message' => 'Not Found'], 404)
                ->push('not-json', 200),
        ]);

        try {
            app(SiakadSyncService::class)->syncMahasiswa();
            $this->fail('Expected SiakadAuthenticationException');
        } catch (SiakadAuthenticationException $e) {
            $this->assertStringNotContainsString(self::TEST_TOKEN, $e->getMessage());
        }

        // 3. Not found (404)
        try {
            app(SiakadSyncService::class)->syncMahasiswa('220411199999');
            $this->fail('Expected SiakadNotFoundException');
        } catch (SiakadNotFoundException $e) {
            $this->assertSame('not_found', $e->errorCode);
        }

        // 4. Invalid JSON response
        try {
            app(SiakadSyncService::class)->syncMahasiswa();
            $this->fail('Expected SiakadInvalidResponseException');
        } catch (SiakadInvalidResponseException $e) {
            $this->assertSame('invalid_response', $e->errorCode);
        }

        Event::assertDispatched(SiakadSyncFailed::class, 4);
    }

    public function test_sync_handles_connection_timeout_and_redacts_secrets_in_logs(): void
    {
        Event::fake([SiakadSyncCompleted::class, SiakadSyncFailed::class]);
        Log::spy();
        $this->configureSiakad();

        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out with token '.self::TEST_TOKEN);
        });

        try {
            app(SiakadSyncService::class)->syncMahasiswa();
            $this->fail('Expected SiakadConnectionException');
        } catch (SiakadConnectionException $e) {
            $this->assertStringNotContainsString(self::TEST_TOKEN, $e->getMessage());
        }

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $encoded = json_encode($context) ?: '';

                return ! str_contains($encoded, self::TEST_TOKEN)
                    && str_contains($encoded, '[REDACTED]');
            });

        Event::assertDispatched(SiakadSyncFailed::class, 1);
    }

    public function test_only_admin_can_access_and_trigger_siakad_sync_ui_and_secrets_never_leak(): void
    {
        $this->configureSiakad();

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);
        $dosen = User::factory()->create([
            'role' => 'dosen',
            'is_active' => true,
        ]);
        $korprodi = User::factory()->create([
            'role' => 'korprodi',
            'is_active' => true,
        ]);

        $this->get(route('admin.siakad-sync.index'))
            ->assertRedirect(route('login'));

        foreach ([$mahasiswa, $dosen, $korprodi] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->get(route('admin.siakad-sync.index'))
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->post(route('admin.siakad-sync.store'), ['sync_type' => 'all'])
                ->assertForbidden();
        }

        $this->actingAs($admin)
            ->get(route('admin.siakad-sync.index'))
            ->assertOk()
            ->assertSee('Sinkronisasi SISRI / SIAKAD')
            ->assertSee('Terkonfigurasi')
            ->assertDontSee(self::TEST_TOKEN);

        $this->actingAs($admin)
            ->post(route('admin.siakad-sync.store'), ['sync_type' => 'invalid'])
            ->assertSessionHasErrors('sync_type');

        Http::fake([
            'https://siakad.example.test/api/mahasiswa*' => Http::sequence()
                ->push([
                    'data' => [
                        [
                            'nim' => '220411100010',
                            'email' => '220411100010@student.trunojoyo.ac.id',
                            'name' => 'Dewi Lestari',
                            'program_studi' => 'Teknik Informatika',
                            'angkatan' => 2022,
                            'status_registrasi' => 'aktif',
                        ],
                    ],
                ], 200)
                ->push(['message' => 'Unauthorized'], 401),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.siakad-sync.store'), [
                'sync_type' => 'mahasiswa',
            ])
            ->assertRedirect(route('admin.siakad-sync.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('sync_results');

        $this->assertDatabaseHas('mahasiswa', [
            'nim' => '220411100010',
            'program_studi' => 'Teknik Informatika',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.siakad-sync.store'), [
                'sync_type' => 'mahasiswa',
            ])
            ->assertRedirect(route('admin.siakad-sync.index'))
            ->assertSessionHasErrors('sync');
    }

    public function test_artisan_command_executes_sync_with_mocked_http(): void
    {
        $this->configureSiakad();

        Http::fake([
            'https://siakad.example.test/api/mahasiswa*' => Http::response([
                'data' => [
                    [
                        'nim' => '220411100020',
                        'email' => '220411100020@student.trunojoyo.ac.id',
                        'name' => 'Raka Pratama',
                        'program_studi' => 'Sistem Informasi',
                        'angkatan' => 2023,
                        'status_registrasi' => 'aktif',
                    ],
                ],
            ], 200),
            'https://siakad.example.test/api/dosen*' => Http::response(['data' => []], 200),
            'https://siakad.example.test/api/registrasi*' => Http::response([
                'data' => [
                    [
                        'nim' => '220411100020',
                        'status_registrasi' => 'nonaktif',
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('siakad:sync', ['--type' => 'all'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('mahasiswa', [
            'nim' => '220411100020',
            'status_registrasi' => 'nonaktif',
        ]);

        $this->artisan('siakad:sync', ['--type' => 'unknown'])
            ->assertExitCode(2);
    }

    private function configureSiakad(): void
    {
        Config::set('siakad.base_url', 'https://siakad.example.test');
        Config::set('siakad.token', self::TEST_TOKEN);
        Config::set('siakad.auth_scheme', 'bearer');
        Config::set('siakad.timeout', 5);
        Config::set('siakad.connect_timeout', 2);
        Config::set('siakad.response_data_key', 'data');
        Config::set('siakad.endpoints', [
            'mahasiswa' => '/api/mahasiswa',
            'dosen' => '/api/dosen',
            'registrasi_akademik' => '/api/registrasi',
        ]);
    }
}
