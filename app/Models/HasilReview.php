<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|string $id
 * @property int|string $review_id
 * @property int|null $review_ke
 * @property string|null $catatan
 * @property string|null $status_perbaikan
 * @property-read \App\Models\JurnalReview $review
 * @property-read \App\Models\User $reviewer
 * @property-read \App\Models\Jurnal $journal
 */
class HasilReview extends Model
{
    protected $table = 't_hasil_review';

    protected $fillable = [
        'review_id',
        'catatan',
        'status_perbaikan',
    ];

    public function review(): BelongsTo
    {
        return $this->belongsTo(JurnalReview::class, 'review_id');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'journal_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
