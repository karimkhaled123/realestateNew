<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShopRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['required', 'string', 'max:120'],
            'area_en' => ['required', 'string', 'max:120'],
            'area_ar' => ['required', 'string', 'max:120'],
            'address_en' => ['required', 'string', 'max:255'],
            'address_ar' => ['required', 'string', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]+$/'],
            'website' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'is_published' => ['required', 'boolean'],
            'is_sample' => ['required', 'boolean'],
            'is_opted_out' => ['required', 'boolean'],
            'hours' => ['present', 'array', 'max:21'],
            'hours.*.day' => ['required', 'integer', 'between:0,6'],
            'hours.*.opens_at' => ['required', 'date_format:H:i'],
            'hours.*.closes_at' => ['required', 'date_format:H:i'],
        ];
    }
}
