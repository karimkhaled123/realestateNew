<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/** Text of the privacy, terms and contact pages, shared by the API and the server-rendered pages. */
final class SiteContent
{
    /** @return array{title: string, sections: list<array{heading: string, paragraphs: list<string>}>}|null */
    public static function load(string $page, string $locale): ?array
    {
        if (! in_array($page, config('site.pages'), true) || ! in_array($locale, config('site.locales'), true)) {
            return null;
        }

        $missing = $locale === 'ar' ? '[يُضاف قبل الإطلاق]' : '[to be added before launch]';
        $values = [
            '{site}' => config('app.name'),
            '{max_price_age_days}' => (string) config('site.max_price_age_days'),
            '{owner_request_days}' => (string) config('site.owner_request_days'),
        ];
        foreach (config('site.operator') as $key => $value) {
            $values["{operator_$key}"] = $value ?: $missing;
        }

        $content = json_decode(File::get(resource_path("content/$page.$locale.json")), true, flags: JSON_THROW_ON_ERROR);
        array_walk_recursive($content, function (string &$text) use ($values) {
            $text = strtr($text, $values);
        });

        return $content;
    }
}
