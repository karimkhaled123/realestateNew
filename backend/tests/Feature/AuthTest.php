<?php

namespace Tests\Feature;

use App\Models\AccessToken;
use App\Models\AuthSession;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTest extends TestCase
{
    private const HEADERS = ['X-App-Request' => '1', 'Origin' => 'http://localhost'];

    protected function setUp(): void
    {
        parent::setUp();
        $user = new User(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'a-long-password']);
        $user->role = User::ROLE_ADMIN;
        $user->save();
    }

    private function login(string $password = 'a-long-password'): TestResponse
    {
        return $this->postJson('/api/auth/login', ['email' => 'admin@example.com', 'password' => $password], self::HEADERS);
    }

    private function refresh(string $cookie): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->call('POST', '/api/auth/refresh', cookies: ['refresh_token' => $cookie], server: $this->transformHeadersToServerVars([...self::HEADERS, 'Accept' => 'application/json']));
    }

    private function admin(string $token): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->getJson('/api/admin/shops', ['Authorization' => "Bearer $token"]);
    }

    private function cookieOf(TestResponse $response): string
    {
        return $response->getCookie('refresh_token', false)->getValue();
    }

    public function test_login_gives_a_working_token_and_a_protected_cookie(): void
    {
        $response = $this->login()->assertOk();
        $cookie = $response->getCookie('refresh_token', false);

        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('strict', $cookie->getSameSite());
        $this->assertStringNotContainsString($cookie->getValue(), $response->getContent());
        $this->admin($response->json('access_token'))->assertOk();
        $this->assertDatabaseMissing('access_tokens', ['token_hash' => $response->json('access_token')]);
    }

    public function test_cookie_is_secure_on_https(): void
    {
        config(['app.url' => 'https://example.com']);
        $response = $this->postJson('/api/auth/login', ['email' => 'admin@example.com', 'password' => 'a-long-password'], ['X-App-Request' => '1', 'Origin' => 'https://example.com']);

        $this->assertTrue($response->assertOk()->getCookie('refresh_token', false)->isSecure());
    }

    public function test_wrong_password_and_unknown_email_look_the_same(): void
    {
        $wrong = $this->login('nope')->assertUnauthorized()->json('message');
        $unknown = $this->postJson('/api/auth/login', ['email' => 'x@example.com', 'password' => 'nope'], self::HEADERS)->assertUnauthorized()->json('message');

        $this->assertSame($wrong, $unknown);
    }

    public function test_login_attempts_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login('nope')->assertUnauthorized();
        }
        $this->login()->assertTooManyRequests();
    }

    public function test_other_websites_cannot_use_the_cookie(): void
    {
        $body = ['email' => 'admin@example.com', 'password' => 'a-long-password'];
        $this->postJson('/api/auth/login', $body)->assertForbidden();
        $this->postJson('/api/auth/login', $body, ['X-App-Request' => '1', 'Origin' => 'https://evil.example'])->assertForbidden();
        $this->optionsJson('/api/auth/login', [], ['Origin' => 'https://evil.example', 'Access-Control-Request-Method' => 'POST'])
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_refresh_replaces_the_token(): void
    {
        $first = $this->cookieOf($this->login());
        $response = $this->refresh($first)->assertOk();

        $this->assertNotSame($first, $this->cookieOf($response));
        $this->admin($response->json('access_token'))->assertOk();
    }

    public function test_reusing_a_stolen_refresh_token_ends_the_login(): void
    {
        $stolen = $this->cookieOf($this->login());
        $current = $this->refresh($stolen);
        $this->travel(1)->minutes();

        $this->refresh($stolen)->assertUnauthorized();
        $this->refresh($this->cookieOf($current))->assertUnauthorized();
        $this->admin($current->json('access_token'))->assertUnauthorized();
    }

    public function test_two_tabs_refreshing_together_do_not_end_the_login(): void
    {
        $old = $this->cookieOf($this->login());
        $current = $this->refresh($old);

        $this->refresh($old)->assertUnauthorized();
        $this->refresh($this->cookieOf($current))->assertOk();
    }

    public function test_tokens_expire(): void
    {
        $login = $this->login();
        $this->travel(16)->minutes();
        $this->admin($login->json('access_token'))->assertUnauthorized();
        $this->travel(12)->hours();
        $this->refresh($this->cookieOf($login))->assertUnauthorized();
    }

    public function test_logout_ends_both_tokens(): void
    {
        $login = $this->login();
        $this->call('POST', '/api/auth/logout', cookies: ['refresh_token' => $this->cookieOf($login)], server: $this->transformHeadersToServerVars(self::HEADERS))->assertNoContent();

        $this->admin($login->json('access_token'))->assertUnauthorized();
        $this->refresh($this->cookieOf($login))->assertUnauthorized();
        $this->assertSame(0, AuthSession::query()->count() + AccessToken::query()->count());
    }

    public function test_non_admins_are_refused(): void
    {
        $token = $this->login()->json('access_token');
        User::query()->update(['role' => 'owner']);

        $this->admin($token)->assertForbidden();
    }

    public function test_every_admin_route_needs_a_login(): void
    {
        $checked = 0;
        foreach ($this->app['router']->getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/admin')) {
                $uri = preg_replace('/\{\w+\}/', '1', $route->uri());
                $this->json($route->methods()[0], $uri)->assertUnauthorized();
                $checked++;
            }
        }
        $this->assertGreaterThan(8, $checked);
    }

    public function test_admin_command_resets_the_password_and_signs_out(): void
    {
        $token = $this->login()->json('access_token');
        $this->artisan('admin:save admin@example.com')->expectsQuestion('Password (at least 12 characters)', 'short')->assertFailed();
        $this->artisan('admin:save admin@example.com')->expectsQuestion('Password (at least 12 characters)', 'another-long-one')->assertSuccessful();

        $this->admin($token)->assertUnauthorized();
        $this->login('another-long-one')->assertOk();
    }
}
