<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalAuthor extends Model
{
    protected $table = 't_journal_authors';

    protected $fillable = [
        'journal_id',
        'nama_penulis',
        'nidn',
    ];

    public function journal()
    {
        return $this->belongsTo(Jurnal::class, 'journal_id');
    }
}
