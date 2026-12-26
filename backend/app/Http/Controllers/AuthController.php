<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Cookie;

class AuthController
{
    private const COOKIE = 'refresh_token';

    public function __construct(private TokenService $tokens) {}

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();
        // Do the same work when the account does not exist, so timing does not reveal it.
        $valid = $user
            ? Hash::check($data['password'], $user->password)
            : ! Hash::make($data['password']);
        abort_unless($valid, 401, 'Wrong email or password.');

        return $this->respond($this->tokens->start($user));
    }

    public function refresh(Request $request): JsonResponse
    {
        $tokens = $this->tokens->refresh((string) $request->cookies->get(self::COOKIE));

        return $tokens ? $this->respond($tokens) : response()->json(['message' => 'Please sign in.'], 401);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->tokens->end((string) $request->cookies->get(self::COOKIE));

        return response()->json(null, 204)->withCookie($this->cookie('', 1));
    }

    private function respond(array $tokens): JsonResponse
    {
        return response()
            ->json(['access_token' => $tokens['access'], 'name' => $tokens['session']->user->name])
            ->header('Cache-Control', 'no-store')
            ->withCookie($this->cookie($tokens['refresh'], $tokens['session']->idle_expires_at->getTimestamp()));
    }

    private function cookie(string $value, int $expires): Cookie
    {
        return Cookie::create(self::COOKIE, $value, $expires)
            ->withPath('/api/auth')
            ->withHttpOnly()
            ->withSecure(str_starts_with(config('app.url'), 'https://'))
            ->withSameSite(Cookie::SAMESITE_STRICT);
    }
}
