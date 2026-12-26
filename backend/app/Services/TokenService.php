<?php

namespace App\Services;

use App\Models\AccessToken;
use App\Models\AuthSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Two tokens per login. The access token lasts minutes and lives only in the page's memory.
 * The refresh token sits in a cookie that scripts cannot read, and is replaced on every use.
 * The database holds hashes, so a leaked database cannot be used to sign in.
 */
class TokenService
{
    /** @return array{access: string, refresh: string, session: AuthSession} */
    public function start(User $user): array
    {
        $secret = Str::random(64);
        $session = $user->authSessions()->create([
            'refresh_hash' => $this->hash($secret),
            'rotated_at' => now(),
            'idle_expires_at' => now()->addHours(config('site.auth.idle_hours')),
            'expires_at' => now()->addDays(config('site.auth.absolute_days')),
        ]);

        return $this->issue($session, $secret);
    }

    /** @return array{access: string, refresh: string, session: AuthSession}|null */
    public function refresh(string $refreshToken): ?array
    {
        return DB::transaction(function () use ($refreshToken) {
            [$id, $secret] = $this->split($refreshToken);
            $session = AuthSession::query()->lockForUpdate()->find($id);
            if (! $session) {
                return null;
            }
            if ($session->expires_at->isPast() || $session->idle_expires_at->isPast()) {
                $session->delete();

                return null;
            }

            $hash = $this->hash($secret);
            if (! hash_equals($session->refresh_hash, $hash)) {
                $justRotated = $session->previous_refresh_hash !== null
                    && hash_equals($session->previous_refresh_hash, $hash)
                    && $session->rotated_at->gt(now()->subSeconds(config('site.auth.reuse_grace_seconds')));
                if (! $justRotated) {
                    // An old token came back: someone may hold a stolen copy. End the login for everyone.
                    Log::warning('Refresh token reused; login ended', ['user_id' => $session->user_id]);
                    $session->delete();
                }

                return null;
            }

            $next = Str::random(64);
            $session->update([
                'previous_refresh_hash' => $hash,
                'refresh_hash' => $this->hash($next),
                'rotated_at' => now(),
                'idle_expires_at' => now()->addHours(config('site.auth.idle_hours')),
            ]);

            return $this->issue($session, $next);
        });
    }

    public function end(string $refreshToken): void
    {
        [$id, $secret] = $this->split($refreshToken);
        $session = AuthSession::query()->find($id);
        if ($session && hash_equals($session->refresh_hash, $this->hash($secret))) {
            $session->delete();
        }
    }

    public function userFor(?string $accessToken): ?User
    {
        if (! $accessToken) {
            return null;
        }
        $token = AccessToken::query()->with('session.user')->find($this->hash($accessToken));

        return $token && $token->expires_at->isFuture() && $token->session->expires_at->isFuture()
            ? $token->session->user
            : null;
    }

    private function issue(AuthSession $session, string $secret): array
    {
        $access = Str::random(64);
        AccessToken::query()->create([
            'token_hash' => $this->hash($access),
            'auth_session_id' => $session->id,
            'expires_at' => now()->addMinutes(config('site.auth.access_minutes')),
        ]);

        return ['access' => $access, 'refresh' => "$session->id.$secret", 'session' => $session];
    }

    /** @return array{string, string} */
    private function split(string $token): array
    {
        return [Str::before($token, '.'), Str::after($token, '.')];
    }

    private function hash(string $secret): string
    {
        return hash('sha256', $secret);
    }
}
