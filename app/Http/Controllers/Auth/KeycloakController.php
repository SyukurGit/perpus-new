<?php

namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Services\Auth\KeycloakService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Http\Request; 
use Illuminate\Auth\Access\AuthorizationException;



class KeycloakController extends Controller
{
    /**
     * Mengarahkan pengguna ke halaman otentikasi Keycloak.
     */
    public function redirect()
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard.index');
        }

        try {
            if (empty(Config::get('services.keycloak.client_id'))) {
                Log::error('Keycloak client ID not configured');
                return redirect()->route('login')
                    ->with('error', 'Konfigurasi autentikasi tidak lengkap.');
            }

            if (empty(Config::get('services.keycloak.base_url'))) {
                Log::error('Keycloak base URL not configured');
                return redirect()->route('login')
                    ->with('error', 'Konfigurasi autentikasi tidak lengkap.');
            }

            return Socialite::driver('keycloak')
                ->scopes(['openid', 'profile', 'email'])
                ->redirect();

        } catch (\Throwable $e) {
            Log::error('Keycloak redirect failed', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('login')
                ->with('error', 'Tidak dapat menghubungi server autentikasi.');
        }
    }


    /**
     * Menerima informasi pengguna dari Keycloak setelah login berhasil.
     */

public function callback(KeycloakService $keycloakService)
{
    try {
        $keycloakUser = Socialite::driver('keycloak')->user();

        $user = $keycloakService->handleCallback($keycloakUser);

        Auth::login($user, remember: true);

        return redirect()->route('admin.dashboard.index');

    } catch (AuthorizationException $e) {
        Log::warning('Keycloak authorization failed', [
            'message' => $e->getMessage(),
            'ip' => request()->ip(),
        ]);

        $clientId = env('KEYCLOAK_CLIENT_ID');
        $redirectWithError = route('login', ['error' => $e->getMessage()]);

        if (!empty($clientId)) {
            return redirect(
                Socialite::driver('keycloak')->getLogoutUrl($redirectWithError, $clientId)
            );
        }

        return redirect($redirectWithError);

    } catch (\Laravel\Socialite\Two\InvalidStateException $e) {
        // 🔴 CSRF/State token mismatch
        Log::error('Keycloak invalid state exception', [
            'error' => $e->getMessage(),
            'ip' => request()->ip(),
        ]);

        return redirect()->route('login')
            ->with('error', 'Sesi login tidak valid. Silakan coba lagi.');

    } catch (\GuzzleHttp\Exception\RequestException $e) {
        // 🔴 Network/timeout error ke Keycloak
        Log::error('Keycloak network request failed', [
            'error' => $e->getMessage(),
            'code' => $e->getCode(),
        ]);

        return redirect()->route('login')
            ->with('error', 'Koneksi ke server autentikasi gagal. Coba lagi nanti.');

    } catch (\Illuminate\Validation\ValidationException $e) {
        // 🔴 Data user dari Keycloak tidak valid
        Log::error('Keycloak user validation failed', [
            'errors' => $e->errors(),
        ]);

        return redirect()->route('login')
            ->with('error', 'Data pengguna tidak valid.');

    } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
        $email = isset($keycloakUser) ? $keycloakUser->getEmail() : 'unknown';
        Log::error('Keycloak duplicate user constraint', [
            'error' => $e->getMessage(),
            'email' => $email,
        ]);

        return redirect()->route('login')
            ->with('error', 'Akun dengan email ini sudah terdaftar dengan metode login berbeda.');

    } catch (\Throwable $e) {
        // 🔴 ERROR LAIN (catch-all)
        Log::error('Keycloak callback unexpected error', [
            'exception' => get_class($e),
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);

        return redirect()->route('login')
            ->with('error', 'Terjadi kesalahan saat otentikasi. Silakan hubungi administrator.');
    }
}

  public function logout()
    {
        try {
            $username = Auth::user()?->name ?? 'Unknown';
            
            Auth::logout();

            Log::info('User logged out via Keycloak', [
                'user' => $username,
            ]);

            $redirectUri = Config::get('app.url');
            $clientId = env('KEYCLOAK_CLIENT_ID');

            if (empty($clientId)) {
                Log::warning('Keycloak client ID missing during logout');
                return redirect('/');
            }

            return redirect(
                Socialite::driver('keycloak')->getLogoutUrl($redirectUri, $clientId)
            );

        } catch (\Throwable $e) {
            Log::error('Keycloak logout failed', [
                'error' => $e->getMessage(),
            ]);

            // Tetap logout lokal meski Keycloak gagal
            Auth::logout();
            return redirect('/')->with('error', 'Logout berhasil, tapi gagal dari Keycloak.');
        }
    }

}
