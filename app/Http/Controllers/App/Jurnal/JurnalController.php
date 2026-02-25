<?php

namespace App\Http\Controllers\App\Jurnal;

use App\Http\Controllers\Controller;
use App\Models\HasilReview;
use App\Models\Jurnal;
use App\Models\JurnalAuthor;
use App\Models\JurnalReview;
use App\Models\User;
use App\Models\UserProfileModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\TemplateProcessor;

/**
 * @codeCoverageIgnore
 */
class JurnalController extends Controller
{
    // ============================
    // INDEX — LIST JURNAL USER
    // ============================
    public function index()
    {
        $user = request()->attributes->get('auth');

        $journals = Jurnal::with('user')
            ->where('user_id', $user->id)
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($j) {
                return [
                    'id' => $j->id,
                    'title' => $j->judul_makalah ?? 'Belum ada judul',
                    'pengaju' => $j->user->nama ?? '-',
                    'updated_at' => $j->updated_at->format('d/m/Y'),
                    'progress' => $j->progress ?? 0,
                    'status' => $j->status_label ?? 'Submit Data',
                    'last_step' => $j->last_step ?? 1,
                ];
            });

        return inertia('app/registrasi/jurnal/index', [
            'journals' => $journals,
        ]);
    }

    // ============================
    // STEP 1 (VIEW)
    // ============================
    public function step1()
    {
        return inertia('app/registrasi/jurnal/register-page-satu');
    }

    // ============================
    // STEP 1 (POST)
    // ============================
    public function storeStep1(Request $request)
    {
        $validated = $request->validate([
            'tipe_penulis' => 'required|string|max:255',
            'ketidaklengkapan' => 'nullable|string',
            'melakukan_penelitian_internal' => 'boolean',
            'sudah_mengabdi' => 'boolean',
            'authors' => 'required|array|min:1',
            'authors.*.name' => 'required|string|max:255',
            'authors.*.nidn' => 'nullable|string|max:255',
        ]);

        $ssoUser = request()->attributes->get('auth');

        // HITUNG authors otomatis
        $jumlahPenulis = count($validated['authors']);

        // SIMPAN ke database
        $journal = Jurnal::create([
            'user_id' => $ssoUser->id,
            'jumlah_penulis' => $jumlahPenulis,
            'tipe_penulis' => $validated['tipe_penulis'],
            'ketidaklengkapan' => $validated['ketidaklengkapan'] ?? null,
            'melakukan_penelitian_internal' => $validated['melakukan_penelitian_internal'] ?? false,
            'sudah_mengabdi' => $validated['sudah_mengabdi'] ?? false,
            'last_step' => 1,
            'progress' => 0,                 // step 1 belum dapat progress
            'status_label' => 'Submit Data',
        ]);

        // SIMPAN authors
        foreach ($validated['authors'] as $author) {
            JurnalAuthor::create([
                'journal_id' => $journal->id,
                'nama_penulis' => $author['name'],
                'nidn' => $author['nidn'] ?? null,
            ]);
        }

        return redirect()->route('registrasi.jurnal.step2', $journal->id);
    }

    // ============================
    // STEP 2 (VIEW)
    // ============================
    public function step2(Jurnal $journal)
    {
        $profile = UserProfileModel::where('user_id', $journal->user_id)->first();

        return inertia('app/registrasi/jurnal/register-page-dua', [
            'journal' => $journal,
            'sinta' => strtoupper($profile->sinta_id ?? null),   // S1 - S6
            'scopus' => strtoupper($profile->scopus_id ?? null),  // Q1 - Q4
        ]);
    }

    // ============================
    // STEP 2 (POST)
    // ============================
    public function storeStep2(Request $request, Jurnal $journal)
    {
        $validated = $request->validate([
            'judul_makalah' => 'required|string',
            'nama_jurnal' => 'required|string',
            'website' => 'required|string',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'mesin_pengindex' => 'required|string',
            'biaya_publikasi' => 'required|numeric|min:0',
            'kategori_kewajiban' => 'required|array|min:1',
        ]);

        // =========================
        // ✅ SIMPAN DATA STEP 2
        // =========================
        $journal->update([
            'judul_makalah' => $validated['judul_makalah'],
            'nama_jurnal' => $validated['nama_jurnal'],
            'website' => $validated['website'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'mesin_pengindex' => $validated['mesin_pengindex'],
            'biaya_publikasi' => $validated['biaya_publikasi'],
            'kategori_kewajiban' => $validated['kategori_kewajiban'],

            // PROGRESS
            'progress' => 13,
            'last_step' => 2,
            'status_label' => 'Submit Paper',
        ]);

        return redirect()->route('registrasi.jurnal.step3', $journal->id);
    }

    // ============================
    // STEP 3 (VIEW)
    // ============================
    public function step3(Jurnal $journal)
    {
        return inertia('app/registrasi/jurnal/register-page-tiga', [
            'journal' => $journal,
        ]);
    }

    // ============================
    // STEP 3 (POST)
    // ============================
    public function storeStep3(Request $request, Jurnal $journal)
    {
        $validated = $request->validate([
            'paper' => 'required|file|mimes:pdf,doc,docx',
            'reviewer_1' => 'nullable|string',
            'reviewer_2' => 'nullable|string',
        ]);

        // 1. Simpan file
        $path = $request->file('paper')->store('papers', 'public');

        // 2. Masukkan reviewer ke tabel JurnalReview
        $reviewerNames = [
            $validated['reviewer_1'] ?? null,
            $validated['reviewer_2'] ?? null,
        ];

        foreach ($reviewerNames as $revName) {
            if (! $revName) {
                continue;
            }

            $revUser = \App\Models\User::where('name', $revName)->first();

            if ($revUser) {
                $exists = \App\Models\JurnalReview::where('journal_id', $journal->id)
                    ->where('reviewer_id', $revUser->id)
                    ->exists();

                if (! $exists) {
                    \App\Models\JurnalReview::create([
                        'journal_id' => $journal->id,
                        'reviewer_id' => $revUser->id,
                        'status' => 'menunggu',
                    ]);
                }
            }
        }

        // 3. Update journal (progress setelah submit paper)
        $journal->update([
            'submit_paper_path' => $path,
            'reviewers' => json_encode([
                $validated['reviewer_1'] ?? null,
                $validated['reviewer_2'] ?? null,
            ]),
            'progress' => 25,           // kira-kira 2/8 step
            'last_step' => 3,
            'status_label' => 'Review',     // masuk ke fase review
        ]);

        return redirect()->route('registrasi.jurnal.step4', $journal->id);
    }

    // ============================
    // STEP 4 (VIEW)
    // ============================
    public function step4(Jurnal $journal)
    {
        // kalau sudah masuk fase LPPM, lompat ke step 6
        if ($journal->status_label === 'Menunggu Konfirmasi LPPM') {
            return redirect()->route('registrasi.jurnal.step6', $journal->id);
        }

        $hasil = HasilReview::whereHas('review', function ($q) use ($journal) {
            $q->where('journal_id', $journal->id);
        })
            ->with(['review', 'reviewer'])
            ->get();

        return inertia('app/registrasi/jurnal/register-page-empat', [
            'journal' => $journal->fresh(), // ambil data terbaru setelah update
            'hasil' => $hasil,
        ]);
    }

    public function searchReviewer(Request $request)
    {
        $keyword = $request->keyword;

        $reviewers = \App\Models\User::query()
            ->whereHas('hakAkses', function ($q) {
                $q->where('akses', 'ILIKE', '%Reviewer%'); // 🔥 penting!
            })
            ->where(function ($q) use ($keyword) {
                $q->where('name', 'ILIKE', "%$keyword%")
                    ->orWhere('email', 'ILIKE', "%$keyword%");
            })
            ->limit(10)
            ->get(['id', 'name', 'email']);

        return response()->json($reviewers);
    }

    public function hasilReview(Jurnal $journal)
    {
        $hasil = \App\Models\HasilReview::where('journal_id', $journal->id)
            ->with('reviewer')
            ->get();

        return inertia('app/registrasi/jurnal/register-page-empat', [
            'journal' => $journal,
            'hasil' => $hasil,
        ]);
    }

    public function downloadFormulir(Jurnal $journal)
    {
        // Ambil reviewer dari journal review
        $reviewers = \App\Models\JurnalReview::where('journal_id', $journal->id)->get();

        if ($reviewers->isEmpty()) {
            return back()->with('error', 'Belum ada reviewer untuk jurnal ini.');
        }

        // Ambil hasil review (catatan)
        $hasil = \App\Models\HasilReview::whereIn('review_id', $reviewers->pluck('id'))->get();

        if ($hasil->isEmpty()) {
            return back()->with('error', 'Belum ada hasil review untuk jurnal ini.');
        }

        // Path template
        $templatePath = storage_path('app/templates/Formulir 1. Berita Acara Hasil Review.docx');

        if (! file_exists($templatePath)) {
            return back()->with('error', 'Template Formulir tidak ditemukan.');
        }

        $downloadFiles = [];

        foreach ($reviewers as $rev) {

            // Ambil semua catatan milik reviewer ini
            $catatanReviewer = $hasil->where('review_id', $rev->id)->pluck('catatan')->toArray();

            if (empty($catatanReviewer)) {
                continue;
            }

            // Gabungkan catatan dengan koma
            $gabungCatatan = implode(', ', $catatanReviewer);

            $template = new TemplateProcessor($templatePath);

            // Isi placeholder
            $template->setValue('nama_pemakalah', $journal->user->name);
            $template->setValue('judul_makalah', $journal->judul_makalah);
            $template->setValue('catatan_reviewer', $gabungCatatan);
            $template->setValue('nama_reviewer', $rev->reviewer->name ?? 'Reviewer');
            $template->setValue('tanggal_review', now()->format('d-m-Y'));

            // Buat nama file unik per reviewer

            $filename = "Form_1_Review_{$journal->id}_{$rev->id}.docx";
            $savePath = storage_path("app/temp/{$filename}");

            // Pastikan folder temp ada
            if (! file_exists(storage_path('app/temp'))) {
                mkdir(storage_path('app/temp'), 0777, true);
            }

            // Simpan file
            $template->saveAs($savePath);

            $downloadFiles[] = $savePath;
        }

        // Jika hanya 1 file → langsung download
        if (count($downloadFiles) === 1) {
            return response()->download($downloadFiles[0])->deleteFileAfterSend(true);
        }

        // Jika file lebih dari 1 → zip semua
        $zipName = "Formulir_Review_Jurnal_{$journal->id}.zip";
        $zipPath = storage_path("app/temp/{$zipName}");

        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::CREATE) === true) {
            foreach ($downloadFiles as $file) {
                $zip->addFile($file, basename($file));
            }
            $zip->close();
        }

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    public function step5(Jurnal $journal, $reviewId)
    {
        $hasil = HasilReview::where('review_id', $reviewId)->get();

        $review = JurnalReview::find($reviewId);

        $reviewer = User::find($review?->reviewer_id);

        return inertia('app/registrasi/jurnal/register-page-lima', [
            'journal' => $journal,
            'hasil' => $hasil,
            'reviewId' => $reviewId,
            'reviewer' => $reviewer,
        ]);
    }

    public function step6(Jurnal $journal)
    {
        // Ambil artefak
        $artefak = \App\Models\Artefak::where('journal_id', $journal->id)->first();

        // Ambil reviewer final (status = 'finalisasi')
        $reviewers = \App\Models\JurnalReview::with('reviewer')
            ->where('journal_id', $journal->id)
            ->where('status', 'finalisasi')
            ->get();

        return inertia('app/registrasi/jurnal/register-page-enam', [
            'journal' => $journal,
            'artefak' => $artefak,
            'reviewers' => $reviewers,
        ]);
    }

    public function submitStep6(Request $request, Jurnal $journal)
    {
        // 1. Siapkan record artefak
        $artefak = \App\Models\Artefak::firstOrCreate([
            'journal_id' => $journal->id,
        ]);

        // 2. Validasi file yang dikirim
        $rules = [];
        $fields = [
            'review_dosen',
            'submit_paper',
            'diterima',
            'catatan_panitia',
            'bukti_seminar',
            'softcopy_final',
        ];

        foreach ($fields as $field) {
            if ($request->hasFile($field)) {
                $rules[$field] = 'file|mimes:pdf,jpg,jpeg,png,doc,docx,zip';
            }
        }

        $request->validate($rules);

        // 3. Simpan semua file ke storage/app/public/artefak
        foreach ($request->allFiles() as $key => $file) {
            $filename = uniqid().'_'.$file->getClientOriginalName();
            $file->move(storage_path('app/public/artefak'), $filename);

            // simpan path di kolom yang sesuai
            $artefak->{$key} = 'artefak/'.$filename;
        }

        $artefak->save();

        // 4. Update progress jurnal → Submit Artefak (60%)
        if ($journal->progress < 60) {
            $journal->update([
                'progress' => 50,
                'last_step' => 5,
                'status_label' => 'Submit Artefak',
            ]);
        }

        return back()->with('success', 'Artefak berhasil disubmit!');
    }

    public function downloadFormulirReviewer($reviewId)
    {

        $review = JurnalReview::with(['reviewer', 'journal.user'])->findOrFail($reviewId);

        $journal = $review->journal;
        $reviewer = $review->reviewer;

        // Ambil review terakhir
        $lastReviewKe = HasilReview::where('review_id', $review->id)->max('review_ke');

        $hasil = HasilReview::where('review_id', $review->id)
            ->where('review_ke', $lastReviewKe)
            ->get();

        if ($hasil->isEmpty()) {
            return back()->with('error', 'Belum ada catatan review.');
        }

        $templatePath = storage_path('app/templates/Formulir 2. Pernyataan Telah Dilakukan Perbaikan Sesuai Hasil Review.docx');

        if (! file_exists($templatePath)) {
            return back()->with('error', 'Template Form 2 tidak ditemukan.');
        }

        $template = new \PhpOffice\PhpWord\TemplateProcessor($templatePath);

        // Data dasar
        $template->setValue('nama_reviewer', $reviewer->name);
        $template->setValue('nidn', $reviewer->nidn ?? '-');
        $template->setValue('prodi', $reviewer->prodi ?? '-');

        $template->setValue('nama_pemakalah', $journal->user->name);
        $template->setValue('judul_makalah', $journal->judul_makalah);

        $template->setValue('tanggal', now()->translatedFormat('d F Y'));

        // Clone row
        $template->cloneRow('catatan', $hasil->count());

        foreach ($hasil as $i => $item) {
            $row = $i + 1;
            $template->setValue("catatan#{$row}", $item->catatan);
            $template->setValue("status#{$row}", $item->status_perbaikan ?? '-');
        }

        $filename = "Formulir_2_{$journal->id}_{$reviewId}.docx";
        $savePath = storage_path("app/temp/{$filename}");

        if (! file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0777, true);
        }

        $template->saveAs($savePath);

        return response()->download($savePath)->deleteFileAfterSend(true);
    }

    public function downloadArtefak(\App\Models\Artefak $artefak, $field)
    {
        if (! in_array($field, [
            'review_dosen',
            'submit_paper',
            'diterima',
            'catatan_panitia',
            'bukti_seminar',
            'softcopy_final',
        ])) {
            abort(404);
        }

        $path = $artefak->{$field};

        if (! $path || ! \Storage::disk('public')->exists($path)) {
            abort(404, 'File tidak ditemukan');
        }

        return response()->download(storage_path('app/public/'.$path));
    }

    public function step7(Jurnal $journal)
    {
        // Ambil data jurnal terbaru
        $journal = $journal->fresh();

        // 🔑 CEK DARI STATUS JURNAL, BUKAN REVIEW
        $isConfirmedKaprodi = $journal->status_label === 'Disetujui Kaprodi';

        // Update progress HANYA JIKA BELUM DISETUJUI
        if (! $isConfirmedKaprodi && $journal->last_step < 6) {
            $journal->update([
                'progress' => 63,
                'last_step' => 6,
                'status_label' => 'Menunggu Konfirmasi Kaprodi',
            ]);
        }

        return inertia('app/registrasi/jurnal/register-page-tujuh', [
            'journal' => $journal->fresh(),
            'isConfirmedKaprodi' => $isConfirmedKaprodi,
            'formulir4' => route('registrasi.jurnal.formulir4', $journal->id),
            'pageName' => 'Pencairan Dana – Step 7',
        ]);
    }

    public function downloadFormulir4(Jurnal $journal)
    {
        $templatePath = storage_path('app/templates/Formulir 4. Surat Permohonan Pendanaan Publikasi Jurnal.docx');

        if (! file_exists($templatePath)) {
            abort(404, 'Template Formulir 4 tidak ditemukan.');
        }

        $template = new \PhpOffice\PhpWord\TemplateProcessor($templatePath);

        // ============================
        // 1️⃣ Ambil profil pengaju
        // ============================
        $profile = \App\Models\UserProfileModel::find($journal->user_id);

        // ============================
        // 2️⃣ Ambil kaprodi berdasarkan prodi
        // ============================
        $kaprodi = \App\Models\UserProfileModel::where('prodi', $profile->prodi)
            ->whereHas('hakAkses', function ($q) {
                $q->where('akses', 'ILIKE', '%kaprodi%');
            })
            ->first();

        $namaKaprodi = $kaprodi->nama ?? '(...................................................)';

        // ============================
        // 3️⃣ Isi tanggal
        // ============================
        $template->setValue('tanggal', now()->translatedFormat('d F Y'));

        // ============================
        // 4️⃣ Isi Data Pengaju
        // ============================
        $template->setValue('nama', $profile->nama ?? '-');
        $template->setValue('nidn', $profile->nidn ?? '-');
        $template->setValue('prodi', $profile->prodi ?? '-');
        $template->setValue('sinta', $profile->sinta_id ?? '-');
        $template->setValue('scopus', $profile->scopus_id ?? '-');

        // ============================
        // 5️⃣ Isi Data Jurnal
        // ============================
        $template->setValue('judul', $journal->judul_makalah);
        $template->setValue('namajurnal', $journal->nama_jurnal);
        $template->setValue('website', $journal->website);
        $template->setValue('pengindex', $journal->mesin_pengindex);
        $template->setValue('biaya', $journal->biaya_publikasi);

        // ============================
        // 6️⃣ Isi Kaprodi
        // ============================
        $template->setValue('kaprodi', $namaKaprodi);

        // ============================
        // 7️⃣ Checklist Luaran
        // ============================
        $kategori = $journal->kategori_kewajiban ?? [];
        $check = fn ($v) => in_array($v, $kategori) ? '✔' : '☐';

        $template->setValue('jn', $check('Jurnal Nasional'));
        $template->setValue('jnt', $check('Jurnal Nasional Terakreditasi'));
        $template->setValue('ji', $check('Jurnal Internasional'));
        $template->setValue('jit', $check('Jurnal Internasional Terindeks'));

        // ============================
        // 8️⃣ Simpan dan download
        // ============================
        $filename = "Formulir_4_{$journal->id}.docx";
        $savePath = storage_path("app/temp/{$filename}");

        if (! file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0777, true);
        }

        $template->saveAs($savePath);

        return response()->download($savePath)->deleteFileAfterSend(true);
    }

    /**
     * STEP 8 — Menunggu Konfirmasi LPPM
     * last_step = 7
     * progress  = 75%
     */
    public function step8(Jurnal $journal)
    {
        // Cek status review terakhir
        $latestReview = $journal->reviews()->latest()->first();

        $isApprovedLPPM = false;

        if ($latestReview instanceof \App\Models\JurnalReview) {
            $isApprovedLPPM = $latestReview->status === 'disetujui_lppm';
        }

        // Update progress jika belum mencapai 75%
        if ($journal->progress < 75) {
            $journal->update([
                'progress' => 75,
                'last_step' => 7,
                'status_label' => 'Menunggu Konfirmasi LPPM',
            ]);
        }

        return inertia('app/registrasi/jurnal/register-page-delapan', [
            'journal' => $journal->fresh(),
            'isApprovedLPPM' => $isApprovedLPPM,
            'pageName' => 'Menunggu Konfirmasi LPPM',
        ]);
    }

    // JurnalController.php

    public function step9(Jurnal $journal)
    {
        // Ambil transaksi terakhir (kalau sudah pernah di-approve keuangan)

        $transaction = \App\Models\Transaction::where('journal_id', $journal->id)
            ->latest()
            ->first();

        $isPaid = false;

        if ($transaction instanceof \App\Models\Transaction) {
            $isPaid = $transaction->status === 'sudah_dicairkan';
        }

        // Update progress DAN status jika belum pernah sampai step 9
        if ($journal->last_step < 8) {
            $journal->update([
                'last_step' => 8,
                'progress' => $isPaid ? 100 : 88,
                'status_label' => $isPaid
                    ? 'Dana Sudah Dicairkan'
                    : 'Menunggu Pencairan Dana',
            ]);
        } else {
            // kalau sudah step 9, tapi status keuangan baru berubah → sinkronkan label
            if ($isPaid && $journal->status_label !== 'Dana Sudah Dicairkan') {
                $journal->update([
                    'status_label' => 'Dana Sudah Dicairkan',
                    'progress' => 88,
                ]);
            }
        }

        return inertia('app/registrasi/jurnal/register-page-sembilan', [
            'journal' => $journal->fresh(),
            'isPaid' => $isPaid,
            'pageName' => 'Menunggu Pencairan Dana',
        ]);
    }

    public function step10(Jurnal $journal)
    {
        // Cek apakah sudah ada transaksi (bukti pencairan dari Keuangan)

        $hasTransaction = \App\Models\Transaction::where('journal_id', $journal->id)->exists();

        // Kalau belum ada bukti pencairan → lempar balik ke step 9 (menunggu)
        if (! $hasTransaction) {
            return redirect()->route('registrasi.jurnal.step9', $journal->id);
        }

        // Update progress & status kalau belum final
        if ($journal->last_step < 9 || $journal->progress < 100) {
            $journal->update([
                'last_step' => 9,
                'progress' => 100,
                'status_label' => 'Dana Sudah Dicairkan',
            ]);
        }

        return inertia('app/registrasi/jurnal/register-page-sepuluh', [
            'journal' => $journal->fresh(),
            'pageName' => 'Proses Pengajuan Selesai',
        ]);
    }
}
