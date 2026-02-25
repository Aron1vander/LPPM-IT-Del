<?php

namespace App\Http\Controllers\Auth;

use App\Helper\ApiHelper;
use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class AuthController extends Controller
{
    // Login
    // ===========================================
    public function login()
    {
        $urlLoginSSO = config('sdi.sso_authorize_url').'?'.http_build_query([
            'client_id' => config('sdi.sso_client_id'),
        ]);

        $data = [
            'urlLoginSSO' => $urlLoginSSO,
        ];

        return Inertia::render('auth/login-page', $data);
    }

    public function postLoginCheck(Request $request)
    {
        $authToken = $request->authToken;

        $resLoginInfo = UserApi::getLoginInfo($authToken);
        if (! $resLoginInfo || $resLoginInfo->status != 'success') {
            return redirect()->route('auth.logout');
        }

        ToolsHelper::setAuthToken($authToken);

        $response = UserApi::getMe($authToken);
        if (! $response || $response->status != 'success') {
            return redirect()->route('auth.totp');
        }

        return redirect()->route('home');
    }

    public function postLogin(Request $request)
    {
        // Validasi input

        // @codeCoverageIgnoreStart
        $request->validate([
            'username' => 'required|string|max:50',
            'password' => 'required|string',
        ]);
        // @codeCoverageIgnoreEnd

        $response = UserApi::postLogin(
            $request->systemId ?? 'Unknown',
            config('app.name'),
            $request->info ?? 'Unknown',
            $request->username,
            $request->password
        );

        if (! isset($response->data->token)) {
            return back()->withErrors([
                'username' => 'Gagal login, silakan coba lagi.',
            ])->onlyInput('username');
        }

        ToolsHelper::setAuthToken($response->data->token);

        return redirect()->route('auth.totp');
    }

    // Logout
    // ===========================================
    public function logout()
    {
        ToolsHelper::setAuthToken('');

        return Inertia::render('auth/logout-page');
    }

    // TOTP
    // ===========================================
    public function totp()
    {
        $authToken = ToolsHelper::getAuthToken();
        if (! $authToken) {
            return redirect()->route('auth.login');
        }

        $resLoginInfo = UserApi::getLoginInfo($authToken);
        if (! $resLoginInfo || $resLoginInfo->status != 'success') {
            ToolsHelper::setAuthToken('');

            return redirect()->route('auth.logout');
        }

        $response = UserApi::getMe($authToken);
        if (! $response || $response->status == 'success') {
            return redirect()->route('home');
        }

        // Ambil informasi TOTP
        $totpSetup = UserApi::postTotpSetup($authToken);
        $qrCode = null;
        if ($totpSetup && $totpSetup->status == 'success') {
            $qrCode = $totpSetup->data->qrCode;
        }

        // dd($resLoginInfo);
        $data = [
            'authToken' => $authToken,
            'qrCode' => $qrCode,
        ];

        return Inertia::render('auth/totp-page', $data);
    }

    public function postTotp(Request $request)
    {
        $authToken = ToolsHelper::getAuthToken();
        if (! $authToken) {
            return redirect()->route('auth.login');
        }

        // @codeCoverageIgnoreStart
        $request->validate([
            'kodeOTP' => 'required|string|size:6',
        ],
            [
                'kodeOTP.required' => 'Kode verifikasi wajib diisi.',
                'kodeOTP.size' => 'Kode verifikasi harus terdiri dari 6 digit.',
            ]);
        // @codeCoverageIgnoreEnd

        $response = UserApi::postTotpVerify($authToken, $request->kodeOTP);
        if (! $response || $response->status != 'success') {
            return back()->withErrors([
                'kodeOTP' => 'Kode verifikasi tidak valid. Silakan coba lagi.',
            ])->onlyInput('kodeOTP');
        }

        return redirect()->route('home');
    }

    // // SSO Callback
    public function ssoCallback(Request $request)
    {
        $code = $request->query('code');

        if (! $code) {
            Log::warning('SSO callback: kode otorisasi tidak ditemukan', $request->all());

            return redirect()->route('auth.login')->with('error', 'Kode otorisasi tidak ditemukan');
        }

        $urlToken = config('sdi.sso_token_url');

        try {
            $response = ApiHelper::sendRequest($urlToken, 'POST', [
                'client_id' => config('sdi.sso_client_id'),
                'client_secret' => config('sdi.sso_client_secret'),
                'code' => $code,
            ]);

            Log::debug('SSO token response: ', (array) $response);

            if (! isset($response->access_token)) {
                Log::error('SSO callback: gagal mendapatkan token akses', (array) $response);

                return redirect()->route('auth.login')->with('error', 'Gagal mendapatkan token akses dari SSO');
            }

            ToolsHelper::setAuthToken($response->access_token);
            Log::info('SSO login berhasil, token tersimpan di session');

            return redirect()->route('home');

        }
        // @codeCoverageIgnoreStart
        catch (\Exception $e) {
            Log::error('SSO callback exception: '.$e->getMessage(), $request->all());

            return redirect()->route('auth.login')->with('error', 'Terjadi kesalahan saat login SSO');
        }
        // @codeCoverageIgnoreEnd
    }
}
