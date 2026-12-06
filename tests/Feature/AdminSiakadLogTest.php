<?php

namespace Tests\Feature;

use App\Models\SiakadSyncLog;
use App\Models\User;
use App\Services\Siakad\Exceptions\SiakadConnectionException;
use App\Services\Siakad\SiakadSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminSiakadLogTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_TOKEN = 'super-secret-siakad-token-xyz';

    public function test_pb02_sync_events_persist_success_and_sanitized_failed_logs_for_admin(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Audit',
            'email' => 'admin.audit.viewer@trunojoyo.ac.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $triggeredByAdmin = User::factory()->create([
            'name' => 'Admin Pemicu',
            'email' => 'triggered.admin.private@trunojoyo.ac.id',
            'role' => 'admin',
            'is_active' => true,
        ]);

        Config::set('siakad.base_url', 'https://siakad.example.test');
        Config::set('siakad.token', self::TEST_TOKEN);
        Config::set('siakad.endpoints.mahasiswa', '/api/mahasiswa');
        Config::set('siakad.response_data_key', 'data');

        Http::fake([
            'https://siakad.example.test/api/mahasiswa*' => Http::response([
                'data' => [
                    [
                        'nim' => '220411100091',
                        'email' => '220411100091@student.trunojoyo.ac.id',
                        'name' => 'Citra Maharani',
                        'program_studi' => 'Sistem Informasi',
                        'angkatan' => 2022,
                        'status_registrasi' => 'aktif',
                    ],
                ],
            ], 200),
        ]);

        app(SiakadSyncService::class)->syncMahasiswa(triggeredByUserId: $triggeredByAdmin->id);

        $this->assertDatabaseHas('siakad_sync_logs', [
            'source' => 'siakad',
            'sync_type' => 'mahasiswa',
            'status' => 'success',
            'processed_count' => 1,
            'created_count' => 1,
            'updated_count' => 0,
            'triggered_by_user_id' => $triggeredByAdmin->id,
        ]);

        // Simulate failure containing secrets and PII in message/warnings.
        $failedLog = SiakadSyncLog::create([
            'source' => 'sisri',
            'sync_type' => 'dosen',
            'status' => 'failed',
            'has_identifier' => true,
            'error_code' => 'connection_error',
            'summary_message' => SiakadSyncLog::sanitizeText(
                'Gagal Authorization: Bearer '.self::TEST_TOKEN.' password=rahasia email=bocor@trunojoyo.ac.id'
            ),
            'warnings' => SiakadSyncLog::sanitizeWarnings([
                'access_token=abc12345 untuk user rahasia@student.trunojoyo.ac.id',
            ]),
            'triggered_by_user_id' => $triggeredByAdmin->id,
            'occurred_at' => CarbonImmutable::now(),
        ]);

        $this->assertStringNotContainsString(self::TEST_TOKEN, $failedLog->summary_message);
        $this->assertStringNotContainsString('rahasia', $failedLog->summary_message);
        $this->assertStringNotContainsString('bocor@trunojoyo.ac.id', $failedLog->summary_message);
        $this->assertStringContainsString('[REDACTED]', $failedLog->summary_message);

        $this->actingAs($admin)
            ->get(route('admin.siakad-logs.index'))
            ->assertOk()
            ->assertSee('SIAKAD')
            ->assertSee('SISRI')
            ->assertSee('Profil Mahasiswa')
            ->assertSee('Berhasil')
            ->assertSee('Gagal')
            ->assertSee('Dibaca:')
            ->assertSee('Ditambahkan:')
            ->assertSee('Diperbarui:')
            ->assertDontSee(self::TEST_TOKEN)
            ->assertDontSee('rahasia')
            ->assertDontSee('bocor@trunojoyo.ac.id')
            ->assertDontSee('triggered.admin.private@trunojoyo.ac.id');

        $this->actingAs($admin)
            ->get(route('admin.siakad-logs.show', $failedLog))
            ->assertOk()
            ->assertSee('connection_error')
            ->assertSee('[REDACTED]')
            ->assertDontSee(self::TEST_TOKEN)
            ->assertDontSee('abc12345')
            ->assertDontSee('rahasia@student.trunojoyo.ac.id')
            ->assertDontSee('triggered.admin.private@trunojoyo.ac.id');
    }

    public function test_failed_pb02_sync_automatically_creates_failed_log_record(): void
    {
        Config::set('siakad.base_url', 'https://siakad.example.test');
        Config::set('siakad.token', self::TEST_TOKEN);
        Config::set('siakad.endpoints.mahasiswa', '/api/mahasiswa');

        Http::fake(function () {
            throw new ConnectionException('Timeout saat akses token '.self::TEST_TOKEN);
        });

        try {
            app(SiakadSyncService::class)->syncMahasiswa();
            $this->fail('Expected SiakadConnectionException');
        } catch (SiakadConnectionException) {
            // Expected failure
        }

        $log = SiakadSyncLog::latest('id')->firstOrFail();

        $this->assertSame('failed', $log->status);
        $this->assertSame('connection_error', $log->error_code);
        $this->assertStringNotContainsString(self::TEST_TOKEN, (string) $log->summary_message);
    }

    public function test_admin_can_filter_and_paginate_sync_logs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $targetDate = CarbonImmutable::parse('2026-12-03 10:00:00');

        SiakadSyncLog::create([
            'source' => 'sisri',
            'sync_type' => 'mahasiswa',
            'status' => 'failed',
            'error_code' => 'invalid_response',
            'summary_message' => 'Respons SISRI gagal pada tanggal target.',
            'occurred_at' => $targetDate,
        ]);

        for ($i = 1; $i <= 17; $i++) {
            SiakadSyncLog::create([
                'source' => 'siakad',
                'sync_type' => 'dosen',
                'status' => 'success',
                'processed_count' => $i,
                'summary_message' => "Ringkasan SIAKAD #{$i}",
                'occurred_at' => CarbonImmutable::parse('2026-12-06 08:00:00')->addMinutes($i),
            ]);
        }

        // Filter by source, status, and date range
        $this->actingAs($admin)
            ->get(route('admin.siakad-logs.index', [
                'source' => 'sisri',
                'status' => 'failed',
                'date_from' => '2026-12-03',
                'date_to' => '2026-12-03',
            ]))
            ->assertOk()
            ->assertSee('Respons SISRI gagal pada tanggal target.')
            ->assertDontSee('Ringkasan SIAKAD #17');

        // Invalid date range rejected
        $this->actingAs($admin)
            ->get(route('admin.siakad-logs.index', [
                'date_from' => '2026-12-06',
                'date_to' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('date_to');

        // Pagination: page 1 has newest 15 SIAKAD items; page 2 has oldest items including SISRI.
        $this->actingAs($admin)
            ->get(route('admin.siakad-logs.index'))
            ->assertOk()
            ->assertSee('Ringkasan SIAKAD #17')
            ->assertDontSee('Respons SISRI gagal pada tanggal target.');

        $this->actingAs($admin)
            ->get(route('admin.siakad-logs.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Respons SISRI gagal pada tanggal target.');
    }

    public function test_non_admin_cannot_access_logs_and_logs_are_read_only(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $log = SiakadSyncLog::create([
            'source' => 'siakad',
            'sync_type' => 'mahasiswa',
            'status' => 'success',
            'summary_message' => 'Log audit tetap utuh.',
            'occurred_at' => CarbonImmutable::now(),
        ]);

        $this->get(route('admin.siakad-logs.index'))->assertRedirect(route('login'));
        $this->get(route('admin.siakad-logs.show', $log))->assertRedirect(route('login'));

        foreach (['mahasiswa', 'dosen', 'korprodi'] as $role) {
            $nonAdmin = User::factory()->create([
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($nonAdmin)
                ->get(route('admin.siakad-logs.index'))
                ->assertForbidden();

            $this->actingAs($nonAdmin)
                ->get(route('admin.siakad-logs.show', $log))
                ->assertForbidden();
        }

        // Read-only audit: no store/update/delete routes allowed even for admin.
        $this->actingAs($admin)->post('/admin/siakad-logs', [])->assertMethodNotAllowed();
        $this->actingAs($admin)->put("/admin/siakad-logs/{$log->id}", [])->assertMethodNotAllowed();
        $this->actingAs($admin)->patch("/admin/siakad-logs/{$log->id}", [])->assertMethodNotAllowed();
        $this->actingAs($admin)->delete("/admin/siakad-logs/{$log->id}")->assertMethodNotAllowed();

        $this->assertDatabaseHas('siakad_sync_logs', ['id' => $log->id]);
    }
}
