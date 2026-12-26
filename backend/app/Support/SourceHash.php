<?php

namespace App\Support;

/** Key for counting requests per connection, so that IP addresses are never written to our database. */
final class SourceHash
{
    public static function fromIp(string $ip): string
    {
        // One IPv6 customer controls a whole /64 block, so treat the block as one source.
        $packed = inet_pton($ip);
        $source = strlen($packed) === 16 ? substr($packed, 0, 8) : $packed;

        return hash_hmac('sha256', 'rate-limit|'.$source, config('app.key'));
    }
}
