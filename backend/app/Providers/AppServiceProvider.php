<?php

namespace App\Providers;

use App\Services\TokenService;
use App\Support\SourceHash;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Auth::viaRequest('access-token', fn (Request $request) => $this->app->make(TokenService::class)->userFor($request->bearerToken()));

        $source = fn (Request $request) => SourceHash::fromIp((string) $request->ip());

        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(120)->by($source($request)));

        // Many homes and phones in Lebanon share one IP address, so these stay fairly generous.
        RateLimiter::for('reports', fn (Request $request) => [
            Limit::perMinute(5)->by('minute|'.$source($request)),
            Limit::perDay(40)->by('day|'.$source($request)),
            // The same item only a few times a day from one connection
            Limit::perDay(3)->by('item|'.$request->route('item').'|'.$source($request)),
        ]);

        RateLimiter::for('owner-requests', fn (Request $request) => Limit::perDay(5)->by($source($request)));

        RateLimiter::for('login', function (Request $request) use ($source) {
            $email = Str::lower(Str::limit((string) $request->string('email'), 255, ''));

            return [
                Limit::perMinute(5)->by('pair|'.$email.'|'.$source($request)),
                Limit::perHour(50)->by('ip|'.$source($request)),
                Limit::perHour(100)->by('email|'.$email),
            ];
        });
    }
}
