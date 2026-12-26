<?php

namespace App\Support;

use Normalizer;

/** Makes different spellings match: "Café" and "cafe", "أرز" and "ارز", "شاورمة" and "شاورما". */
final class SearchText
{
    public static function normalize(string $text): string
    {
        // Splitting letters from their marks also turns أ إ آ into ا, and ؤ ئ into و ي.
        $text = Normalizer::normalize(mb_scrub($text), Normalizer::FORM_KD) ?: '';
        $text = preg_replace('/\p{Mn}+|\x{0640}/u', '', $text);
        $text = strtr(mb_strtolower($text), ['ى' => 'ي']);
        // People end the same word with ة, ه or ا (شاورمة, شاورمه, شاورما).
        $text = preg_replace('/(?<=\p{L}{2})[ةه](?!\p{L})/u', 'ا', $text);

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }

    /** @return list<string> */
    public static function words(string $text): array
    {
        $words = array_filter(explode(' ', self::normalize($text)), fn (string $word) => $word !== '');

        // Drop the Arabic "the" so that الشاورما finds شاورما.
        return array_slice(array_map(
            fn (string $word) => preg_replace('/^ال(?=\p{L}{3})/u', '', $word),
            array_values(array_unique($words)),
        ), 0, 6);
    }
}
