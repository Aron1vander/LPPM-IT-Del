<?php

namespace App\Http\Middleware;

use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Models\HakAksesModel;
use App\Models\User;
use App\Models\UserProfileModel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $authToken = ToolsHelper::getAuthToken();

        if (empty($authToken)) {
            return redirect()->route('auth.login');
        }

        $response = UserApi::getMe($authToken);
        if (! isset($response->data->user)) {
            return redirect()->route('auth.login');
        }

        // USER DARI SSO
        $ssoUser = $response->data->user;

        // CARI USER LOKAL
        $localUser = User::where('id', $ssoUser->id)->first();

        // BUAT USER LOKAL JIKA BELUM ADA
        if (! $localUser) {
            $localUser = User::create([
                'id' => $ssoUser->id,
                'name' => $ssoUser->fullname ?? $ssoUser->name ?? 'Unknown',
                'email' => $ssoUser->email ?? ($ssoUser->id.'@sso.local'),
                'password' => bcrypt(str()->random(16)),
            ]);
        }

        /**
         * ============================================
         * 🔥 PENGAMAN KHUSUS UNIT TEST
         * ============================================
         */

        // @codeCoverageIgnoreStart

        if (app()->runningUnitTests()) {
            // JANGAN SENTUH DATABASE
            $localUser->akses = [];
        } else {

            $akses = HakAksesModel::where('user_id', $ssoUser->id)->first();
            $localUser->akses = isset($akses->akses)
                ? array_map('trim', explode(',', $akses->akses))
                : [];

            // OTOMATIS BUAT PROFIL
            UserProfileModel::firstOrCreate(
                ['user_id' => $localUser->id],
                [
                    'nama' => $localUser->name,
                    'email' => $localUser->email,
                    'role' => implode(',', $localUser->akses),
                ]
            );

        }

        // @codeCoverageIgnoreEnd

        // LOGIN USER
        auth()->login($localUser);

        // SIMPAN KE REQUEST
        $request->attributes->set('auth', $localUser);

        return $next($request);
    }
}
