<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int|string $id
 * @property int|string $journal_id
 * @property string|null $surat_permohonan_dana
 * @property string|null $surat_permohonan
 */
class Artefak extends Model
{
    protected $table = 't_artefak';

    protected $primaryKey = 'id';     // ← WAJIB

    public $incrementing = true;      // ← WAJIB

    protected $keyType = 'int';       // ← WAJIB

    protected $fillable = [
        'journal_id',
        'review_dosen',
        'submit_paper',
        'diterima',
        'catatan_panitia',
        'bukti_seminar',
        'softcopy_final',
        'surat_permohonan_dana',
    ];

    public function journal()
    {
        return $this->belongsTo(Jurnal::class, 'journal_id');
    }
}
