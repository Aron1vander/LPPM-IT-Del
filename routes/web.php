<?php

use App\Http\Controllers\App\HakAkses\HakAksesController;
use App\Http\Controllers\App\Home\HomeController;
use App\Http\Controllers\App\Jurnal\JurnalController;
use App\Http\Controllers\App\Jurnal\JurnalReviewController;
use App\Http\Controllers\App\Jurnal\KaprodiController;
use App\Http\Controllers\App\Jurnal\KeuanganController;
use App\Http\Controllers\App\Jurnal\LPPMController;
use App\Http\Controllers\App\Profile\ProfileController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| WEB ROUTES
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| DOWNLOAD ROUTES (NON-INERTIA)
|---------------------------------------------------------------------------
| Route ini TIDAK BOLEH di dalam middleware handle.inertia.
| Jika tetap di dalam handle.inertia, file akan gagal download dan redirect.
|--------------------------------------------------------------------------
*/

Route::get('/registrasi/jurnal/download-formulir/{journal}',
    [JurnalController::class, 'downloadFormulir']
)->name('registrasi.jurnal.downloadFormulir');

Route::get('/registrasi/jurnal/download-formulir2/{review}',
    [JurnalController::class, 'downloadFormulirReviewer']
)->name('registrasi.jurnal.downloadFormulir2');

/*
|--------------------------------------------------------------------------
| ROUTES DENGAN INERTIA HANDLER
|--------------------------------------------------------------------------
*/

