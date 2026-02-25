<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property array<string> $akses
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\HakAksesModel> $hakAkses
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // Menggunakan UUID
    public $incrementing = false;

    protected $keyType = 'string';

    // ---------
    // FILLABLE
    // ---------
    protected $fillable = [
        'id',       // penting untuk UUID
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke tabel m_hak_akses
     * Mengambil hak akses berdasarkan user_id
     */
    public function hakAkses(): HasMany
    {
        return $this->hasMany(\App\Models\HakAksesModel::class, 'user_id', 'id');
    }

    public function getAksesAttribute()
    {
        $raw = $this->hakAkses->pluck('akses')->toArray();

        $roles = [];

        foreach ($raw as $akses) {
            $roles = array_merge($roles, explode(',', $akses));
        }

        // Hapus spasi dan duplikat
        $roles = array_unique(array_map('trim', $roles));

        return $roles;
    }

    public function userProfile()
    {
        return $this->hasOne(
            UserProfileModel::class,
            'user_id', // FK di t_user_profiles
            'id'       // PK di users
        );
    }
}
