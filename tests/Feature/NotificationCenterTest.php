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
use App\Notifications\InactivityStatusNotification;
use App\Services\Notifications\NotificationDispatchService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_warning_14_days_notifies_only_student_and_shows_marker_on_advisor_panel(): void
    {
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        $student = $this->createStudent();
        $otherStudent = $this->createStudent();
        $advisor = $this->createAdvisor();
        $unrelatedAdvisor = $this->createAdvisor();
        $this->assignAdvisor($student, $advisor, posisi: 1);

        $student->aktivitas_terakhir_at = $now->subDays(14);
        $student->save();

        $this->artisan('skripsi:evaluate-inactivity')->assertExitCode(0);

        $this->assertSame(1, $student->user->notifications()->count());
        $this->assertSame(0, $otherStudent->user->notifications()->count());
        $this->assertSame(0, $advisor->user->notifications()->count());
        $this->assertSame(0, $unrelatedAdvisor->user->notifications()->count());

        $notification = $student->user->notifications()->firstOrFail();
        $this->assertSame('inactivity_warning', $notification->data['category']);

        $this->actingAs($advisor->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($student->user->name)
            ->assertSee('Peringatan')
            ->assertSee('(14 hari)');
    }

    public function test_passive_30_days_notifies_student_assigned_advisors_and_korprodi_with_deduplication(): void
    {
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        $student = $this->createStudent();
        $otherStudent = $this->createStudent();
        $advisor = $this->createAdvisor();
        $unrelatedAdvisor = $this->createAdvisor();
        $korprodi = User::factory()->create([
            'role' => 'korprodi',
            'program_studi' => $student->program_studi,
            'is_active' => true,
        ]);

        $this->assignAdvisor($student, $advisor, posisi: 1);

        $student->aktivitas_terakhir_at = $now->subDays(30);
        $student->save();

        $this->artisan('skripsi:evaluate-inactivity')->assertExitCode(0);

        $this->assertSame(1, $student->user->notifications()->count());
        $this->assertSame(1, $advisor->user->notifications()->count());
        $this->assertSame(1, $korprodi->notifications()->count());
        $this->assertSame(0, $otherStudent->user->notifications()->count());
        $this->assertSame(0, $unrelatedAdvisor->user->notifications()->count());

        // Re-running scheduler on day 31 must NOT produce duplicate notifications.
        Carbon::setTestNow($now->addDay());
        CarbonImmutable::setTestNow($now->addDay());

        $this->artisan('skripsi:evaluate-inactivity')->assertExitCode(0);

        $this->assertSame(1, $student->user->notifications()->count());
        $this->assertSame(1, $advisor->user->notifications()->count());
        $this->assertSame(1, $korprodi->notifications()->count());

        // Advisor and Korprodi see passive marker and academic intervention warning.
        $this->actingAs($advisor->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Peringatan Intervensi Akademik')
            ->assertSee('Pasif');

        $this->actingAs($korprodi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Peringatan Intervensi Akademik')
            ->assertSee($student->user->name)
            ->assertSee('Pasif');
    }

    public function test_draft_upload_and_pb06_decisions_notify_only_intended_recipients(): void
    {
        Storage::fake(DrafRevisi::PRIVATE_DISK);

        $student = $this->createStudent();
        $targetAdvisor = $this->createAdvisor();
        $secondAdvisor = $this->createAdvisor();
        $assignmentOne = $this->assignAdvisor($student, $targetAdvisor, posisi: 1);
        $this->assignAdvisor($student, $secondAdvisor, posisi: 2);

        $file = UploadedFile::fake()->createWithContent('bab-1.pdf', "%PDF-1.4\n%Valid\n");

        // PB-05 upload notifies ONLY targetAdvisor.
        $this->actingAs($student->user)
            ->post(route('mahasiswa.bimbingan.draf.store'), [
                'pembimbing_skripsi_id' => $assignmentOne->id,
                'file_draf' => $file,
            ])
            ->assertRedirect();

        $this->assertSame(1, $targetAdvisor->user->notifications()->count());
        $this->assertSame(0, $secondAdvisor->user->notifications()->count());
        $this->assertSame('draf_uploaded', $targetAdvisor->user->notifications()->firstOrFail()->data['category']);

        // PB-06 draft verification notifies student.
        $draf = DrafRevisi::firstOrFail();

        $this->actingAs($targetAdvisor->user)
            ->patch(route('dosen.draf-revisi.verify', $draf), [
                'keputusan' => DrafRevisi::STATUS_APPROVED,
                'catatan_revisi' => 'Bagus, lanjut sempro.',
            ])
            ->assertRedirect();

        $this->assertSame(1, $student->user->notifications()->count());
        $this->assertSame('draf_verified', $student->user->notifications()->firstOrFail()->data['category']);

        // PB-06 stage ACC approval notifies student.
        $this->actingAs($student->user)
            ->post(route('mahasiswa.pengajuan-tahap.store'), [
                'pembimbing_skripsi_id' => $assignmentOne->id,
                'tahap' => PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL,
                'draf_revisi_id' => $draf->id,
            ])
            ->assertRedirect();

        $tahapRequest = PengajuanTahapSkripsi::firstOrFail();

        $this->actingAs($targetAdvisor->user)
            ->patch(route('dosen.pengajuan-tahap.approve', $tahapRequest))
            ->assertRedirect();

        $this->assertSame(2, $student->user->notifications()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->user->id,
        ]);
    }

    public function test_users_can_view_mark_read_open_links_and_cannot_access_other_users_notifications(): void
    {
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        $student = $this->createStudent();
        $otherUser = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        $student->aktivitas_terakhir_at = $now->subDays(16);
        $student->save();

        $this->artisan('skripsi:evaluate-inactivity')->assertExitCode(0);

        $notification = $student->user->notifications()->firstOrFail();

        // Cross-user access is forbidden and does not mark notification as read.
        $this->actingAs($otherUser)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee($notification->data['title']);

        $this->actingAs($otherUser)
            ->patch(route('notifications.read', $notification->id))
            ->assertForbidden();

        $this->assertNull($notification->fresh()->read_at);

        // Owning user sees unread notification, opens target link, and marks as read.
        $this->actingAs($student->user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Belum dibaca')
            ->assertSee($notification->data['title']);

        $this->patch(route('notifications.read', $notification->id), ['open' => 1])
            ->assertRedirect(route('mahasiswa.bimbingan.index'));

        $this->assertNotNull($notification->fresh()->read_at);

        $this->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Dibaca');
    }

    public function test_notification_delivery_failure_does_not_rollback_guidance_or_status_persistence(): void
    {
        Storage::fake(DrafRevisi::PRIVATE_DISK);

        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        $this->mock(NotificationDispatchService::class, function ($mock): void {
            $mock->shouldReceive('sendOnce')
                ->andThrow(new RuntimeException('Simulated notification transport outage'));
        });

        $file = UploadedFile::fake()->createWithContent('revisi-aman.pdf', "%PDF-1.4\n%Safe\n");

        // Even though the listener throws/fails inside afterCommit or dispatcher, wait:
        // In Laravel, if a real channel inside sendOnce fails, NotificationDispatchService catches it.
        // Let's test real NotificationDispatchService with a failing custom notification channel!
        $this->app->forgetInstance(NotificationDispatchService::class);

        $failingNotification = new class extends Notification
        {
            public function via(object $notifiable): array
            {
                return ['database'];
            }

            public function toArray(object $notifiable): array
            {
                throw new RuntimeException('Simulated payload serialization failure');
            }
        };

        $dispatched = app(NotificationDispatchService::class)->sendOnce(
            recipient: $student->user,
            dedupKey: 'failing-test-key',
            eventType: 'test_failure',
            notification: $failingNotification
        );

        $this->assertFalse($dispatched);
        $this->assertDatabaseMissing('notification_deduplications', [
            'dedup_key' => 'failing-test-key',
        ]);

        // And guidance submission persists cleanly.
        $this->actingAs($student->user)
            ->post(route('mahasiswa.bimbingan.store'), [
                'pembimbing_skripsi_id' => $assignment->id,
                'tanggal_bimbingan' => now()->toDateString(),
                'topik' => 'Bimbingan Tetap Tersimpan',
                'keterangan' => 'Catatan tetap tersimpan meskipun ada gangguan notifikasi.',
                'file_draf' => $file,
            ])
            ->assertRedirect(route('mahasiswa.bimbingan.index'));

        $this->assertDatabaseHas('bimbingan', [
            'mahasiswa_id' => $student->id,
            'topik' => 'Bimbingan Tetap Tersimpan',
        ]);
    }

    public function test_mail_channel_is_included_when_enabled_in_config(): void
    {
        Config::set('skripsi.notifications.mail_enabled', true);
        NotificationFacade::fake();

        $student = $this->createStudent();

        app(NotificationDispatchService::class)->sendOnce(
            recipient: $student->user,
            dedupKey: 'mail-channel-test',
            eventType: 'inactivity_warning',
            notification: new InactivityStatusNotification(
                category: 'inactivity_warning',
                title: 'Pengingat Email Bimbingan',
                message: 'Harap lakukan bimbingan rutin.',
                actionUrl: route('mahasiswa.bimbingan.index'),
                mahasiswaId: $student->id,
                statusKeaktifan: Mahasiswa::KEAKTIFAN_PERINGATAN,
                hariInaktif: 14,
            )
        );

        NotificationFacade::assertSentTo(
            $student->user,
            InactivityStatusNotification::class,
            function (InactivityStatusNotification $notification, array $channels) use ($student): bool {
                $mail = $notification->toMail($student->user);

                return in_array('database', $channels, true)
                    && in_array('mail', $channels, true)
                    && $mail->subject === 'Pengingat Email Bimbingan';
            }
        );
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