Route::middleware(['throttle:req-limit', 'handle.inertia'])->group(function () {

    // ============================
    // SSO
    // ============================
    Route::prefix('sso')->group(function () {
        Route::get('/callback', [AuthController::class, 'ssoCallback'])->name('sso.callback');
    });

    // ============================
    // Authentication
    // ============================
    Route::prefix('auth')->group(function () {
        Route::get('/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('/login-check', [AuthController::class, 'postLoginCheck'])->name('auth.login-check');
        Route::post('/login-post', [AuthController::class, 'postLogin'])->name('auth.login-post');

        Route::get('/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('/totp', [AuthController::class, 'totp'])->name('auth.totp');
        Route::post('/totp-post', [AuthController::class, 'postTotp'])->name('auth.totp-post');
    });

    // Bebas tanpa auth
    Route::get('/api/reviewers', [JurnalController::class, 'searchReviewer']);

    // ============================
    // Protected Routes
    // ============================
    Route::middleware(['check.auth'])->group(function () {

        // Home
        Route::get('/', [HomeController::class, 'index'])->name('home');

        // Profile
        Route::get('/profile', [ProfileController::class, 'index'])
            ->name('profile.index');

        Route::post('/profile/update', [ProfileController::class, 'update'])
            ->name('profile.update');

        // ============================
        // Hak Akses
        // ============================
        Route::prefix('hak-akses')->group(function () {
            Route::get('/', [HakAksesController::class, 'index'])->name('hak-akses');
            Route::post('/change', [HakAksesController::class, 'postChange'])->name('hak-akses.change-post');
            Route::post('/delete', [HakAksesController::class, 'postDelete'])->name('hak-akses.delete-post');
            Route::post('/delete-selected', [HakAksesController::class, 'postDeleteSelected'])->name('hak-akses.delete-selected-post');
        });

        // ============================
        // Registrasi Jurnal
        // ============================
        Route::prefix('registrasi')->group(function () {

            Route::prefix('jurnal')->group(function () {

                Route::get('/', [JurnalController::class, 'index'])->name('registrasi.jurnal');

                Route::get('/step-1', [JurnalController::class, 'step1'])->name('registrasi.jurnal.step1');
                Route::post('/step-1', [JurnalController::class, 'storeStep1'])->name('registrasi.jurnal.step1.store');

                Route::get('/step-2/{journal}', [JurnalController::class, 'step2'])->name('registrasi.jurnal.step2');
                Route::post('/step-2/{journal}', [JurnalController::class, 'storeStep2'])->name('registrasi.jurnal.step2.store');

                Route::get('/step-3/{journal}', [JurnalController::class, 'step3'])->name('registrasi.jurnal.step3');
                Route::post('/step-3/{journal}', [JurnalController::class, 'storeStep3'])->name('registrasi.jurnal.step3.store');

                Route::get('/step-4/{journal}', [JurnalController::class, 'step4'])->name('registrasi.jurnal.step4');

                // STEP 5
                Route::get('/step-5/{journal}/{review}', [JurnalController::class, 'step5'])
                    ->name('registrasi.jurnal.step5');

                Route::post('/step-5/{journal}/{review}',
                    [JurnalReviewController::class, 'submitPerbaikan']
                )->name('registrasi.jurnal.step5.submit');

                // STEP 6
                Route::get('/step-6/{journal}', [JurnalController::class, 'step6'])
                    ->name('registrasi.jurnal.step6');

                Route::post('/step-6/{journal}', [JurnalController::class, 'submitStep6'])
                    ->name('registrasi.jurnal.step6.submit');

                Route::get('/download/artefak/{artefak}/{field}',
                    [JurnalController::class, 'downloadArtefak']
                )->name('artefak.download');

                Route::get('/step-7/{journal}', [JurnalController::class, 'step7'])
                    ->name('registrasi.jurnal.step7');

                Route::get('/formulir4/{journal}',
                    [JurnalController::class, 'downloadFormulir4']
                )->name('registrasi.jurnal.formulir4');

                Route::get('/step-8/{journal}',
                    [JurnalController::class, 'step8']
                )->name('registrasi.jurnal.step8');

                // STEP 9 - Menunggu Dana Dicairkan (User)
                Route::get('/step-9/{journal}',
                    [JurnalController::class, 'step9']
                )->name('registrasi.jurnal.step9');

                Route::get('/step-10/{journal}',
                    [JurnalController::class, 'step10']
                )->name('registrasi.jurnal.step10');

            });

            Route::get('/seminar', function () {
                return Inertia::render('app/registrasi/seminar/index');
            })->name('registrasi.seminar');
        });

        // ============================
        // Review Jurnal
        // ============================
        Route::prefix('review')->group(function () {
            Route::prefix('jurnal')->group(function () {

                Route::get('/masuk', [JurnalReviewController::class, 'index'])
                    ->name('review.jurnal.masuk');

                Route::get('/disetujui', [JurnalReviewController::class, 'approved'])
                    ->name('review.jurnal.disetujui');

                Route::post('/{review}/approve', [JurnalReviewController::class, 'approve'])
                    ->name('review.jurnal.approve');

                Route::post('/{review}/reject', [JurnalReviewController::class, 'reject'])
                    ->name('review.jurnal.reject');

                Route::get('/{review}/download', [JurnalReviewController::class, 'download'])
                    ->name('review.jurnal.download');

                Route::get('/{review}/detail', [JurnalReviewController::class, 'show'])
                    ->name('review.jurnal.show');

                Route::post('/{review}/submit', [JurnalReviewController::class, 'submitReview'])
                    ->name('review.jurnal.submit');

                Route::get('/registrasi/jurnal/step-4/{journal}', [JurnalController::class, 'hasilReview'])
                    ->name('registrasi.jurnal.step4');

                Route::post('/{review}/konfirmasi', [JurnalReviewController::class, 'confirmFinal'])
                    ->name('review.jurnal.confirm');

                Route::get('/review/jurnal/final', [JurnalReviewController::class, 'finalList'])
                    ->name('review.jurnal.final');
            });
        });

        // kaprodi
        Route::prefix('persetujuan')->group(function () {
            Route::prefix('kaprodi')->group(function () {
                Route::get('/jurnal', [KaprodiController::class, 'index'])
                    ->name('persetujuan.kaprodi.jurnal');

                Route::post('/jurnal/{journal}/approve',
                    [KaprodiController::class, 'approve']
                )->name('kaprodi.jurnal.approve');

                Route::get('/jurnal/{journal}/download',
                    [KaprodiController::class, 'downloadPaper']
                )->name('kaprodi.jurnal.download');

                Route::get('/jurnal/{journal}/review',
                    [KaprodiController::class, 'reviewArtefak']
                )->name('kaprodi.jurnal.review');

                Route::get(
                    '/jurnal/artefak/{artefak}/{field}/download',
                    [KaprodiController::class, 'downloadArtefak']
                )->name('kaprodi.jurnal.artefak.download');
            });
        });

        // ============================
        // LPPM (Ketua LPPM)
        // ============================
        Route::prefix('lppm')->group(function () {

            // Dashboard LPPM
            Route::get('/', [LPPMController::class, 'pengajuanDana'])
                ->name('lppm.home');

            // Daftar pengajuan dana jurnal
            Route::get('/pengajuan-dana', [LPPMController::class, 'pengajuanDana'])
                ->name('lppm.pengajuan-dana');

            // Approve / Reject pengajuan jurnal oleh LPPM
            Route::post('/jurnal/{journal}/approve', [LPPMController::class, 'approve'])
                ->name('lppm.jurnal.approve');

            Route::post('/jurnal/{journal}/reject', [LPPMController::class, 'reject'])
                ->name('lppm.jurnal.reject');

            Route::get('/jurnal/{journal}/detail',
                [LPPMController::class, 'detail']
            )->name('lppm.jurnal.detail');

            Route::post('/registrasi/jurnal/step-8/{journal}/upload-surat',
                [LPPMController::class, 'uploadSuratPermohonan']
            )->name('registrasi.jurnal.upload-surat');
        });

        // keuangan
        // ================================
        //            KEUANGAN
        // ================================
        Route::prefix('keuangan')->group(function () {
            // 📌 Halaman daftar pencairan dana (mirip LPPM)
            Route::get('/pencairan', [KeuanganController::class, 'index'])
                ->name('keuangan.pencairan');

            // 📌 Detail 1 jurnal
            Route::get('/jurnal/{journal}/detail', [KeuanganController::class, 'detail'])
                ->name('keuangan.jurnal.detail');

            // 📌 Upload bukti transfer → masuk ke t_transaction
            Route::post('/jurnal/{journal}/upload-transfer', [KeuanganController::class, 'uploadBuktiTransaksi'])
                ->name('keuangan.jurnal.upload-transfer');

            // 📌 Download bukti (opsional)
            Route::get('/transaction/{transaction}/download', [KeuanganController::class, 'downloadBukti'])
                ->name('keuangan.transaction.download');

        });
    });
});
