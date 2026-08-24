<?php

namespace App\Services\Auth;

use App\Models\AdminAccess;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class KeycloakService
{
    /**
     * Menangani logika callback dari Keycloak.
     * Validasi data + create / update user lokal.
     * Role check SUDAH DISIAPKAN (masih di-comment).
     */
    public function handleCallback(SocialiteUser $keycloakUser): User
    {
        // Ambil email (fallback aman)
        $email = $keycloakUser->getEmail() ?: ($keycloakUser->user['email'] ?? null);

        // Jika email tidak ada, buat placeholder unik
        if (!$email) {
            $email = 'kc_' . $keycloakUser->getId() . '@noemail.local';
        }

        $username = $keycloakUser->getNickname()
            ?: ($keycloakUser->user['preferred_username']
            ?? $keycloakUser->user['username']
            ?? 'user_' . Str::substr($keycloakUser->getId(), 0, 8));

        $userData = [
            'keycloak_id' => $keycloakUser->getId(), // === sub (IDENTITY)
            'email'       => $email,
            'name'        => $keycloakUser->getName()
                                ?: ($keycloakUser->user['name']
                                ?? 'User ' . Str::substr($keycloakUser->getId(), 0, 6)),
            'username'    => $username,
            'avatar'      => $keycloakUser->getAvatar(),
            'kc_payload'  => json_encode($keycloakUser->user),
        ];

        /**
         * =====================================================
         * VALIDATION
         * =====================================================
         */

        $validator = Validator::make($userData, [
            'keycloak_id' => 'required|string|max:255',
            'email'       => 'required|email|max:255',
            'name'        => 'required|string|max:255',
            'username'    => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            Log::error('Keycloak user data validation failed', [
                'errors' => $validator->errors(),
                'data'   => $userData,
            ]);

            throw ValidationException::withMessages(
                $validator->errors()->toArray()
            );
        }

        $adminAccess = AdminAccess::where('username', $userData['username'])
            ->where('is_active', true)
            ->first();

        if (!$adminAccess) {
            Log::warning('Keycloak login rejected because username is not allowlisted', [
                'username' => $userData['username'],
                'email' => $userData['email'],
                'keycloak_id' => $userData['keycloak_id'],
            ]);

            throw new AuthorizationException('Akun ini belum terdaftar sebagai admin OPAC. Hubungi superadmin.');
        }

        /**
         * =====================================================
         * UPSERT USER (IDENTITY = keycloak_id OR email)
         * =====================================================
         */

        // Cari user berdasarkan keycloak_id ATAU email
        $user = User::where('keycloak_id', $userData['keycloak_id'])
            ->orWhere('email', $userData['email'])
            ->first();

        if ($user) {
            // UPDATE existing user
            $user->update([
                'keycloak_id'       => $userData['keycloak_id'], // Update keycloak_id jika belum ada
                'email'             => $userData['email'],
                'name'              => $userData['name'],
                'username'          => $userData['username'],
                'avatar'            => $userData['avatar'],
                'kc_payload'        => $userData['kc_payload'],
                'email_verified_at' => now(),
                'password'          => null, // SSO ONLY
            ]);

            Log::info('Keycloak user updated', [
                'user_id' => $user->id,
                'keycloak_id' => $userData['keycloak_id'],
            ]);

            return $user;
        }

        // CREATE new user
        $user = User::create([
            'keycloak_id'       => $userData['keycloak_id'],
            'email'             => $userData['email'],
            'name'              => $userData['name'],
            'username'          => $userData['username'],
            'avatar'            => $userData['avatar'],
            'kc_payload'        => $userData['kc_payload'],
            'email_verified_at' => now(),
            'password'          => null, // SSO ONLY
        ]);

        Log::info('Keycloak user created', [
            'user_id' => $user->id,
            'keycloak_id' => $userData['keycloak_id'],
        ]);

        return $user;
    }
}
