<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int|string $id
 * @property int|string $journal_id
 * @property int|string $reviewer_id
 * @property string|null $status
 * @property string|null $catatan
 * @property \Illuminate\Support\Carbon|null $reviewed_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Jurnal $journal
 * @property-read \App\Models\User $reviewer
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\HasilReview> $hasilReview
 */
class JurnalReview extends Model
{
    protected $table = 't_journal_reviews';

    public $timestamps = true;

    protected $fillable = [
        'journal_id',
        'reviewer_id',
        'status',
        'catatan',
        'reviewed_at',
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Jurnal::class, 'journal_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function hasilReview(): HasMany
    {
        return $this->hasMany(HasilReview::class, 'review_id');
    }
}
