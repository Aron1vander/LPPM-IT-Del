<?php

namespace Database\Seeders;

use App\Models\Jurnal;
use Illuminate\Database\Seeder;

class JurnalSeeder extends Seeder
{
    public function run(): void
    {
        Jurnal::create([
            'user_id' => '355b3777-2892-41f5-a9c6-e9c4d2e53a3c', // ganti dengan UUID user kamu

            // STEP 1
            'jumlah_penulis' => 2,
            'tipe_penulis' => 'Dosen & Mahasiswa',
            'ketidaklengkapan' => null,
            'melakukan_penelitian_internal' => true,
            'sudah_mengabdi' => false,

            // STEP 2
            'judul_makalah' => 'Contoh Judul Makalah',
            'nama_jurnal' => 'International Journal of Testing',
            'website' => 'https://example.com',
            'tanggal_mulai' => '2024-01-01',
            'tanggal_selesai' => '2024-06-01',
            'mesin_pengindex' => 'Sinta 2',
            'biaya_publikasi' => 1500000,
            'kategori_kewajiban' => json_encode(['Wajib Publikasi', 'Publikasi Mahasiswa']),

            // STEP 3 (Finalisasi Paper)
            'submit_paper' => 'paper.pdf',
            'submit_paper_path' => 'papers/paper.pdf',
            'reviewers' => json_encode(['Reviewer A', 'Reviewer B']),
            'finalisasi_complete' => false,
            'finalisasi_status' => 'pending',
            'finalisasi_catatan' => null,

            // Workflow
            'last_step' => 1,
            'progress' => 10,
            'status_label' => 'Submit Data',
        ]);
    }
}
