<?php

namespace Tests\Feature;

use App\Events\DrafRevisiDiunggah;
use App\Models\Bimbingan;
use App\Models\Dosen;
use App\Models\DrafRevisi;
use App\Models\KapasitasPembimbing;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\PengajuanPembimbing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BimbinganDanDrafRevisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_without_advisor_cannot_submit_guidance_or_draft(): void
    {
        $studentWithoutAdvisor = $this->createStudent();
        $otherStudent = $this->createStudent();
        $advisor = $this->createAdvisor();
        $otherAssignment = $this->assignAdvisor($otherStudent, $advisor, posisi: 1);

        $this->actingAs($studentWithoutAdvisor->user)
            ->get(route('mahasiswa.bimbingan.index'))
            ->assertOk()
            ->assertSee('belum memiliki penetapan dosen pembimbing');

        $this->post(route('mahasiswa.bimbingan.store'), [
            'pembimbing_skripsi_id' => $otherAssignment->id,
            'tanggal_bimbingan' => now()->toDateString(),
            'topik' => 'Bab 1 Pendahuluan',
            'keterangan' => 'Diskusi rumusan masalah.',
        ])->assertForbidden();

        $this->assertDatabaseCount('bimbingan', 0);
        $this->assertNull($studentWithoutAdvisor->fresh()->aktivitas_terakhir_at);
    }

    public function test_student_can_record_guidance_with_file_and_update_activity_timestamp_and_trigger_event(): void
    {
        Storage::fake(DrafRevisi::PRIVATE_DISK);
        Storage::fake('public');
        Event::fake([DrafRevisiDiunggah::class]);

        $student = $this->createStudent();
        $advisorOne = $this->createAdvisor();
        $advisorTwo = $this->createAdvisor();
        $assignmentOne = $this->assignAdvisor($student, $advisorOne, posisi: 1);
        $this->assignAdvisor($student, $advisorTwo, posisi: 2);

        $file = UploadedFile::fake()->createWithContent('bab-1-revisi.pdf', "%PDF-1.4\n%Valid PDF Content\n");

        $this->actingAs($student->user)
            ->post(route('mahasiswa.bimbingan.store'), [
                'pembimbing_skripsi_id' => $assignmentOne->id,
                'tanggal_bimbingan' => now()->toDateString(),
                'topik' => 'Konsultasi Bab 1',
                'keterangan' => 'Revisi latar belakang dan tujuan penelitian.',
                'file_draf' => $file,
            ])
            ->assertRedirect(route('mahasiswa.bimbingan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bimbingan', [
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignmentOne->id,
            'dosen_id' => $advisorOne->id,
            'topik' => 'Konsultasi Bab 1',
            'keterangan' => 'Revisi latar belakang dan tujuan penelitian.',
        ]);

        $draf = DrafRevisi::where('mahasiswa_id', $student->id)->firstOrFail();

        $this->assertSame(1, $draf->versi);
        $this->assertSame('bab-1-revisi.pdf', $draf->nama_file_asli);
        Storage::disk(DrafRevisi::PRIVATE_DISK)->assertExists($draf->path_file);
        Storage::disk('public')->assertMissing($draf->path_file);

        $this->assertNotNull($student->fresh()->aktivitas_terakhir_at);

        Event::assertDispatched(DrafRevisiDiunggah::class, function (DrafRevisiDiunggah $event) use ($draf, $student, $advisorOne): bool {
            return $event->drafRevisi->id === $draf->id
                && $event->mahasiswa->id === $student->id
                && $event->dosen->id === $advisorOne->id;
        });
    }

    public function test_multiple_draft_uploads_create_new_versions_and_preserve_old_files(): void
    {
        Storage::fake(DrafRevisi::PRIVATE_DISK);
        Event::fake([DrafRevisiDiunggah::class]);

        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        $firstFile = UploadedFile::fake()->createWithContent('skripsi-v1.pdf', "%PDF-1.4\n%Version 1\n");
        $secondFile = UploadedFile::fake()->createWithContent('skripsi-v2.pdf', "%PDF-1.4\n%Version 2\n");

        $this->actingAs($student->user)
            ->post(route('mahasiswa.bimbingan.draf.store'), [
                'pembimbing_skripsi_id' => $assignment->id,
                'file_draf' => $firstFile,
                'catatan' => 'Unggahan versi pertama',
            ])
            ->assertRedirect(route('mahasiswa.bimbingan.index'));

        $this->post(route('mahasiswa.bimbingan.draf.store'), [
            'pembimbing_skripsi_id' => $assignment->id,
            'file_draf' => $secondFile,
            'catatan' => 'Unggahan versi kedua',
        ])->assertRedirect(route('mahasiswa.bimbingan.index'));

        $versions = DrafRevisi::where('mahasiswa_id', $student->id)
            ->orderBy('versi')
            ->get();

        $this->assertCount(2, $versions);
        $this->assertSame(1, $versions[0]->versi);
        $this->assertSame(2, $versions[1]->versi);
        $this->assertNotSame($versions[0]->path_file, $versions[1]->path_file);

        Storage::disk(DrafRevisi::PRIVATE_DISK)->assertExists($versions[0]->path_file);
        Storage::disk(DrafRevisi::PRIVATE_DISK)->assertExists($versions[1]->path_file);

        Event::assertDispatched(DrafRevisiDiunggah::class, 2);
    }

    public function test_invalid_mime_type_and_oversized_files_are_rejected(): void
    {
        Storage::fake(DrafRevisi::PRIVATE_DISK);

        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        $invalidExtensionFile = UploadedFile::fake()->createWithContent('payload.php', '<?php echo "hack";');
        $oversizedPdf = UploadedFile::fake()->create('terlalu-besar.pdf', 11000, 'application/pdf');

        $this->actingAs($student->user)
            ->post(route('mahasiswa.bimbingan.draf.store'), [
                'pembimbing_skripsi_id' => $assignment->id,
                'file_draf' => $invalidExtensionFile,
            ])
            ->assertSessionHasErrors('file_draf');

        $this->post(route('mahasiswa.bimbingan.draf.store'), [
            'pembimbing_skripsi_id' => $assignment->id,
            'file_draf' => $oversizedPdf,
        ])->assertSessionHasErrors('file_draf');

        $this->assertDatabaseCount('draf_revisi', 0);
        $this->assertNull($student->fresh()->aktivitas_terakhir_at);
    }

    public function test_private_file_download_is_restricted_to_owning_student_and_target_advisor(): void
    {
        Storage::fake(DrafRevisi::PRIVATE_DISK);

        $student = $this->createStudent();
        $otherStudent = $this->createStudent();
        $targetAdvisor = $this->createAdvisor();
        $otherAdvisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $targetAdvisor, posisi: 1);
        $this->assignAdvisor($student, $otherAdvisor, posisi: 2);

        $file = UploadedFile::fake()->createWithContent('draf-privat.pdf', "%PDF-1.4\n%Private Draft\n");

        $this->actingAs($student->user)
            ->post(route('mahasiswa.bimbingan.draf.store'), [
                'pembimbing_skripsi_id' => $assignment->id,
                'file_draf' => $file,
            ])
            ->assertRedirect();

        $draf = DrafRevisi::firstOrFail();

        // Owning student can download.
        $this->actingAs($student->user)
            ->get(route('draf-revisi.download', $draf))
            ->assertOk();

        // Target advisor can view and download.
        $this->actingAs($targetAdvisor->user)
            ->get(route('dosen.bimbingan.index'))
            ->assertOk()
            ->assertSee('draf-privat.pdf');

        $this->get(route('draf-revisi.download', $draf))
            ->assertOk();

        // Other student cannot download.
        $this->actingAs($otherStudent->user)
            ->get(route('draf-revisi.download', $draf))
            ->assertForbidden();

        // Other advisor (not the target advisor of this draft) cannot download.
        $this->actingAs($otherAdvisor->user)
            ->get(route('draf-revisi.download', $draf))
            ->assertForbidden();

        // Korprodi/Admin cannot download via this student-advisor endpoint.
        $korprodi = User::factory()->create(['role' => 'korprodi', 'is_active' => true]);
        $this->actingAs($korprodi)
            ->get(route('draf-revisi.download', $draf))
            ->assertForbidden();
    }

    public function test_guidance_and_draft_history_are_ordered_by_date_descending(): void
    {
        $student = $this->createStudent();
        $advisor = $this->createAdvisor();
        $assignment = $this->assignAdvisor($student, $advisor, posisi: 1);

        Bimbingan::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'tanggal_bimbingan' => now()->subDays(5)->toDateString(),
            'topik' => 'Topik Lama',
            'keterangan' => 'Catatan lama',
            'status' => 'submitted',
        ]);

        Bimbingan::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'tanggal_bimbingan' => now()->toDateString(),
            'topik' => 'Topik Terbaru',
            'keterangan' => 'Catatan terbaru',
            'status' => 'submitted',
        ]);

        DrafRevisi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'versi' => 1,
            'nama_file_asli' => 'lama.pdf',
            'path_file' => 'bimbingan-draf/lama.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_file' => 1024,
            'tanggal_unggah' => now()->subDays(2),
            'status' => 'submitted',
        ]);

        DrafRevisi::create([
            'mahasiswa_id' => $student->id,
            'pembimbing_skripsi_id' => $assignment->id,
            'dosen_id' => $advisor->id,
            'versi' => 2,
            'nama_file_asli' => 'terbaru.pdf',
            'path_file' => 'bimbingan-draf/terbaru.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_file' => 2048,
            'tanggal_unggah' => now(),
            'status' => 'submitted',
        ]);

        $this->actingAs($student->user)
            ->get(route('mahasiswa.bimbingan.index'))
            ->assertOk()
            ->assertSeeInOrder(['Topik Terbaru', 'Topik Lama'])
            ->assertSeeInOrder(['terbaru.pdf', 'lama.pdf']);

        $this->actingAs($advisor->user)
            ->get(route('dosen.bimbingan.index'))
            ->assertOk()
            ->assertSeeInOrder(['Topik Terbaru', 'Topik Lama'])
            ->assertSeeInOrder(['terbaru.pdf', 'lama.pdf']);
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
}
