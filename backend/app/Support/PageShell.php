<?php

namespace App\Support;

use Illuminate\Http\Response;
use RuntimeException;

/** Fills the index.html made by the Angular build with one page's metadata and readable text. */
class PageShell
{
    /** @param array{title: string, description?: string, path?: string, index?: bool, structured?: ?array, view?: string, data?: array} $page */
    public function render(string $locale, array $page): Response
    {
        $dir = $locale === 'ar' ? 'rtl' : 'ltr';
        $page += ['description' => null, 'path' => null, 'index' => true, 'structured' => null, 'view' => null, 'data' => []];
        $page['index'] = $page['index'] && config('site.indexable');

        $html = $this->replace($this->template(), [
            '<html lang="en" dir="ltr">' => "<html lang=\"$locale\" dir=\"$dir\">",
            '<title>Menu Finder</title>' => view('head', ['locale' => $locale, 'page' => $page])->render(),
            '</app-root>' => ($page['view'] ? view($page['view'], ['locale' => $locale, ...$page['data']])->render() : '').'</app-root>',
        ]);

        return response($html)
            ->header('Content-Type', 'text/html; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=60');
    }

    public static function url(string $path): string
    {
        return rtrim(config('app.url'), '/').$path;
    }

    private function template(): string
    {
        $path = base_path(config('site.shell_path'));

        return is_file($path) ? file_get_contents($path) : throw new RuntimeException('Build the frontend first: npm run build in the frontend folder.');
    }

    /** @param array<string, string> $parts */
    private function replace(string $html, array $parts): string
    {
        foreach (array_keys($parts) as $marker) {
            if (substr_count($html, $marker) !== 1) {
                throw new RuntimeException("frontend/src/index.html must contain exactly one $marker");
            }
        }

        // strtr does not look inside text it has just inserted.
        return strtr($html, $parts);
    }
}
