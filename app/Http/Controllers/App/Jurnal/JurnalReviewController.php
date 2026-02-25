<?php

namespace App\Http\Controllers\App\Jurnal;

use App\Http\Controllers\Controller;
use App\Models\HasilReview;
use App\Models\Jurnal;
use App\Models\JurnalReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/**
 * @codeCoverageIgnore
 */
class JurnalReviewController extends Controller
{
    public function index()
    {
        $reviews = JurnalReview::with(['journal.user'])
            ->where('reviewer_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('app/reviewer/jurnal-masuk', [
            'pageName' => 'Jurnal Masuk',
            'reviews' => $reviews,
        ]);
    }

    public function approve(JurnalReview $review)
    {
        if ($review->reviewer_id !== auth()->id()) {
            abort(403);
        }

        $review->update([
            'status' => 'disetujui',
            'reviewed_at' => now(),
        ]);

        return redirect()->route('review.jurnal.disetujui')
            ->with('success', 'Jurnal berhasil disetujui.');
    }

    public function reject(Request $request, JurnalReview $review)
    {
        if ($review->reviewer_id !== auth()->id()) {
            abort(403);
        }

        $request->validate([
            'komentar' => 'required|string',
        ]);

        $review->update([
            'status' => 'ditolak',
            'komentar' => $request->komentar,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Jurnal berhasil ditolak.');
    }

    public function approved()
    {
        $reviews = JurnalReview::with(['journal.user'])
            ->where('reviewer_id', auth()->id())
            ->whereIn('status', [
                'disetujui',
                'menunggu_perbaikan',
                'menunggu_direview',
                'menunggu_disetujui',
                'finalisasi', // kalau nanti ada status final
            ])
            ->orderBy('updated_at', 'desc')
            ->get();

        // Map ke bentuk yang dipakai React
        $papers = $reviews->map(function (\App\Models\JurnalReview $rev) {
            return [
                'id' => $rev->id,
                'review_id' => $rev->id,
                'title' => $rev->journal->judul_makalah ?? '-',
                'applicant' => $rev->journal->user->name ?? '-',
                'date' => optional($rev->updated_at)->format('d/m/Y'),
                'status' => $rev->status,
                'notes_count' => $rev->hasilReview()->count(), // ← jumlah catatan
            ];
        });

        return inertia('app/reviewer/jurnal-disetujui', [
            'pageName' => 'Jurnal Disetujui',
            'papers' => $papers,
        ]);
    }

    public function download(JurnalReview $review)
    {
        if ($review->reviewer_id !== auth()->id()) {
            abort(403);
        }

        $filePath = $review->journal->submit_paper_path;

        if (! Storage::disk('public')->exists($filePath)) {
            abort(404, 'File tidak ditemukan.');

        }

        return Storage::disk('public')->download($filePath);
    }

    public function show(JurnalReview $review)
    {
        if ($review->reviewer_id !== auth()->id()) {
            abort(403);
        }

        $review->load('journal.user');

        return Inertia::render('app/reviewer/review-jurnal', [
            'pageName' => 'Review Jurnal',
            'review' => $review,
            'journal' => $review->journal,
            'pengaju' => $review->journal->user,
            'hasil' => $review->hasilReview, // <— kirimkan catatan hasil review
        ]);
    }

    public function submitReview(Request $request, JurnalReview $review)
    {
        $request->validate([
            'notes' => 'required|array|min:1',
            'notes.*.catatan' => 'required|string|max:2000',
            'notes.*.kategori' => 'nullable|string',
            'notes.*.nilai' => 'nullable|integer|min:0|max:100',
        ]);

        // Cari review ke-berapa terakhir
        $lastReviewKe = HasilReview::where('review_id', $review->id)->max('review_ke');
        $nextReviewKe = ($lastReviewKe ?? 0) + 1;

        // Simpan catatan baru
        foreach ($request->notes as $note) {
            HasilReview::create([
                'review_id' => $review->id,
                'review_ke' => $nextReviewKe,
                'catatan' => $note['catatan'],
                'kategori' => $note['kategori'] ?? 'minor',
                'nilai' => $note['nilai'] ?? null,
            ]);
        }

        // Update status → menunggu perbaikan
        $review->update([
            'status' => 'menunggu_perbaikan',
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Review berhasil dikirim.');
    }

    public function submitPerbaikan(Request $request, Jurnal $journal, $reviewId)
    {
        $request->validate([
            'file_perbaikan' => 'required|file|mimes:pdf,doc,docx',
            'status_perbaikan' => 'required', // BUKAN array
        ]);

        // Upload file perbaikan
        $newFile = $request->file('file_perbaikan')->store('papers', 'public');

        $journal->update([
            'submit_paper_path' => $newFile,
        ]);

        // Decode STRING JSON → array
        $statusList = json_decode($request->status_perbaikan, true);

        // Ambil review_ke terakhir
        $lastReviewKe = HasilReview::where('review_id', $reviewId)->max('review_ke');

        $hasilTerakhir = HasilReview::where('review_id', $reviewId)
            ->where('review_ke', $lastReviewKe)
            ->get();

        foreach ($hasilTerakhir as $index => $item) {
            $item->update([
                'status_perbaikan' => $statusList[$index] ?? null,
            ]);
        }

        // Kembalikan ke reviewer
        JurnalReview::where('id', $reviewId)->update([
            'status' => 'menunggu_direview',
            'reviewed_at' => null,
        ]);

        return redirect()
            ->route('registrasi.jurnal.step4', $journal->id)
            ->with('success', 'Perbaikan berhasil dikirim!');
    }

    public function confirmFinal(JurnalReview $review)
    {
        if ($review->reviewer_id !== auth()->id()) {
            abort(403);
        }

        // Update status reviewer
        $review->update([
            'status' => 'finalisasi',
            'reviewed_at' => now(),
        ]);

        // Update status jurnal → menunggu konfirmasi dari LPPM
        $review->journal->update([
            'status_label' => 'Menunggu Konfirmasi LPPM',
            'progress' => 38,               // bukan 90 lagi
            'last_step' => 4,
        ]);

        return back()->with('success', 'Jurnal sudah difinalisasi reviewer.');
    }

    public function finalList()
    {
        $papers = JurnalReview::with('journal.user')
            ->where('reviewer_id', auth()->id())
            ->where('status', 'finalisasi')
            ->get();

        return inertia('app/reviewer/jurnal-finalisasi', [
            'papers' => $papers,
        ]);
    }

    public function downloadFormulirReviewer(JurnalReview $review)
    {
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

        // ===============================
        // ISI DATA DASAR
        // ===============================

        $template->setValue('nama_reviewer', $reviewer->name);
        $template->setValue('nidn', $reviewer->nidn ?? '-');
        $template->setValue('prodi', $reviewer->prodi ?? '-');

        $template->setValue('nama_pemakalah', $journal->user->name);
        $template->setValue('judul_makalah', $journal->judul_makalah);

        $template->setValue('tanggal', now()->translatedFormat('d F Y'));

        // ===============================
        // CLONE TABLE ROW FOR CATATAN + STATUS PERBAIKAN
        // ===============================

        $template->cloneRow('catatan', $hasil->count());

        foreach ($hasil as $index => $item) {

            // cloneRow index mulai dari 1
            $row = $index + 1;

            $template->setValue("catatan#{$row}", $item->catatan);
            $template->setValue("status#{$row}", $item->status_perbaikan ?? '-');
        }

        // ===============================
        // NAMA FILE
        // ===============================

        $filename = 'Surat_Pernyataan_Perbaikan_'.str_replace(' ', '_', $journal->judul_makalah).'.docx';

        $savePath = storage_path("app/temp/{$filename}");

        if (! file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0777, true);
        }

        $template->saveAs($savePath);

        return response()->download($savePath)->deleteFileAfterSend(true);
    }
}
