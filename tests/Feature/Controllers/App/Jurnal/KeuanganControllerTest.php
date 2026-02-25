<?php

namespace Tests\Feature\Controllers\App\Jurnal;

use App\Http\Controllers\App\Jurnal\KeuanganController;
use App\Models\Artefak;
use App\Models\Jurnal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserProfileModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KeuanganControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        /**
         * =====================================================
         * 🔥 SCHEMA DUMMY (KHUSUS TEST)
         * =====================================================
         */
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
            $table->timestamps();
        });

        Schema::create('t_artefak', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journal_id')->nullable();
            $table->string('surat_permohonan')->nullable();
            $table->string('surat_permohonan_dana')->nullable();
            $table->timestamps();
        });

        Schema::create('t_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('journal_id');
            $table->string('bukti_transaksi')->nullable();
            $table->string('status')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        /**
         * =====================================================
         * 🔥 ROUTE DUMMY
         * =====================================================
         */
        Route::middleware('web')->group(function () {
            Route::get('/keuangan/jurnal', [KeuanganController::class, 'index']);
            Route::get('/keuangan/jurnal/{journal}', [KeuanganController::class, 'detail']);
            Route::post('/keuangan/jurnal/{journal}/upload', [KeuanganController::class, 'uploadBuktiTransaksi']);
        });
    }

    // =====================================================
    // 🔑 HELPER
    // =====================================================

    private function loginKeuangan(): User
    {
        $user = User::create([
            'id' => uniqid('keuangan_'),
            'name' => 'Keuangan',
            'email' => 'keuangan@test.com',
            'password' => bcrypt('x'),
        ]);

        UserProfileModel::create([
            'user_id' => $user->id,
            'nama' => 'Staff Keuangan',
        ]);

        $this->actingAs($user);

        return $user;
    }

    private function createJournal(array $override = []): Jurnal
    {
        return Jurnal::create(array_merge([
            'user_id' => auth()->id(),
            'judul_makalah' => 'Judul Dana',
            'last_step' => 8, // minimal masuk keuangan
            'progress' => 90,
            'status_label' => 'Menunggu Konfirmasi Keuangan',
        ], $override));
    }

    // =====================================================
    // ✅ INDEX
    // =====================================================

    /** @test */
    public function index_menampilkan_daftar_pengajuan_dana()
    {
        $this->loginKeuangan();
        $this->createJournal();

        $this->get('/keuangan/jurnal')
            ->assertOk();
    }

    /** @test */
    public function index_is_paid_true_jika_last_step_9()
    {
        $this->loginKeuangan();

        $this->createJournal([
            'last_step' => 9,
        ]);

        $this->get('/keuangan/jurnal')
            ->assertOk();
    }

    // =====================================================
    // ✅ DETAIL
    // =====================================================

    /** @test */
    public function detail_tanpa_transaksi_dan_artefak()
    {
        $this->loginKeuangan();
        $journal = $this->createJournal();

        $this->get("/keuangan/jurnal/{$journal->id}")
            ->assertOk();
    }

    /** @test */
    public function detail_dengan_artefak_dan_transaksi()
    {
        $this->loginKeuangan();
        $journal = $this->createJournal();

        Artefak::create([
            'journal_id' => $journal->id,
            'surat_permohonan_dana' => 'surat.pdf',
        ]);

        Transaction::create([
            'journal_id' => $journal->id,
            'bukti_transaksi' => 'bukti.pdf',
            'status' => 'sudah_dicairkan',
        ]);

        $this->get("/keuangan/jurnal/{$journal->id}")
            ->assertOk();
    }

    // =====================================================
    // ✅ UPLOAD BUKTI TRANSAKSI
    // =====================================================

    /** @test */
    public function upload_bukti_transaksi_berhasil_dan_update_jurnal()
    {
        Storage::fake('public');

        $this->loginKeuangan();
        $journal = $this->createJournal();

        $file = UploadedFile::fake()->image('bukti.png');

        $this->post("/keuangan/jurnal/{$journal->id}/upload", [
            'bukti_transaksi' => $file,
        ])->assertRedirect();

        $journal->refresh();

        $this->assertEquals(9, $journal->last_step);
        $this->assertEquals(100, $journal->progress);
        $this->assertEquals('Dana Sudah Dicairkan', $journal->status_label);

        $this->assertDatabaseHas('t_transaction', [
            'journal_id' => $journal->id,
            'status' => 'sudah_dicairkan',
        ]);
    }

    /** @test */
    public function upload_bukti_transaksi_validasi_gagal()
    {
        $this->loginKeuangan();
        $journal = $this->createJournal();

        $this->post("/keuangan/jurnal/{$journal->id}/upload", [])
            ->assertSessionHasErrors('bukti_transaksi');
    }
}
