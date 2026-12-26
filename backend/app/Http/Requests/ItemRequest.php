<?php

namespace App\Http\Requests;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'section_en' => ['required', 'string', 'max:80'],
            'section_ar' => ['required', 'string', 'max:80'],
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'between:0.01,999999999'],
            'currency' => ['required', Rule::in(Item::CURRENCIES)],
            'price_checked_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(config('site.timezone'))->toDateString()],
            'source_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'is_available' => ['required', 'boolean'],
        ];
    }
}
