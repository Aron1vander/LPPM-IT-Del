<?php

namespace Tests\Feature\Controllers\App\Jurnal;

use App\Http\Controllers\App\Jurnal\KaprodiController;
use App\Models\Artefak;
use App\Models\Jurnal;
use App\Models\JurnalReview;
use App\Models\User;
use App\Models\UserProfileModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KaprodiControllerTest extends TestCase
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
            $table->string('prodi')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('t_journals', function (Blueprint $table) {
            $table->id();
            $table->string('user_id')->nullable();
            $table->string('judul_makalah')->nullable();
            $table->integer('last_step')->nullable();
            $table->integer('progress')->nullable();
            $table->string('status_label')->nullable();
            $table->string('submit_paper_path')->nullable();
            $table->timestamps();
        });

        Schema::create('t_journal_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journal_id');
            $table->string('status')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('t_artefak', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journal_id')->nullable();
            $table->string('softcopy_final')->nullable();
            $table->string('review_dosen')->nullable();
            $table->timestamps();
        });

        Route::middleware('web')->group(function () {
            Route::get('/kaprodi/jurnal', [KaprodiController::class, 'index']);
            Route::post('/kaprodi/jurnal/{journal}/approve', [KaprodiController::class, 'approve']);
            Route::get('/kaprodi/jurnal/{journal}/review', [KaprodiController::class, 'reviewArtefak']);
            Route::get('/kaprodi/jurnal/{journal}/download', [KaprodiController::class, 'downloadPaper']);
            Route::get('/kaprodi/jurnal/artefak/{artefak}/{field}/download', [KaprodiController::class, 'downloadArtefak']);
        });
    }

    // =====================================================
    // 🔑 HELPER WAJIB
    // =====================================================
    private function loginKaprodi(bool $withProfile = true): User
    {
        $user = User::create([
            'id' => uniqid('kaprodi_'),
            'name' => 'Kaprodi',
            'email' => 'kaprodi@test.com',
            'password' => bcrypt('x'),
        ]);

        if ($withProfile) {
            UserProfileModel::create([
                'user_id' => $user->id,
                'nama' => 'Kaprodi TI',
                'prodi' => 'TI',
                'email' => $user->email,
            ]);
        }

        $this->actingAs($user);

        return $user;
    }

    private function createJournal(array $override = []): Jurnal
    {
        $user = auth()->user();

        return Jurnal::create(array_merge([
            'user_id' => $user->id,
            'judul_makalah' => 'Default',
            'last_step' => 6,
        ], $override));
    }

    // =====================================================
    // ✅ TEST INDEX
    // =====================================================

    /** @test */
    public function index_abort_403_jika_profil_kaprodi_tidak_ada()
    {
        $this->loginKaprodi(false);
        $this->get('/kaprodi/jurnal')->assertStatus(403);
    }

    /** @test */
    public function index_status_review_null_menunggu()
    {
        $this->loginKaprodi();
        $this->createJournal();
        $this->get('/kaprodi/jurnal')->assertOk();
    }

    /** @test */
    public function index_status_review_disetujui_kaprodi()
    {
        $this->loginKaprodi();
        $journal = $this->createJournal();

        JurnalReview::create([
            'journal_id' => $journal->id,
            'status' => 'disetujui_kaprodi',
        ]);

        $this->get('/kaprodi/jurnal')->assertOk();
    }

    /** @test */
    public function index_status_review_disetujui_lppm()
    {
        $this->loginKaprodi();
        $journal = $this->createJournal();

        JurnalReview::create([
            'journal_id' => $journal->id,
            'status' => 'disetujui_lppm',
        ]);

        $this->get('/kaprodi/jurnal')->assertOk();
    }

    /** @test */
    public function index_status_review_ditolak_lppm()
    {
        $this->loginKaprodi();
        $journal = $this->createJournal();

        JurnalReview::create([
            'journal_id' => $journal->id,
            'status' => 'ditolak_lppm',
        ]);

        $this->get('/kaprodi/jurnal')->assertOk();
    }

    /** @test */
    public function index_status_review_lainnya()
    {
        $this->loginKaprodi();
        $journal = $this->createJournal();

        JurnalReview::create([
            'journal_id' => $journal->id,
            'status' => 'menunggu_lppm',
        ]);

        $this->get('/kaprodi/jurnal')->assertOk();
    }

    /** @test */
    public function index_dengan_review_tapi_status_null()
    {
        $this->loginKaprodi();
        $journal = $this->createJournal();

        JurnalReview::create([
            'journal_id' => $journal->id,
            'status' => null,
        ]);

        $this->get('/kaprodi/jurnal')->assertOk();
    }

    // =====================================================
    // ✅ APPROVE
    // =====================================================

    /** @test */
    public function approve_berhasil()
    {
        $this->loginKaprodi();
        $journal = $this->createJournal();

        JurnalReview::create(['journal_id' => $journal->id]);
        $this->post("/kaprodi/jurnal/{$journal->id}/approve")->assertRedirect();
    }

    /** @test */
    public function approve_abort_404_jika_review_tidak_ada()
    {
        $this->loginKaprodi();
        $journal = $this->createJournal();

        $this->post("/kaprodi/jurnal/{$journal->id}/approve")
            ->assertStatus(404);
    }

    // =====================================================
    // ✅ ARTEFAK
    // =====================================================

    /** @test */
    public function review_artefak_dengan_dan_tanpa_data()
    {
        $this->loginKaprodi();
        $journal = $this->createJournal();

        Artefak::create(['journal_id' => $journal->id]);
        $this->get("/kaprodi/jurnal/{$journal->id}/review")->assertOk();
    }

    // =====================================================
    // ✅ DOWNLOAD
    // =====================================================

    /** @test */
    public function download_paper_semua_cabang()
    {
        $this->loginKaprodi();
        $journal = $this->createJournal();

        $this->get("/kaprodi/jurnal/{$journal->id}/download")->assertStatus(404);

        Storage::fake('public');
        $journal->update(['submit_paper_path' => 'paper.pdf']);
        $this->get("/kaprodi/jurnal/{$journal->id}/download")->assertStatus(404);

        Storage::disk('public')->put('paper.pdf', 'OK');
        $this->get("/kaprodi/jurnal/{$journal->id}/download")->assertOk();
    }

    /** @test */
    public function download_artefak_semua_cabang()
    {
        $this->loginKaprodi();
        $artefak = Artefak::create();

        $this->get("/kaprodi/jurnal/artefak/{$artefak->id}/xxx/download")->assertStatus(404);

        Storage::fake('public');
        $artefak->update(['softcopy_final' => 'file.pdf']);
        $this->get("/kaprodi/jurnal/artefak/{$artefak->id}/softcopy_final/download")->assertStatus(404);

        Storage::disk('public')->put('file.pdf', 'OK');
        $this->get("/kaprodi/jurnal/artefak/{$artefak->id}/softcopy_final/download")->assertOk();
    }
}
