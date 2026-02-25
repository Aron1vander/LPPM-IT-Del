<?php

namespace App\Http\Controllers\App\Jurnal;

use App\Http\Controllers\Controller;
use App\Models\Jurnal;
use App\Models\JurnalReview;

/**
 * @codeCoverageIgnore
 */
class KaprodiController extends Controller
{
    public function index()
    {
        $kaprodi = auth()->user();

        $kaprodiProfile = \App\Models\UserProfileModel::where('user_id', $kaprodi->id)->first();
        if (! $kaprodiProfile) {
            abort(403, 'Profil Kaprodi tidak ditemukan.');
        }

        $kaprodiProdi = $kaprodiProfile->prodi;

        $journals = Jurnal::where('last_step', '>=', 6)
            ->whereHas('user.userProfile', function ($q) use ($kaprodiProdi) {
                $q->where('prodi', $kaprodiProdi);
            })
            ->with([
                'reviews' => fn ($q) => $q->latest(),
                'userProfile',
            ])
            ->orderBy('updated_at', 'DESC')
            ->get()
            ->map(function (Jurnal $j) {

                $latest = $j->reviews->first();
                $status = $latest?->status;

                return [
                    'id' => $j->id,
                    'title' => $j->judul_makalah,
                    'pengaju' => $j->userProfile->nama ?? '-',
                    'status' => $status ?? 'menunggu',

                    'approved' => in_array($status, [
                        'disetujui_kaprodi',
                        'disetujui_lppm',
                        'ditolak_lppm',
                    ]),

                    'updated_at' => $j->updated_at->format('d/m/Y'),
                ];
            });

        return inertia('app/konfirmasi-kaprodi/index', [
            'journals' => $journals,
            'pageName' => 'Persetujuan Pengajuan Dana – Kaprodi',
        ]);

    }

    /**
     * Kaprodi menyetujui jurnal
     */
    public function approve($id)
    {
        // Ambil review terbaru berbasis journal ID
        $review = JurnalReview::where('journal_id', $id)
            ->latest()
            ->firstOrFail();

        // Update status review
        $review->update([
            'status' => 'disetujui_kaprodi',
            'reviewed_at' => now(),
        ]);

        // Update status jurnal TANPA MENGGUNAKAN RELASI (agar aman)
        $journal = Jurnal::findOrFail($id);
        $journal->update([
            'status_label' => 'Disetujui Kaprodi',
            'last_step' => 6,
            'progress' => 63,
        ]);

        return redirect()
            ->route('persetujuan.kaprodi.jurnal')
            ->with('success', 'Jurnal telah disetujui Kaprodi.');
    }

    /**
     * Review Artefak
     */
    public function reviewArtefak(Jurnal $journal)
    {
        $artefak = $journal->artefak;

        return inertia('app/konfirmasi-kaprodi/review-artefak', [
            'journal' => $journal,
            'artefak' => [
                'id' => $artefak->id ?? null,       // ← HARUS DI DALAM ARRAY
                'review_dosen' => $artefak->review_dosen ?? null,
                'submit_paper' => $artefak->submit_paper ?? null,
                'diterima' => $artefak->diterima ?? null,
                'catatan_panitia' => $artefak->catatan_panitia ?? null,
                'bukti_seminar' => $artefak->bukti_seminar ?? null,
                'softcopy_final' => $artefak->softcopy_final ?? null,
            ],
            'pageName' => 'Review Artefak Jurnal',
        ]);

    }

    /**
     * Download Paper
     */
    public function downloadPaper(Jurnal $journal)
    {
        $filePath = $journal->submit_paper_path;

        if (! $filePath) {
            abort(404, 'File jurnal tidak ditemukan.');
        }

        if (! \Storage::disk('public')->exists($filePath)) {
            abort(404, 'File tidak ditemukan di server.');
        }

        return \Storage::disk('public')->download($filePath);
    }

    /**
     * Download Artefak
     */
    public function downloadArtefak(\App\Models\Artefak $artefak, $field)
    {
        if (! isset($artefak->{$field})) {
            abort(404, 'Field artefak tidak valid.');
        }

        $filePath = $artefak->{$field};

        if (! $filePath) {
            abort(404, 'File belum diunggah.');
        }

        if (! \Storage::disk('public')->exists($filePath)) {
            abort(404, 'File tidak ditemukan di server.');
        }

        return \Storage::disk('public')->download($filePath);
    }
}
