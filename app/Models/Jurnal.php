<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int|string $id
 * @property string $user_id
 * @property string|null $judul_makalah
 * @property string|null $nama_jurnal
 * @property string|null $website
 * @property string|null $mesin_pengindex
 * @property float|null $biaya_publikasi
 * @property array|null $kategori_kewajiban
 * @property string|null $submit_paper_path
 * @property int|null $last_step
 * @property int|null $progress
 * @property string|null $status_label
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int,\App\Models\JurnalReview> $reviews
 * @property-read \App\Models\Artefak|null $artefak
 * @property-read \App\Models\UserProfileModel|null $userProfile
 * @property-read \Illuminate\Database\Eloquent\Collection<int,\App\Models\Transaction> $transactions
 */
class Jurnal extends Model
{
    use HasFactory;

    protected $table = 't_journals'; // WAJIB!

    protected $fillable = [
        'user_id',
        'jumlah_penulis',
        'tipe_penulis',
        'ketidaklengkapan',
        'melakukan_penelitian_internal',
        'sudah_mengabdi',

        // step 2
        'judul_makalah',
        'nama_jurnal',
        'website',
        'tanggal_mulai',
        'tanggal_selesai',
        'mesin_pengindex',
        'biaya_publikasi',
        'kategori_kewajiban',

        // step 3
        'submit_paper',
        'submit_paper_path',
        'reviewers',
        'finalisasi_complete',
        'finalisasi_status',
        'finalisasi_catatan',

        // tracking
        'progress',
        'last_step',
        'status_label',
    ];

    protected $casts = [
        'melakukan_penelitian_internal' => 'boolean',
        'sudah_mengabdi' => 'boolean',
        'kategori_kewajiban' => 'array',
        'reviewers' => 'array',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function authors()
    {
        return $this->hasMany(JurnalAuthor::class, 'journal_id');
    }

    public function artefak(): HasOne
    {
        return $this->hasOne(Artefak::class, 'journal_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(JurnalReview::class, 'journal_id');
    }

    public function userProfile(): BelongsTo
    {
        return $this->belongsTo(UserProfileModel::class, 'user_id', 'user_id');
    }

    public function transactions()
    {
        return $this->hasMany(\App\Models\Transaction::class, 'journal_id');
    }
}
