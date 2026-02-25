<?php

namespace Tests\Feature\Controllers\App\Profile;

use App\Http\Controllers\App\Profile\ProfileController;
use App\Models\User;
use App\Models\UserProfileModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // =====================
        // SCHEMA MINIMAL
        // =====================
        Schema::create('users', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        Schema::create('t_user_profiles', function (Blueprint $table) {
            $table->string('user_id')->primary();
            $table->string('nama')->nullable();
            $table->string('prodi')->nullable();
            $table->string('nidn')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('gelar')->nullable();
            $table->string('scopus_id')->nullable();
            $table->string('sinta_id')->nullable();
            $table->string('role')->nullable();
            $table->timestamps();
        });

        Schema::create('t_hak_akses', function (Blueprint $table) {
            $table->id();
            $table->string('akses');
            $table->timestamps();
        });

        Schema::create('t_user_profile_hak_akses', function (Blueprint $table) {
            $table->string('user_profile_user_id');
            $table->unsignedBigInteger('hak_akses_id');
        });

        // ==================================================
        // 🔥 DYNAMIC RELATIONSHIP (KUNCI FIX ERROR)
        // ==================================================
        UserProfileModel::resolveRelationUsing('hakAkses', function ($model) {
            return $model->belongsToMany(
                \Illuminate\Database\Eloquent\Model::class,
                't_user_profile_hak_akses',
                'user_profile_user_id',
                'hak_akses_id'
            )->select('t_hak_akses.*');
        });

        // =====================
        // ROUTE KHUSUS TEST
        // =====================
        Route::middleware('web')->group(function () {
            Route::get('/profile', [ProfileController::class, 'index']);
            Route::post('/profile/update', [ProfileController::class, 'update']);
        });
    }

    private function loginUser(): User
    {
        $user = User::create([
            'id' => uniqid('user_'),
            'name' => 'Test User',
            'email' => 'user@test.com',
            'password' => bcrypt('x'),
        ]);

        UserProfileModel::create([
            'user_id' => $user->id,
            'nama' => 'User Lama',
            'role' => 'dosen',
        ]);

        $this->actingAs($user);

        return $user;
    }

    /** @test */
    public function index_menampilkan_halaman_profile()
    {
        $this->loginUser();

        $this->get('/profile')->assertOk();
    }

    /** @test */
    public function update_profile_non_dosen()
    {
        $this->loginUser();

        $this->post('/profile/update', [
            'nama' => 'Nama Baru',
            'prodi' => 'Informatika',
            'nidn' => '123456',
            'no_hp' => '08123456789',
            'gelar' => 'S.Kom',
        ])->assertRedirect();

        $this->assertDatabaseHas('t_user_profiles', [
            'nama' => 'Nama Baru',
            'prodi' => 'Informatika',
        ]);
    }

    /** @test */
    public function update_profile_dosen_dengan_scopus_dan_sinta()
    {
        $user = $this->loginUser();

        $hakAksesId = DB::table('t_hak_akses')->insertGetId([
            'akses' => 'Dosen',
        ]);

        DB::table('t_user_profile_hak_akses')->insert([
            'user_profile_user_id' => $user->id,
            'hak_akses_id' => $hakAksesId,
        ]);

        $this->post('/profile/update', [
            'nama' => 'Dosen Baru',
            'scopus_id' => 'SC123',
            'sinta_id' => 'SI456',
        ])->assertRedirect();

        $this->assertDatabaseHas('t_user_profiles', [
            'user_id' => $user->id,
            'nama' => 'Dosen Baru',
            'scopus_id' => 'SC123',
            'sinta_id' => 'SI456',
        ]);
    }
}
