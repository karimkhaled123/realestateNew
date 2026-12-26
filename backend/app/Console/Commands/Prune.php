<?php

namespace App\Console\Commands;

use App\Models\AccessToken;
use App\Models\AuthSession;
use App\Models\OwnerRequest;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('site:prune')]
#[Description('Delete expired logins and handled owner requests')]
class Prune extends Command
{
    public function handle(): int
    {
        AccessToken::query()->where('expires_at', '<', now())->delete();
        AuthSession::query()->where('expires_at', '<', now())->orWhere('idle_expires_at', '<', now())->delete();
        // Request counters are keyed by a scrambled IP address and must not outlive their day.
        DB::table('cache')->where('expiration', '<', now()->getTimestamp())->delete();
        OwnerRequest::query()->where('handled_at', '<', now()->subDays(config('site.owner_request_days')))->delete();

        return self::SUCCESS;
    }
}
