<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $user_id
 * @property string|null $nama
 * @property string|null $prodi
 * @property string|null $nidn
 * @property string|null $role
 * @property string|null $email
 * @property string|null $no_hp
 * @property string|null $gelar
 * @property string|null $foto
 * @property string|null $scopus_id
 * @property string|null $sinta_id
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property HakAksesModel|null $hakAkses
 */
class UserProfileModel extends Model
{
    protected $table = 't_user_profiles';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'nama',
        'prodi',
        'nidn',
        'role',
        'email',
        'no_hp',
        'gelar',
        'foto',

        // 🔹 KHUSUS DOSEN
        'scopus_id',
        'sinta_id',
    ];

    /**
     * Relasi ke hak akses user
     * 1 User = banyak Hak Akses
     */
    public function hakAkses(): HasMany
    {
        return $this->hasMany(HakAksesModel::class, 'user_id', 'user_id');
    }
}
