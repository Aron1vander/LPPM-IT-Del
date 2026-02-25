<?php

namespace App\Http\Controllers\App\Jurnal;

use App\Http\Controllers\Controller;
use App\Models\Artefak;             // ⬅️ WAJIB: import Request
use App\Models\Jurnal;
use App\Models\Transaction;
use Illuminate\Http\Request;

class KeuanganController extends Controller
{
    public function index()
    {
        $journals = Jurnal::with('userProfile')      // ⬅️ biar nggak N+1
            ->where('last_step', '>=', 8)
            ->orderBy('updated_at', 'DESC')
            ->get()
            ->map(function (Jurnal $j) {
                return [
                    'id' => $j->id,
                    'title' => $j->judul_makalah,
                    'pengaju' => $j->userProfile->nama ?? '-',
                    'updated_at' => $j->updated_at->format('d/m/Y'),
                    'is_paid' => $j->last_step >= 9, // 9 = Dana sudah dicairkan
                ];
            });

        return inertia('app/keuangan/index', [
            'journals' => $journals,
            'pageName' => 'Pengajuan Dana – Keuangan',
        ]);
    }

    public function detail(Jurnal $journal)
    {
        $artefak = Artefak::where('journal_id', $journal->id)->first();
        $transaction = Transaction::where('journal_id', $journal->id)->latest()->first();

        return inertia('app/keuangan/detail', [
            'journal' => $journal,
            'user' => $journal->userProfile,
            'artefak' => $artefak,
            'transaction' => $transaction,
            'pageName' => 'Detail Pencairan Dana',
        ]);
    }

    public function uploadBuktiTransaksi(Request $request, Jurnal $journal)
    {
        $request->validate([
            'bukti_transaksi' => 'required|file|mimes:pdf,jpg,jpeg,png',
        ]);

        // Simpan file ke storage
        $file = $request->file('bukti_transaksi');
        $filename = uniqid().'_'.$file->getClientOriginalName();
        $file->move(storage_path('app/public/bukti_transaksi'), $filename);

        // Simpan transaksi
        Transaction::create([
            'journal_id' => $journal->id,
            'bukti_transaksi' => 'bukti_transaksi/'.$filename,
            'status' => 'sudah_dicairkan',
            'reviewed_at' => now(),
        ]);

        // Update jurnal → selesai & step 9
        $journal->update([
            'status_label' => 'Dana Sudah Dicairkan',
            'progress' => 100,
            'last_step' => 9,                      // ⬅️ penting buat is_paid
        ]);

        return back()->with('success', 'Bukti transfer berhasil diupload, dana dicairkan.');
    }
}
