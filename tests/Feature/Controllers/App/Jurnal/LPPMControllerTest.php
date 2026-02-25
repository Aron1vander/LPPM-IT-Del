<?php

namespace Tests\Feature\Controllers\App\Jurnal;

use App\Http\Controllers\App\Jurnal\LPPMController;
use App\Models\Artefak;
use App\Models\Jurnal;
use App\Models\JurnalReview;
use App\Models\User;
use App\Models\UserProfileModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LPPMControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        Schema::create('t_user_profiles', function (Blueprint $table) {
            $table->string('user_id')->primary();
            $table->string('nama')->nullable();
            $table->timestamps();
        });

        Schema::create('t_journals', function (Blueprint $table) {
            $table->id();
            $table->string('user_id')->nullable();
            $table->string('judul_makalah')->nullable();
            $table->integer('last_step')->nullable();
            $table->integer('progress')->nullable();
            $table->string('status_label')->nullable();
            $table->boolean('finalisasi_complete')->nullable();
            $table->timestamps();
        });

        Schema::create('t_journal_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journal_id');
            $table->string('status')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('t_artefak', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journal_id')->nullable();
            $table->string('surat_permohonan')->nullable();
            $table->string('surat_permohonan_dana')->nullable();
            $table->timestamps();
        });

        Route::middleware('web')->group(function () {
            Route::get('/lppm/jurnal', [LPPMController::class, 'pengajuanDana']);
            Route::post('/lppm/jurnal/{journal}/approve', [LPPMController::class, 'approve']);
            Route::post('/lppm/jurnal/{journal}/reject', [LPPMController::class, 'reject']);
            Route::get('/lppm/jurnal/{journal}', [LPPMController::class, 'detail']);
            Route::post('/lppm/jurnal/{journal}/upload', [LPPMController::class, 'uploadSuratPermohonan']);
        });
    }

    private function loginLppm(): User
    {
        $user = User::create([
            'id' => uniqid('lppm_'),
            'name' => 'LPPM',
            'email' => 'lppm@test.com',
            'password' => bcrypt('x'),
        ]);

        UserProfileModel::create([
            'user_id' => $user->id,
            'nama' => 'Admin LPPM',
        ]);

        $this->actingAs($user);

        return $user;
    }

    private function createJournal(array $override = []): Jurnal
    {
        return Jurnal::create(array_merge([
            'user_id' => auth()->id(),
            'judul_makalah' => 'Judul Test',
            'last_step' => 7,
            'progress' => 70,
            'status_label' => 'Menunggu LPPM',
        ], $override));
    }

    /** @test */
    public function pengajuan_dana_menampilkan_halaman()
    {
        $this->loginLppm();
        $this->createJournal();

        $this->get('/lppm/jurnal')->assertOk();
    }

    /** @test */
    public function approve_dengan_review()
    {
        $this->loginLppm();
        $journal = $this->createJournal();

        JurnalReview::create([
            'journal_id' => $journal->id,
            'status' => 'menunggu_lppm',
        ]);

        $this->post("/lppm/jurnal/{$journal->id}/approve")
            ->assertRedirect();

        $this->assertEquals('Disetujui LPPM', $journal->fresh()->status_label);
    }

    /** @test */
    public function approve_tanpa_review_tetap_update_jurnal()
    {
        $this->loginLppm();
        $journal = $this->createJournal();

        $this->post("/lppm/jurnal/{$journal->id}/approve")
            ->assertRedirect();

        $this->assertEquals('Disetujui LPPM', $journal->fresh()->status_label);
    }

    /** @test */
    public function reject_dengan_catatan()
    {
        $this->loginLppm();
        $journal = $this->createJournal();

        JurnalReview::create([
            'journal_id' => $journal->id,
        ]);

        $this->post("/lppm/jurnal/{$journal->id}/reject", [
            'catatan' => 'Tidak layak',
        ])->assertRedirect();

        $this->assertEquals('Ditolak LPPM', $journal->fresh()->status_label);
    }

    /** @test */
    public function detail_belum_selesai_jika_belum_upload_surat()
    {
        $this->loginLppm();
        $journal = $this->createJournal([
            'status_label' => 'Disetujui LPPM',
        ]);

        $this->get("/lppm/jurnal/{$journal->id}")
            ->assertOk();
    }

    /** @test */
    public function detail_selesai_jika_disetujui_dan_surat_ada()
    {
        $this->loginLppm();
        $journal = $this->createJournal([
            'status_label' => 'Disetujui LPPM',
        ]);

        Artefak::create([
            'journal_id' => $journal->id,
            'surat_permohonan_dana' => 'file.pdf',
        ]);

        $this->get("/lppm/jurnal/{$journal->id}")
            ->assertOk();
    }

    /** @test */
    public function upload_surat_update_status_dan_artefak()
    {
        Storage::fake('public');

        $this->loginLppm();
        $journal = $this->createJournal();

        $file = UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf');

        $this->post("/lppm/jurnal/{$journal->id}/upload", [
            'surat_permohonan' => $file,
        ])->assertRedirect();

        $journal->refresh();

        $this->assertEquals('Menunggu Konfirmasi Keuangan', $journal->status_label);
        $this->assertEquals(8, $journal->last_step);
        $this->assertTrue((bool) $journal->finalisasi_complete);
    }
}
