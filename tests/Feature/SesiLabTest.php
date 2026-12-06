<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\KapasitasPembimbing;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanPembimbing;
use App\Models\SesiLab;
use App\Models\User;
use App\Services\Skripsi\InactivityEvaluationService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SesiLabTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_first_lab_session_is_saved_as_pending_and_updates_pb08_activity(): void
    {
        Storage::fake(SesiLab::PRIVATE_DISK);
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        $student = $this->createStudent();
        $student->aktivitas_terakhir_at = $now->subDays(31);
        $student->status_keaktifan = Mahasiswa::KEAKTIFAN_PASIF;
        $student->hari_inaktif = 31;
        $student->save();

        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        $file = UploadedFile::fake()->createWithContent('log-lab-1.pdf', "%PDF-1.4\n%Lab Log 1\n");

        $this->actingAs($student->user)
            ->post(route('mahasiswa.sesi-lab.store'), [
                'pembimbing_skripsi_id' => $assignment->id,
                'tanggal_sesi' => $now->toDateString(),
                'waktu_mulai' => '08:00',
                'waktu_selesai' => '10:00',
                'ruang_lab' => 'Lab RPL',
                'deskripsi_progres' => 'Pengujian modul sinkronisasi pada server lab.',
                'file_log' => $file,
            ])
            ->assertRedirect(route('mahasiswa.sesi-lab.index'))
            ->assertSessionHas('success');

        $sesi = SesiLab::firstOrFail();

        $this->assertSame(SesiLab::STATUS_PENDING, $sesi->status);
        $this->assertSame('Lab RPL', $sesi->ruang_lab);
        Storage::disk(SesiLab::PRIVATE_DISK)->assertExists($sesi->path_file);

        // Pending session does NOT count toward verified minimum.
        $this->actingAs($student->user)
            ->get(route('mahasiswa.sesi-lab.index'))
            ->assertOk()
            ->assertSee('0 / 5 sesi')
            ->assertSee('Belum Memenuhi Minimum')
            ->assertSee('Menunggu Verifikasi');

        // PB-08 activity timestamp and status immediately recalculated to Aktif.
        $student->refresh();
        $this->assertSame(Mahasiswa::KEAKTIFAN_AKTIF, $student->status_keaktifan);
        $this->assertSame(0, $student->hari_inaktif);
    }

    public function test_verification_increments_counter_and_rejection_with_notes_does_not(): void
    {
        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        $sesiPertama = $this->createLabSession($student, $assignment, '2026-12-01', '08:00:00', '10:00:00');
        $sesiKedua = $this->createLabSession($student, $assignment, '2026-12-02', '08:00:00', '10:00:00');

        // Rejecting requires notes.
        $this->actingAs($advisor->user)
            ->patch(route('dosen.sesi-lab.verify', $sesiPertama), [
                'keputusan' => SesiLab::STATUS_REJECTED,
            ])
            ->assertSessionHasErrors('catatan_verifikasi');

        // Reject sesiPertama -> verified count remains 0.
        $this->patch(route('dosen.sesi-lab.verify', $sesiPertama), [
            'keputusan' => SesiLab::STATUS_REJECTED,
            'catatan_verifikasi' => 'Lampiran log belum ditandatangani asisten lab.',
        ])->assertRedirect();

        $this->assertDatabaseHas('sesi_lab', [
            'id' => $sesiPertama->id,
            'status' => SesiLab::STATUS_REJECTED,
            'catatan_verifikasi' => 'Lampiran log belum ditandatangani asisten lab.',
            'diverifikasi_oleh_dosen_id' => $advisor->id,
        ]);

        // Verify sesiKedua -> verified count becomes 1.
        $this->patch(route('dosen.sesi-lab.verify', $sesiKedua), [
            'keputusan' => SesiLab::STATUS_VERIFIED,
            'catatan_verifikasi' => 'Valid.',
        ])->assertRedirect();

        // Duplicate decision blocked.
        $this->patch(route('dosen.sesi-lab.verify', $sesiKedua), [
            'keputusan' => SesiLab::STATUS_REJECTED,
            'catatan_verifikasi' => 'Tidak boleh ubah lagi.',
        ])->assertUnprocessable();

        $this->actingAs($student->user)
            ->get(route('mahasiswa.sesi-lab.index'))
            ->assertOk()
            ->assertSee('1 / 5 sesi')
            ->assertSee('Belum Memenuhi Minimum')
            ->assertSee('Lampiran log belum ditandatangani asisten lab.');
    }

    public function test_four_verified_sessions_not_minimum_and_five_verified_sessions_meets_minimum(): void
    {
        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        for ($i = 1; $i <= 4; $i++) {
            $this->createLabSession(
                $student,
                $assignment,
                "2026-12-0{$i}",
                '08:00:00',
                '10:00:00',
                SesiLab::STATUS_VERIFIED
            );
        }

        // Extra pending & rejected sessions must NOT count toward minimum 5.
        $this->createLabSession($student, $assignment, '2026-12-05', '08:00:00', '10:00:00', SesiLab::STATUS_PENDING);
        $this->createLabSession($student, $assignment, '2026-12-05', '13:00:00', '15:00:00', SesiLab::STATUS_REJECTED);

        $this->actingAs($student->user)
            ->get(route('mahasiswa.sesi-lab.index'))
            ->assertOk()
            ->assertSee('4 / 5 sesi')
            ->assertSee('Belum Memenuhi Minimum');

        // Verify the 5th session -> reaches minimum!
        $pendingSession = SesiLab::where('status', SesiLab::STATUS_PENDING)->firstOrFail();

        $this->actingAs($advisor->user)
            ->patch(route('dosen.sesi-lab.verify', $pendingSession), [
                'keputusan' => SesiLab::STATUS_VERIFIED,
            ])
            ->assertRedirect();

        $this->actingAs($student->user)
            ->get(route('mahasiswa.sesi-lab.index'))
            ->assertOk()
            ->assertSee('5 / 5 sesi')
            ->assertSee('Memenuhi Minimum Sesi');
    }

    public function test_overlapping_duplicate_sessions_are_rejected_and_invalid_files_are_blocked(): void
    {
        Storage::fake(SesiLab::PRIVATE_DISK);
        $now = CarbonImmutable::parse('2026-12-06 10:00:00');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);

        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        $this->createLabSession($student, $assignment, $now->toDateString(), '09:00:00', '11:00:00', SesiLab::STATUS_PENDING);

        // Overlapping time slot (10:00 - 12:00) is rejected.
        $this->actingAs($student->user)
            ->post(route('mahasiswa.sesi-lab.store'), [
                'pembimbing_skripsi_id' => $assignment->id,
                'tanggal_sesi' => $now->toDateString(),
                'waktu_mulai' => '10:00',
                'waktu_selesai' => '12:00',
                'deskripsi_progres' => 'Sesi duplikat bertabrakan.',
            ])
            ->assertSessionHasErrors('waktu_mulai');

        // Invalid MIME / oversized file rejected on non-overlapping date.
        $invalidFile = UploadedFile::fake()->createWithContent('malware.php', '<?php echo 1;');
        $oversizedFile = UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf');

        $this->post(route('mahasiswa.sesi-lab.store'), [
            'pembimbing_skripsi_id' => $assignment->id,
            'tanggal_sesi' => $now->subDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
            'deskripsi_progres' => 'Sesi dengan file invalid.',
            'file_log' => $invalidFile,
        ])->assertSessionHasErrors('file_log');

        $this->post(route('mahasiswa.sesi-lab.store'), [
            'pembimbing_skripsi_id' => $assignment->id,
            'tanggal_sesi' => $now->subDay()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '11:00',
            'deskripsi_progres' => 'Sesi dengan file terlalu besar.',
            'file_log' => $oversizedFile,
        ])->assertSessionHasErrors('file_log');

        $this->assertDatabaseCount('sesi_lab', 1);
    }

    public function test_other_users_and_unrelated_advisors_cannot_access_verify_or_download_lab_sessions(): void
    {
        Storage::fake(SesiLab::PRIVATE_DISK);

        $student = $this->createStudent();
        $otherStudent = $this->createStudent();
        $targetAdvisor = $this->createAdvisor();
        $unrelatedAdvisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $targetAdvisor, posisi: 1);

        $file = UploadedFile::fake()->createWithContent('bukti-lab.pdf', "%PDF-1.4\n%Private Lab\n");

        $this->actingAs($student->user)
            ->post(route('mahasiswa.sesi-lab.store'), [
                'pembimbing_skripsi_id' => $assignment->id,
                'tanggal_sesi' => now()->toDateString(),
                'waktu_mulai' => '08:00',
                'waktu_selesai' => '10:00',
                'deskripsi_progres' => 'Catatan lab privat.',
                'file_log' => $file,
            ])
            ->assertRedirect();

        $sesi = SesiLab::firstOrFail();

        // Other student cannot submit under student's advisor assignment or download file.
        $this->actingAs($otherStudent->user)
            ->post(route('mahasiswa.sesi-lab.store'), [
                'pembimbing_skripsi_id' => $assignment->id,
                'tanggal_sesi' => now()->toDateString(),
                'waktu_mulai' => '13:00',
                'waktu_selesai' => '15:00',
                'deskripsi_progres' => 'Pembajakan sesi.',
            ])
            ->assertForbidden();

        $this->get(route('sesi-lab.download', $sesi))->assertForbidden();

        // Unrelated advisor does not see session, cannot verify, and cannot download.
        $this->actingAs($unrelatedAdvisor->user)
            ->get(route('dosen.sesi-lab.index'))
            ->assertOk()
            ->assertDontSee('Catatan lab privat.');

        $this->patch(route('dosen.sesi-lab.verify', $sesi), [
            'keputusan' => SesiLab::STATUS_VERIFIED,
        ])->assertForbidden();

        $this->get(route('sesi-lab.download', $sesi))->assertForbidden();

        // Target advisor and owning student CAN download.
        $this->actingAs($targetAdvisor->user)
            ->get(route('sesi-lab.download', $sesi))
            ->assertOk();

        $this->actingAs($student->user)
            ->get(route('sesi-lab.download', $sesi))
            ->assertOk();

        // Inactivity service recognizes lab session date as activity source.
        $refDate = app(InactivityEvaluationService::class)->resolveReferenceDate($student->fresh());
        $this->assertNotNull($refDate);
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

    private function createLabSession(
        Mahasiswa $student,
        PembimbingSkripsi $assignment,
        string $date,
        string $startTime,
        string $endTime,
        string $status = SesiLab::STATUS_PENDING
    ): SesiLab {
        return SesiLab::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $assignment->dosen_id,
            'tanggal_sesi' => $date,
            'waktu_mulai' => $startTime,
            'waktu_selesai' => $endTime,
            'ruang_lab' => 'Lab Sistem Informasi',
            'deskripsi_progres' => "Pengerjaan modul pada {$date}",
            'status' => $status,
        ]);
    }
}
