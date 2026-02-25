<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int|string $id
 * @property int|string $journal_id
 * @property string|null $status
 * @property string|null $bukti_transaksi
 * @property \Illuminate\Support\Carbon|null $reviewed_at
 * @property-read \App\Models\Jurnal $journal
 */
class Transaction extends Model
{
    protected $table = 't_transaction';

    protected $fillable = [
        'journal_id',
        'bukti_transaksi',
        'status',
        'reviewed_at',
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'reviewed_at',
    ];

    public function journal()
    {
        return $this->belongsTo(Jurnal::class, 'journal_id');
    }
}
