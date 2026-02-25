<?php

namespace Tests\Feature\Controllers\App\Jurnal;

use App\Http\Controllers\App\Jurnal\JurnalReviewController;
use App\Models\HasilReview;
use App\Models\Jurnal;
use App\Models\JurnalReview;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JurnalReviewControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! app()->runningInConsole()) {
            Storage::fake('public');
        }

        /*
        |--------------------------------------------------------------------------
        | SCHEMA DUMMY (KONTRAKTUAL + TAMBAHAN YANG DIPAKAI CONTROLLER)
        |--------------------------------------------------------------------------
        */

        Schema::create('users', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name')->nullable();
            $table->string('nidn')->nullable();
            $table->string('prodi')->nullable();
            $table->timestamps();
        });

        Schema::create('t_journals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('judul_makalah')->nullable();
            $table->string('submit_paper_path')->nullable();
            $table->integer('last_step')->nullable();
            $table->integer('progress')->nullable();
            $table->string('status_label')->nullable();
            $table->timestamps();
        });

        Schema::create('t_journal_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journal_id');
            $table->string('reviewer_id');
            $table->string('status')->nullable();
            $table->text('catatan')->nullable();
            $table->text('komentar')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('t_hasil_review', function (Blueprint $table) {
            $table->id();
            $table->string('review_id');
            $table->unsignedBigInteger('journal_id')->nullable();
            $table->unsignedBigInteger('reviewer_id')->nullable();
            $table->integer('review_ke')->nullable();
            $table->text('catatan')->nullable();
            $table->string('kategori')->nullable();
            $table->integer('nilai')->nullable();
            $table->string('status_perbaikan')->nullable();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | ROUTE DUMMY (SEMUA METHOD CONTROLLER)
        |--------------------------------------------------------------------------
        */

        Route::middleware('web')->group(function () {

            // ===============================
            // ROUTE STATIK (HARUS DI ATAS)
            // ===============================

            Route::get('/review/jurnal', [JurnalReviewController::class, 'index']);

            Route::get('/review/jurnal/disetujui', fn () => 'ok')
                ->name('review.jurnal.disetujui');

            Route::get('/review/jurnal/approved', [JurnalReviewController::class, 'approved']);
            Route::get('/review/jurnal/final', [JurnalReviewController::class, 'finalList']);

            // ===============================
            // ROUTE DENGAN PARAMETER
            // ===============================

            Route::post('/review/jurnal/{review}/approve', [JurnalReviewController::class, 'approve']);
            Route::post('/review/jurnal/{review}/reject', [JurnalReviewController::class, 'reject']);
            Route::post('/review/jurnal/{review}/submit', [JurnalReviewController::class, 'submitReview']);
            Route::post('/review/jurnal/{review}/final', [JurnalReviewController::class, 'confirmFinal']);

            Route::get('/review/jurnal/{review}/download', [JurnalReviewController::class, 'download']);
            Route::get('/review/jurnal/{review}/formulir', [JurnalReviewController::class, 'downloadFormulirReviewer']);

            Route::post(
                '/review/jurnal/{journal}/{review}/perbaikan',
                [JurnalReviewController::class, 'submitPerbaikan']
            )->name('registrasi.jurnal.step4');

            Route::get('/review/jurnal/{review}', [JurnalReviewController::class, 'show']);
        });

    }

    /*
    |--------------------------------------------------------------------------
    | HELPER
    |--------------------------------------------------------------------------
    */

    private function createUser(string $id, string $name): User
    {
        return User::create([
            'id' => $id,
            'name' => $name,
        ]);
    }

    private function loginReviewer(): User
    {
        $user = $this->createUser('reviewer-1', 'Reviewer');
        $this->actingAs($user);

        return $user;
    }

    private function createJournal(User $author): Jurnal
    {
        return Jurnal::create([
            'user_id' => $author->id,
            'judul_makalah' => 'Judul Jurnal',
            'submit_paper_path' => 'papers/test.pdf',
            'last_step' => 3,
        ]);
    }

    private function createReview(User $reviewer, Jurnal $journal): JurnalReview
    {
        return JurnalReview::create([
            'journal_id' => $journal->id,
            'reviewer_id' => $reviewer->id,
            'status' => 'menunggu_direview',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TEST ASLI (TIDAK DIUBAH)
    |--------------------------------------------------------------------------
    */

    /** @test */
    public function reviewer_bisa_melihat_jurnal_masuk()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-1', 'Author');

        $this->createReview($reviewer, $this->createJournal($author));

        $this->get('/review/jurnal')->assertOk();
    }

    /** @test */
    public function reviewer_bisa_menyetujui_jurnal()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-1', 'Author');

        $review = $this->createReview($reviewer, $this->createJournal($author));

        $this->post("/review/jurnal/{$review->id}/approve")->assertRedirect();

        $this->assertDatabaseHas('t_journal_reviews', [
            'id' => $review->id,
            'status' => 'disetujui',
        ]);
    }

    /** @test */
    public function reviewer_bisa_menolak_jurnal()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-1', 'Author');

        $review = $this->createReview($reviewer, $this->createJournal($author));

        $this->post("/review/jurnal/{$review->id}/reject", [
            'komentar' => 'Perlu revisi',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('t_journal_reviews', [
            'id' => $review->id,
            'status' => 'ditolak',
        ]);
    }

    /** @test */
    public function reviewer_bisa_melihat_halaman_review()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-1', 'Author');

        $review = $this->createReview($reviewer, $this->createJournal($author));

        $this->get("/review/jurnal/{$review->id}")->assertOk();
    }

    /** @test */
    public function reviewer_bisa_submit_catatan_review()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-1', 'Author');

        $review = $this->createReview($reviewer, $this->createJournal($author));

        $this->post("/review/jurnal/{$review->id}/submit", [
            'notes' => [
                [
                    'catatan' => 'Perbaiki abstrak',
                    'kategori' => 'minor',
                    'nilai' => 80,
                ],
            ],
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('t_journal_reviews', [
            'id' => $review->id,
            'status' => 'menunggu_perbaikan',
        ]);
    }

    /** @test */
    public function reviewer_bisa_finalisasi_jurnal()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-1', 'Author');

        $journal = $this->createJournal($author);
        $review = $this->createReview($reviewer, $journal);

        $this->post("/review/jurnal/{$review->id}/final")
            ->assertSessionHas('success');

        $this->assertDatabaseHas('t_journals', [
            'id' => $journal->id,
            'status_label' => 'Menunggu Konfirmasi LPPM',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TEST TAMBAHAN (MENUTUP 100% COVERAGE)
    |--------------------------------------------------------------------------
    */

    /** @test */
    public function reviewer_bisa_melihat_jurnal_disetujui()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-2', 'Author');

        $review = $this->createReview($reviewer, $this->createJournal($author));
        $review->update(['status' => 'disetujui']);

        $this->get('/review/jurnal/approved')->assertOk();
    }

    /** @test */
    public function download_mencakup_403_dan_404()
    {
        $author = $this->createUser('author-3', 'Author');
        $reviewer1 = $this->createUser('reviewer-2', 'R1');
        $reviewer2 = $this->createUser('reviewer-3', 'R2');

        $review = $this->createReview($reviewer1, $this->createJournal($author));

        $this->actingAs($reviewer2)
            ->get("/review/jurnal/{$review->id}/download")
            ->assertForbidden();

        $this->actingAs($reviewer1)
            ->get("/review/jurnal/{$review->id}/download")
            ->assertNotFound();
    }

    /** @test */
    public function submit_perbaikan_berhasil()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-4', 'Author');

        $journal = $this->createJournal($author);
        $review = $this->createReview($reviewer, $journal);

        HasilReview::create([
            'review_id' => $review->id,
            'review_ke' => 1,
            'catatan' => 'Catatan',
        ]);

        $this->post("/review/jurnal/{$journal->id}/{$review->id}/perbaikan", [
            'file_perbaikan' => UploadedFile::fake()->create('perbaikan.pdf'),
            'status_perbaikan' => json_encode(['ok']),
        ])->assertRedirect();
    }

    /** @test */
    public function reviewer_bisa_melihat_final_list()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-5', 'Author');

        $review = $this->createReview($reviewer, $this->createJournal($author));
        $review->update(['status' => 'finalisasi']);

        $this->get('/review/jurnal/final')->assertOk();
    }

    /** @test */
    public function download_formulir_mengembalikan_error_jika_belum_ada_hasil_review()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('author-6', 'Author');

        $review = $this->createReview($reviewer, $this->createJournal($author));

        $this->get("/review/jurnal/{$review->id}/formulir")
            ->assertSessionHas('error');
    }

    /** @test */
    public function approve_gagal_jika_bukan_reviewer()
    {
        $author = $this->createUser('a403', 'Author');
        $reviewer1 = $this->createUser('r403a', 'R1');
        $reviewer2 = $this->createUser('r403b', 'R2');

        $review = $this->createReview($reviewer1, $this->createJournal($author));

        $this->actingAs($reviewer2)
            ->post("/review/jurnal/{$review->id}/approve")
            ->assertForbidden();
    }

    /** @test */
    public function reject_gagal_jika_bukan_reviewer()
    {
        $author = $this->createUser('a404', 'Author');
        $reviewer1 = $this->createUser('r404a', 'R1');
        $reviewer2 = $this->createUser('r404b', 'R2');

        $review = $this->createReview($reviewer1, $this->createJournal($author));

        $this->actingAs($reviewer2)
            ->post("/review/jurnal/{$review->id}/reject", ['komentar' => 'x'])
            ->assertForbidden();
    }

    /** @test */
    public function download_gagal_jika_bukan_reviewer()
    {
        $author = $this->createUser('a405', 'Author');
        $reviewer1 = $this->createUser('r405a', 'R1');
        $reviewer2 = $this->createUser('r405b', 'R2');

        $review = $this->createReview($reviewer1, $this->createJournal($author));

        $this->actingAs($reviewer2)
            ->get("/review/jurnal/{$review->id}/download")
            ->assertForbidden();
    }

    /** @test */
    public function download_berhasil_jika_file_ada()
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $reviewer = $this->loginReviewer();
        $author = $this->createUser('a406', 'Author');

        $journal = $this->createJournal($author);
        \Illuminate\Support\Facades\Storage::disk('public')
            ->put('papers/test.pdf', 'dummy');

        $review = $this->createReview($reviewer, $journal);

        $this->get("/review/jurnal/{$review->id}/download")
            ->assertOk();
    }

    /** @test */
    public function finalisasi_gagal_jika_bukan_reviewer()
    {
        $author = $this->createUser('a407', 'Author');
        $reviewer1 = $this->createUser('r407a', 'R1');
        $reviewer2 = $this->createUser('r407b', 'R2');

        $review = $this->createReview($reviewer1, $this->createJournal($author));

        $this->actingAs($reviewer2)
            ->post("/review/jurnal/{$review->id}/final")
            ->assertForbidden();
    }

    /** @test */
    public function download_formulir_reviewer_berhasil()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('a408', 'Author');

        $journal = $this->createJournal($author);
        $review = $this->createReview($reviewer, $journal);

        HasilReview::create([
            'review_id' => $review->id,
            'review_ke' => 1,
            'catatan' => 'Catatan 1',
            'status_perbaikan' => 'OK',
        ]);

        // BUAT DOCX VALID + TABLE + ${catatan}
        $templatePath = storage_path(
            'app/templates/Formulir 2. Pernyataan Telah Dilakukan Perbaikan Sesuai Hasil Review.docx'
        );

        $dir = dirname($templatePath);
        if (! file_exists($dir)) {
            mkdir($dir, 0777, true);
        }

        $zip = new \ZipArchive;
        $zip->open($templatePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>
        <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
            <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
            <Default Extension="xml" ContentType="application/xml"/>
        </Types>');

        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
        <w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
            <w:body>
                <w:tbl>
                    <w:tr>
                        <w:tc><w:p><w:r><w:t>${catatan}</w:t></w:r></w:p></w:tc>
                        <w:tc><w:p><w:r><w:t>${status}</w:t></w:r></w:p></w:tc>
                    </w:tr>
                </w:tbl>
            </w:body>
        </w:document>');

        $zip->close();

        $this->get("/review/jurnal/{$review->id}/formulir")
            ->assertOk();
    }

    /** @test */
    public function download_mengembalikan_404_jika_file_tidak_ada()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('a404f', 'Author');

        $journal = $this->createJournal($author);
        $review = $this->createReview($reviewer, $journal);

        // pastikan file memang tidak ada
        \Illuminate\Support\Facades\Storage::disk('public')->delete('papers/test.pdf');

        $this->get("/review/jurnal/{$review->id}/download")
            ->assertNotFound();
    }

    /** @test */
    public function download_formulir_membuat_folder_temp_jika_belum_ada()
    {
        $reviewer = $this->loginReviewer();
        $author = $this->createUser('a254', 'Author');

        $journal = $this->createJournal($author);
        $review = $this->createReview($reviewer, $journal);

        HasilReview::create([
            'review_id' => $review->id,
            'review_ke' => 1,
            'catatan' => 'Catatan',
            'status_perbaikan' => 'OK',
        ]);

        // hapus folder temp supaya IF TRUE
        $tempDir = storage_path('app/temp');
        if (file_exists($tempDir)) {
            foreach (glob("$tempDir/*") as $file) {
                unlink($file);
            }
            rmdir($tempDir);
        }

        // pastikan template valid (pakai helper yang sudah kamu buat sebelumnya)
        $templatePath = storage_path(
            'app/templates/Formulir 2. Pernyataan Telah Dilakukan Perbaikan Sesuai Hasil Review.docx'
        );

        if (! file_exists(dirname($templatePath))) {
            mkdir(dirname($templatePath), 0777, true);
        }

        $zip = new \ZipArchive;
        $zip->open($templatePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>
          <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
              <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
              <Default Extension="xml" ContentType="application/xml"/>
          </Types>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
          <w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
              <w:body>
                  <w:tbl>
                      <w:tr>
                          <w:tc><w:p><w:r><w:t>${catatan}</w:t></w:r></w:p></w:tc>
                          <w:tc><w:p><w:r><w:t>${status}</w:t></w:r></w:p></w:tc>
                      </w:tr>
                  </w:tbl>
              </w:body>
          </w:document>');
        $zip->close();

        $this->get("/review/jurnal/{$review->id}/formulir")
            ->assertOk();

        $this->assertDirectoryExists($tempDir);
    }

    /** @test */
    public function download_404_jika_file_tidak_ada_dan_reviewer_benar()
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $reviewer = $this->loginReviewer();
        $author = $this->createUser('a113', 'Author');

        $journal = $this->createJournal($author);
        $review = $this->createReview($reviewer, $journal);

        // PASTIKAN file memang tidak ada
        \Illuminate\Support\Facades\Storage::disk('public')
            ->assertMissing('papers/test.pdf');

        $this->get("/review/jurnal/{$review->id}/download")
            ->assertNotFound();
    }
}
