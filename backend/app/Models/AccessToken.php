<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Unguarded]
class AccessToken extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'token_hash';

    protected $keyType = 'string';

    public function session(): BelongsTo
    {
        return $this->belongsTo(AuthSession::class, 'auth_session_id');
    }

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
