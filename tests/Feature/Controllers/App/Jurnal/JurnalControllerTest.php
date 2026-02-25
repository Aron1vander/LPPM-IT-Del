<?php

namespace Tests\Feature\Controllers\App\Jurnal;

use App\Models\Jurnal;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

/**
 * @runInSeparateProcess
 *
 * @preserveGlobalState disabled
 */
class JurnalControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Mockery::close(); // ← INI KUNCINYA
        parent::tearDown();
    }

    protected function setUp(): void
    {
        parent::setUp();

        /**
         * =========================
         * SCHEMA USERS
         * =========================
         */
        Schema::create('users', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->string('name')->nullable();
            $t->timestamps();
        });

        /**
         * =========================
         * SCHEMA JURNALS (LENGKAP)
         * =========================
         */
        Schema::create('t_journals', function (Blueprint $t) {
            $t->id();
            $t->string('user_id');

            // step 1
            $t->integer('jumlah_penulis')->nullable();
            $t->string('tipe_penulis')->nullable();
            $t->string('ketidaklengkapan')->nullable();
            $t->boolean('melakukan_penelitian_internal')->default(false);
            $t->boolean('sudah_mengabdi')->default(false);

            // step 2
            $t->string('judul_makalah')->nullable();
            $t->string('nama_jurnal')->nullable();
            $t->string('website')->nullable();
            $t->date('tanggal_mulai')->nullable();
            $t->date('tanggal_selesai')->nullable();
            $t->string('mesin_pengindex')->nullable();
            $t->bigInteger('biaya_publikasi')->nullable();
            $t->json('kategori_kewajiban')->nullable();

            // step 3 (WAJIB)
            $t->string('submit_paper_path')->nullable();
            $t->json('reviewers')->nullable();

            // progress & status
            $t->integer('progress')->nullable();
            $t->integer('last_step')->nullable();
            $t->string('status_label')->nullable();

            $t->timestamps();
        });

        /**
         * =========================
         * SCHEMA AUTHORS
         * =========================
         */
        Schema::create('t_journal_authors', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('journal_id');
            $t->string('nama_penulis');
            $t->string('nidn')->nullable();
            $t->timestamps();
        });

        Schema::create('hak_akses', function (Blueprint $t) {
            $t->id();
            $t->string('user_id');
            $t->string('akses');
            $t->timestamps();
        });

        /**
         * =========================
         * SCHEMA USER PROFILES
         * =========================
         */
        Schema::create('t_user_profiles', function (Blueprint $t) {
            $t->id();
            $t->string('user_id');
            $t->string('nama')->nullable();
            $t->string('nidn')->nullable();
            $t->string('prodi')->nullable();
            $t->string('sinta_id')->nullable();
            $t->string('scopus_id')->nullable();
            $t->timestamps();
        });

        /**
         * =========================
         * SCHEMA HASIL REVIEW
         * =========================
         */
        Schema::create('t_hasil_review', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('review_id');
            $t->text('catatan')->nullable();
            $t->integer('review_ke')->nullable();
            $t->string('status_perbaikan')->nullable();
            $t->timestamps();
        });

        /**
         * =========================
         * SCHEMA JOURNAL REVIEWS
         * =========================
         */
        Schema::create('t_journal_reviews', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('journal_id');
            $t->string('reviewer_id')->nullable();
            $t->string('status')->nullable();
            $t->timestamps();
        });

        /**
         * =========================
         * SCHEMA ARTEFAK
         * =========================
         */
        Schema::create('t_artefak', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('journal_id');

            $t->string('review_dosen')->nullable();
            $t->string('submit_paper')->nullable();
            $t->string('diterima')->nullable();
            $t->string('catatan_panitia')->nullable();
            $t->string('bukti_seminar')->nullable();
            $t->string('softcopy_final')->nullable();

            $t->timestamps();
        });

        Schema::create('t_transaction', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('journal_id');
            $t->string('status')->nullable(); // 'sudah_dicairkan'
            $t->timestamps();
        });

        /**
         * =========================
         * REGISTER MIDDLEWARE
         * =========================
         */
        $this->app['router']->aliasMiddleware('fake.auth', FakeAuthMiddleware::class);

        /**
         * =========================
         * ROUTES
         * =========================
         */
        Route::middleware(['web', 'fake.auth'])->group(function () {
            Route::get('/jurnal', [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'index']);

            Route::get('/jurnal/step1', [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step1']);
            Route::post('/jurnal/step1', [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'storeStep1']);

            Route::get('/jurnal/{journal}/step2', [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step2']);
            Route::post('/jurnal/{journal}/step2', [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'storeStep2']);

            Route::get('/jurnal/{journal}/step3', [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step3']);
            Route::post('/jurnal/{journal}/step3', [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'storeStep3']);

            Route::get('/jurnal/{journal}/step4', [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step4']);

            Route::get(
                '/jurnal/search-reviewer',
                [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'searchReviewer']
            );

            Route::get(
                '/jurnal/{journal}/formulir4',
                [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'downloadFormulir4']
            )->name('registrasi.jurnal.formulir4');

            Route::get(
                '/jurnal/{journal}/step5/{reviewId}',
                [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step5']
            );

            Route::get(
                '/jurnal/{journal}/hasil-review',
                [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'hasilReview']
            );

            Route::get('/jurnal/{journal}/step6', [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step6']);

            Route::post(
                '/jurnal/{journal}/step6',
                [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'submitStep6']
            );

            Route::get(
                '/jurnal/{journal}/step7',
                [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step7']
            );

            Route::get(
                '/jurnal/{journal}/step8',
                [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step8']
            );

            Route::get(
                '/jurnal/{journal}/step9',
                [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step9']
            );

            Route::get(
                '/jurnal/{journal}/step10',
                [\App\Http\Controllers\App\Jurnal\JurnalController::class, 'step10']
            );

        });
    }

    private function createUser(): User
    {
        return User::create([
            'id' => 'u1',
            'name' => 'User Test',
        ]);
    }

    /** @test */
    public function user_bisa_melihat_daftar_jurnal()
    {
        $user = $this->createUser();

        Jurnal::create([
            'user_id' => $user->id,
            'judul_makalah' => 'Judul Test',
            'progress' => 0,
            'last_step' => 1,
            'status_label' => 'Submit Data',
        ]);

        $this->get('/jurnal')->assertOk();
    }

    /** @test */
    public function user_bisa_submit_step1_jurnal()
    {
        $user = $this->createUser();

        $payload = [
            'tipe_penulis' => 'Dosen',
            'melakukan_penelitian_internal' => true,
            'sudah_mengabdi' => false,
            'authors' => [
                ['name' => 'Penulis 1', 'nidn' => '123'],
                ['name' => 'Penulis 2', 'nidn' => null],
            ],
        ];

        $this->post('/jurnal/step1', $payload)->assertRedirect();

        $this->assertDatabaseHas('t_journals', [
            'user_id' => $user->id,
            'jumlah_penulis' => 2,
            'tipe_penulis' => 'Dosen',
        ]);

        $this->assertDatabaseCount('t_journal_authors', 2);
    }

    /** @test */
    public function user_bisa_melihat_halaman_step1()
    {
        $this->createUser();

        $this->get('/jurnal/step1')->assertOk();
    }

    /** @test */
    public function user_bisa_melihat_halaman_step2()
    {
        $user = $this->createUser();

        $journal = Jurnal::create([
            'user_id' => $user->id,
            'progress' => 0,
            'last_step' => 1,
            'status_label' => 'Submit Data',
        ]);

        $this->get("/jurnal/{$journal->id}/step2")->assertOk();
    }

    /** @test */
    public function step3_view_ok()
    {
        $user = $this->createUser();

        $journal = Jurnal::create([
            'user_id' => $user->id,
            'status_label' => 'Submit Data',
        ]);

        $this->get("/jurnal/{$journal->id}/step3")->assertOk();
    }

    /** @test */
    public function step2_gagal_jika_payload_kosong()
    {
        $this->createUser();

        $journal = Jurnal::create(['user_id' => 'u1']);

        $this->post("/jurnal/{$journal->id}/step2", [])
            ->assertSessionHasErrors([
                'judul_makalah',
                'nama_jurnal',
            ]);
    }

    /** @test */
    public function user_bisa_submit_step3_dengan_file()
    {
        $user = $this->createUser();

        $journal = Jurnal::create([
            'user_id' => $user->id,
            'last_step' => 2,
        ]);

        $file = \Illuminate\Http\UploadedFile::fake()
            ->create('paper.pdf', 100, 'application/pdf');

        $payload = [
            'paper' => $file,
            'reviewer_1' => null,
            'reviewer_2' => null,
        ];

        $this->post("/jurnal/{$journal->id}/step3", $payload)->assertRedirect();

        $this->assertDatabaseHas('t_journals', [
            'id' => $journal->id,
            'last_step' => 3,
            'status_label' => 'Review',
        ]);
    }

    /** @test */
    public function step3_gagal_jika_tidak_upload_file()
    {
        $this->createUser();

        $journal = Jurnal::create([
            'user_id' => 'u1',
            'last_step' => 2,
        ]);

        $this->post("/jurnal/{$journal->id}/step3", [])
            ->assertSessionHasErrors(['paper']);
    }

    /** @test */
    public function user_bisa_submit_step2()
    {
        $user = $this->createUser();

        $journal = Jurnal::create([
            'user_id' => $user->id,
        ]);

        $payload = [
            'judul_makalah' => 'Judul',
            'nama_jurnal' => 'Nama',
            'website' => 'https://x.test',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'mesin_pengindex' => 'Scopus',
            'biaya_publikasi' => 100000,
            'kategori_kewajiban' => ['Jurnal Nasional'],
        ];

        $this->post("/jurnal/{$journal->id}/step2", $payload)->assertRedirect();

        $this->assertDatabaseHas('t_journals', [
            'judul_makalah' => 'Judul',
            'last_step' => 2,
        ]);
    }

    /** @test */
    public function step4_view_ok_jika_status_submit_data()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
            'status_label' => 'Submit Data',
        ]);

        $this->get("/jurnal/{$journal->id}/step4")
            ->assertOk();
    }

    /** @test */
    public function step4_redirect_jika_status_lppm()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
            'status_label' => 'Menunggu Konfirmasi LPPM',
        ]);

        $this->get("/jurnal/{$journal->id}/step4")->assertRedirect();
    }

    /** @test */
    public function step4_normal_view()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
            'status_label' => 'Review',
        ]);

        $this->get("/jurnal/{$journal->id}/step4")->assertOk();
    }

    /** @test */
    public function step5_view_ok()
    {
        $journal = Jurnal::create(['user_id' => 'u1']);

        $review = \DB::table('t_journal_reviews')->insertGetId([
            'journal_id' => $journal->id,
        ]);

        $this->get("/jurnal/{$journal->id}/step5/{$review}")->assertOk();
    }

    /** @test */
    public function step6_view_ok_jika_artefak_belum_ada()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
            'last_step' => 4,
        ]);

        // tidak insert t_artefak

        $this->get("/jurnal/{$journal->id}/step6")
            ->assertOk();
    }

    /** @test */
    public function step6_view_ok()
    {
        $journal = Jurnal::create(['user_id' => 'u1']);

        $this->get("/jurnal/{$journal->id}/step6")->assertOk();
    }

    /** @test */
    public function step6_view_ok_jika_artefak_sudah_ada()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
            'last_step' => 4,
        ]);

        \DB::table('t_artefak')->insert([
            'journal_id' => $journal->id,
            'submit_paper' => 'x.pdf',
        ]);

        $this->get("/jurnal/{$journal->id}/step6")
            ->assertOk();
    }

    /** @test */
    public function step7_update_progress_jika_belum_disetujui_kaprodi()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
            'last_step' => 5,
            'status_label' => 'Submit Artefak',
        ]);

        $this->get("/jurnal/{$journal->id}/step7")->assertOk();

        $this->assertDatabaseHas('t_journals', [
            'id' => $journal->id,
            'last_step' => 6,
            'status_label' => 'Menunggu Konfirmasi Kaprodi',
        ]);
    }

    /** @test */
    public function step7_tidak_update_jika_sudah_disetujui_kaprodi()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
            'last_step' => 6,
            'status_label' => 'Disetujui Kaprodi',
        ]);

        $this->get("/jurnal/{$journal->id}/step7")->assertOk();

        $this->assertDatabaseHas('t_journals', [
            'id' => $journal->id,
            'status_label' => 'Disetujui Kaprodi',
        ]);
    }

    /** @test */
    public function step7_tetap_mengupdate_meski_last_step_kurang()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
            'last_step' => 2,
            'status_label' => 'Submit Data',
        ]);

        $this->get("/jurnal/{$journal->id}/step7")->assertOk();

        $this->assertDatabaseHas('t_journals', [
            'id' => $journal->id,
            'last_step' => 6,
            'status_label' => 'Menunggu Konfirmasi Kaprodi',
        ]);
    }

    /** @test */
    public function submit_step6_menyimpan_artefak_dan_update_jurnal()
    {
        $this->createUser();

        $journal = Jurnal::create([
            'user_id' => 'u1',
            'progress' => 0,
            'last_step' => 4,
        ]);

        $file = \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 100);

        $this->post("/jurnal/{$journal->id}/step6", [
            'submit_paper' => $file,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('t_artefak', [
            'journal_id' => $journal->id,
        ]);

        $this->assertDatabaseHas('t_journals', [
            'id' => $journal->id,
            'last_step' => 5,
            'status_label' => 'Submit Artefak',
        ]);
    }

    /** @test */
    public function user_bisa_download_formulir4()
    {
        $this->createUser();

        $journal = Jurnal::create([
            'user_id' => 'u1',
            'judul_makalah' => 'Judul',
            'nama_jurnal' => 'Nama',
            'website' => 'https://x.test',
            'mesin_pengindex' => 'Scopus',
            'biaya_publikasi' => 1000,
            'kategori_kewajiban' => ['Jurnal Nasional'],
        ]);

        \DB::table('t_user_profiles')->insert([
            'user_id' => 'u1',
            'nama' => 'User Test',
            'nidn' => '123',
            'prodi' => 'TI',
            'sinta_id' => 'S2',
            'scopus_id' => 'Q2',
        ]);

        $this->get(route('registrasi.jurnal.formulir4', $journal->id))
            ->assertRedirect();

    }

    /** @test */
    public function download_artefak_abort_404_jika_field_tidak_valid()
    {
        $artefakId = \DB::table('t_artefak')->insertGetId([
            'journal_id' => 1,
        ]);

        $this->get("/jurnal/artefak/{$artefakId}/invalid_field")
            ->assertStatus(404);
    }

    /** @test */
    public function hasil_review_view_ok_meski_kosong()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
        ]);

        $this->get("/jurnal/{$journal->id}/hasil-review")
            ->assertOk();
    }

    /** @test */
    public function step9_view_ok_meski_tanpa_transaksi()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
            'last_step' => 7,
        ]);

        $this->get("/jurnal/{$journal->id}/step9")
            ->assertOk();
    }

    /** @test */
    public function step10_redirect_jika_belum_ada_transaksi()
    {
        $journal = Jurnal::create([
            'user_id' => 'u1',
        ]);

        $this->get("/jurnal/{$journal->id}/step10")
            ->assertRedirect();
    }
}

/**
 * ============================
 * MIDDLEWARE DUMMY AUTH
 * ============================
 */
class FakeAuthMiddleware
{
    public function handle(Request $request, \Closure $next)
    {
        $user = User::first();
        $request->attributes->set('auth', $user);

        return $next($request);
    }
}
