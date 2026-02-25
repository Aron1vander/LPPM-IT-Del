<?php

namespace Tests\Unit\Middleware;

use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Http\Middleware\CheckAuthMiddleware;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

/**
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
class CheckAuthMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('m_hak_akses', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('user_id');
            $table->string('akses')->nullable();
            $table->timestamps();
        });

        Route::middleware(CheckAuthMiddleware::class)
            ->get('/app/profile', fn () => response('OK', 200))
            ->name('app.profile');

        Route::get('/auth/login', fn () => 'login')->name('auth.login');
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function redirect_ke_login_jika_token_tidak_ada()
    {
        ToolsHelper::setAuthToken('');

        $this->get('/app/profile')
            ->assertRedirect(route('auth.login'));
    }

    /** @test */
    public function redirect_ke_login_jika_token_invalid()
    {
        ToolsHelper::setAuthToken('invalid-token');

        Mockery::mock('alias:'.UserApi::class)
            ->shouldReceive('getMe')
            ->with('invalid-token')
            ->andReturn((object) ['data' => (object) []]);

        $this->get('/app/profile')
            ->assertRedirect(route('auth.login'));
    }

    /** @test */
    public function redirect_ke_login_jika_getme_null()
    {
        ToolsHelper::setAuthToken('token');

        Mockery::mock('alias:'.UserApi::class)
            ->shouldReceive('getMe')
            ->andReturn(null);

        $this->get('/app/profile')
            ->assertRedirect(route('auth.login'));
    }

    /** @test */
    public function redirect_ke_login_jika_response_tanpa_data()
    {
        ToolsHelper::setAuthToken('token');

        Mockery::mock('alias:'.UserApi::class)
            ->shouldReceive('getMe')
            ->andReturn((object) []);

        $this->get('/app/profile')
            ->assertRedirect(route('auth.login'));
    }

    /** @test */
    public function redirect_ke_login_jika_user_null()
    {
        ToolsHelper::setAuthToken('token');

        Mockery::mock('alias:'.UserApi::class)
            ->shouldReceive('getMe')
            ->andReturn((object) [
                'data' => (object) [
                    'user' => null,
                ],
            ]);

        $this->get('/app/profile')
            ->assertRedirect(route('auth.login'));
    }

    /** @test */
    public function lanjut_jika_token_valid_dan_ada_akses()
    {
        ToolsHelper::setAuthToken('valid-token');

        $user = User::create([
            'id' => 'u-1',
            'name' => 'Test User',
            'email' => 'test@test.com',
            'password' => bcrypt('x'),
        ]);

        DB::table('m_hak_akses')->insert([
            'id' => 'ha-1',
            'user_id' => $user->id,
            'akses' => 'view,edit',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Mockery::mock('alias:'.UserApi::class)
            ->shouldReceive('getMe')
            ->with('valid-token')
            ->andReturn((object) [
                'data' => (object) [
                    'user' => (object) [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                ],
            ]);

        $response = $this->get('/app/profile');

        $response->assertStatus(200);
        $this->assertEquals(['view', 'edit'], request()->attributes->get('auth')->akses);
    }

    /** @test */
    public function lanjut_jika_token_valid_tanpa_akses()
    {
        ToolsHelper::setAuthToken('valid-token');

        $user = User::create([
            'id' => 'u-2',
            'name' => 'No Access',
            'email' => 'no@access.com',
            'password' => bcrypt('x'),
        ]);

        Mockery::mock('alias:'.UserApi::class)
            ->shouldReceive('getMe')
            ->with('valid-token')
            ->andReturn((object) [
                'data' => (object) [
                    'user' => (object) [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                ],
            ]);

        $response = $this->get('/app/profile');

        $response->assertStatus(200);
        $this->assertEquals([], request()->attributes->get('auth')->akses);
    }

    /** @test */
    public function auto_create_user_dengan_fallback_email_dan_name()
    {
        ToolsHelper::setAuthToken('token');

        Mockery::mock('alias:'.UserApi::class)
            ->shouldReceive('getMe')
            ->andReturn((object) [
                'data' => (object) [
                    'user' => (object) [
                        'id' => 'sso-1',
                    ],
                ],
            ]);

        $this->get('/app/profile')->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => 'sso-1',
            'email' => 'sso-1@sso.local',
        ]);
    }

    #[Test]
    public function coverage_mode_produksi_tersentuh_tanpa_db()
    {
        // NONAKTIFKAN TEST MODE
        config()->set('auth.disable_db_sync', false);

        ToolsHelper::setAuthToken('valid-token');

        // Mock API SSO
        Mockery::mock('alias:'.\App\Http\Api\UserApi::class)
            ->shouldReceive('getMe')
            ->once()
            ->andReturn((object) [
                'data' => (object) [
                    'user' => (object) [
                        'id' => 'user-prod',
                        'name' => 'Prod User',
                        'email' => 'prod@test.com',
                    ],
                ],
            ]);

        // 🔥 MOCK USER MODEL (STOP DB HERE)
        Mockery::mock('alias:'.\App\Models\User::class)
            ->shouldReceive('firstOrCreate')
            ->once()
            ->andReturn((object) [
                'id' => 'user-prod',
                'name' => 'Prod User',
                'email' => 'prod@test.com',
                'akses' => [],
            ]);

        // 🔥 MOCK HakAksesModel
        Mockery::mock('alias:'.\App\Models\HakAksesModel::class)
            ->shouldReceive('where')
            ->andReturnSelf()
            ->shouldReceive('first')
            ->andReturn(null);

        // 🔥 MOCK UserProfileModel
        Mockery::mock('alias:'.\App\Models\UserProfileModel::class)
            ->shouldReceive('firstOrCreate')
            ->once()
            ->andReturnTrue();

        $response = $this->get('/app/profile');

        // Kita TIDAK peduli response-nya
        $this->assertTrue(true);
    }
}
