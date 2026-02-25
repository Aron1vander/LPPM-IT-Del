<?php

namespace App\Http\Controllers\App\Jurnal;

use App\Http\Controllers\Controller;
use App\Models\Jurnal;
use Illuminate\Http\Request;

/**
 * @codeCoverageIgnore
 */
class LPPMController extends Controller
{
    /**
     * Halaman daftar pengajuan dana jurnal untuk LPPM
     */
    public function pengajuanDana()
    {
        $journals = Jurnal::with(['userProfile', 'artefak'])
            ->where('last_step', '>=', 7)
            ->orderBy('updated_at', 'DESC')
            ->get()
            ->map(function (Jurnal $j) {

                $hasUploadedSurat = false;
                if ($j->artefak && $j->artefak->surat_permohonan_dana) {
                    $hasUploadedSurat = true;
                }

                $isDone = in_array($j->status_label, [
                    'Menunggu Konfirmasi Keuangan',
                    'Dana Sudah Dicairkan',
                    'Disetujui LPPM',
                ]);

                return [
                    'id' => $j->id,
                    'title' => $j->judul_makalah,
                    'pengaju' => $j->userProfile->nama ?? '-',
                    'updated_at' => $j->updated_at->format('d/m/Y'),

                    // 🔥 INI YANG FRONTEND BUTUH
                    'has_uploaded_surat' => $hasUploadedSurat,
                    'is_done' => $isDone,
                ];
            });

        return inertia('app/lppm/index', [
            'journals' => $journals,
            'pageName' => 'Pengajuan Dana – LPPM',
        ]);
    }

    /**
     * LPPM menyetujui jurnal
     */
    public function approve(Jurnal $journal)
    {
        $review = $journal->reviews()->latest()->first();

        if ($review instanceof \App\Models\JurnalReview) {
            $review->status = 'disetujui_lppm';
            $review->save();
        }

        // Update progress jurnal
        $journal->update([
            'status_label' => 'Disetujui LPPM',
            'progress' => 85,
            'last_step' => 7,
        ]);

        return back()->with('success', 'Pengajuan jurnal telah disetujui LPPM.');
    }

    /**
     * LPPM menolak jurnal
     */
    public function reject(Jurnal $journal, Request $request)
    {
        $review = $journal->reviews()->latest()->first();

        if ($review instanceof \App\Models\JurnalReview) {
            $review->status = 'ditolak_lppm';
            $review->catatan = $request->catatan;
            $review->save();
        }

        $journal->update([
            'status_label' => 'Ditolak LPPM',
        ]);

        return back()->with('error', 'Pengajuan jurnal ditolak oleh LPPM.');
    }

    public function detail(Jurnal $journal)
    {
        $artefak = \App\Models\Artefak::where('journal_id', $journal->id)->first();

        // CEK STATUS
        $isApproved = $journal->status_label === 'Disetujui LPPM';
        $hasUploadedLetter = $artefak && $artefak->surat_permohonan_dana;

        $isCompleted = $isApproved && $hasUploadedLetter;

        return inertia('app/lppm/jurnal-detail', [
            'journal' => $journal,
            'user' => $journal->userProfile,
            'artefak' => $artefak,
            'isCompleted' => $isCompleted,
            'pageName' => 'Detail Jurnal',
        ]);
    }

    public function uploadSuratPermohonan(Request $request, Jurnal $journal)
    {
        $request->validate([
            'surat_permohonan' => 'required|file|mimes:pdf,doc,docx',
        ]);

        // =========================
        // SIMPAN FILE
        // =========================
        $file = $request->file('surat_permohonan');
        $filename = uniqid().'_'.$file->getClientOriginalName();
        $file->move(storage_path('app/public/surat_permohonan'), $filename);

        // =========================
        // SIMPAN KE ARTEFAK (FIX KOLOM)
        // =========================
        $artefak = \App\Models\Artefak::firstOrCreate([
            'journal_id' => $journal->id,
        ]);

        // ⬅️ FIX DI SINI
        $artefak->surat_permohonan_dana = 'surat_permohonan/'.$filename;
        $artefak->save();

        // =========================
        // UPDATE STATUS JURNAL
        // =========================
        $journal->update([
            'status_label' => 'Menunggu Konfirmasi Keuangan',
            'progress' => 90,
            'last_step' => 8,
            'finalisasi_complete' => true,
        ]);

        return back()->with('success', 'Surat permohonan berhasil diunggah.');
    }
}
