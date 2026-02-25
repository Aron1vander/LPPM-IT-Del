<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $user_id
 * @property string $akses
 * @property User|null $user
 * @property-read array<int,string> $data_akses
 */
class HakAksesModel extends Model
{
    protected $table = 'm_hak_akses';

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'akses',
    ];

    public $timestamps = true;

    protected static function booted()
    {

        if (app()->runningUnitTests()) {
            return;
        }

        static::created(function ($hakAkses) {

            $user = User::find($hakAkses->user_id);
            if (! $user) {
                return;
            }

            UserProfileModel::firstOrCreate(
                ['user_id' => $hakAkses->user_id],
                [
                    'nama' => $user->name ?? 'Unknown User',
                    'email' => $user->email ?? null,
                    'role' => $hakAkses->akses,
                ]
            );
        });
    }

    /**
     * Accessor: data_akses (array, sorted)
     */
    public function getDataAksesAttribute(): array
    {
        if (! isset($this->akses)) {
            return [];
        }

        $data = array_map('trim', explode(',', $this->akses));
        sort($data);

        return $data;
    }
}
