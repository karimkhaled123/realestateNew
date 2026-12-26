<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reason', 'reported_price', 'currency', 'status'])]
class PriceReport extends Model
{
    public const WRONG_PRICE = 'wrong_price';

    public const NOT_AVAILABLE = 'not_available';

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    protected function casts(): array
    {
        return ['reported_price' => 'float'];
    }
}
