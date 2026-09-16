<?php

namespace App\Services;

use GuzzleHttp\Client;
use InvalidArgumentException;
use Laravel\Socialite\Facades\Socialite;

/**
 * Memverifikasi kredensial Google Sign-In dari aplikasi mobile (Flutter)
 * memakai Laravel Socialite (mode stateless) dan/atau validasi ID Token Google.
 */
class GoogleTokenVerifier
{
    /**
     * @return array{google_id: string, email: string, name: string, avatar: ?string, email_verified: bool}
     */
    public function verify(?string $accessToken, ?string $idToken): array
    {
        $accessToken = trim((string) $accessToken);
        $idToken = trim((string) $idToken);

        if ($accessToken === '' && $idToken === '') {
            throw new InvalidArgumentException('Token Google wajib dikirim.');
        }

        // Bila id_token tersedia, validasi audience (aud) terhadap Client ID SENTRA.
        $idClaims = null;
        if ($idToken !== '') {
            $idClaims = $this->verifyIdToken($idToken);
        }

        // Bila access_token tersedia, verifikasi profil melalui Laravel Socialite (stateless).
        if ($accessToken !== '') {
            try {
                $socialiteUser = Socialite::driver('google')
                    ->stateless()
                    ->userFromToken($accessToken);
            } catch (\Throwable $e) {
                throw new InvalidArgumentException('Token akses Google tidak valid atau sudah kedaluwarsa.');
            }

            $googleId = trim((string) $socialiteUser->getId());
            $email = strtolower(trim((string) $socialiteUser->getEmail()));

            if ($googleId === '' || $email === '') {
                throw new InvalidArgumentException('Profil akun Google tidak menyediakan ID atau email.');
            }

            if ($idClaims !== null && $idClaims['google_id'] !== $googleId) {
                throw new InvalidArgumentException('Token akses dan ID token Google tidak cocok.');
            }

            return [
                'google_id' => $googleId,
                'email' => $email,
                'name' => trim((string) ($socialiteUser->getName() ?: ($idClaims['name'] ?? ''))),
                'avatar' => $socialiteUser->getAvatar() ?: ($idClaims['avatar'] ?? null),
                'email_verified' => true,
            ];
        }

        return $idClaims;
    }

    /**
     * Memverifikasi Google ID Token via endpoint resmi Google tokeninfo.
     *
     * @return array{google_id: string, email: string, name: string, avatar: ?string, email_verified: bool}
     */
    protected function verifyIdToken(string $idToken): array
    {
        try {
            $client = new Client(['timeout' => 8]);
            $response = $client->get('https://oauth2.googleapis.com/tokeninfo', [
                'query' => ['id_token' => $idToken],
            ]);
            $claims = json_decode((string) $response->getBody(), true);
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('ID token Google tidak valid atau sudah kedaluwarsa.');
        }

        if (! is_array($claims) || empty($claims['sub']) || empty($claims['email'])) {
            throw new InvalidArgumentException('Data identitas Google tidak lengkap.');
        }

        $emailVerified = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $emailVerified) {
            throw new InvalidArgumentException('Alamat email Google belum terverifikasi.');
        }

        $allowedClientIds = (array) config('services.google.allowed_client_ids', []);
        if ($allowedClientIds !== []) {
            $aud = (string) ($claims['aud'] ?? '');
            if (! in_array($aud, $allowedClientIds, true)) {
                throw new InvalidArgumentException('ID token Google bukan untuk aplikasi SENTRA.');
            }
        }

        return [
            'google_id' => trim((string) $claims['sub']),
            'email' => strtolower(trim((string) $claims['email'])),
            'name' => trim((string) ($claims['name'] ?? '')),
            'avatar' => ! empty($claims['picture']) ? (string) $claims['picture'] : null,
            'email_verified' => true,
        ];
    }
}
