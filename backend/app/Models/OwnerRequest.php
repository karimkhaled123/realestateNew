<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kind', 'shop_name', 'contact', 'message', 'handled_at'])]
class OwnerRequest extends Model
{
    public const KINDS = ['correction', 'removal'];

    protected function casts(): array
    {
        return [
            // Contains personal details, so it is unreadable without APP_KEY.
            'shop_name' => 'encrypted',
            'contact' => 'encrypted',
            'message' => 'encrypted',
            'handled_at' => 'datetime',
        ];
    }
}
