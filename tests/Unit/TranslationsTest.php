<?php

namespace Vish4395\LaravelFileViewer\Tests\Unit;

use PHPUnit\Framework\TestCase;

class TranslationsTest extends TestCase
{
    /** @return list<string> */
    private function usedKeys(): array
    {
        $root = dirname(__DIR__, 2);
        $keys = [];
        $files = array_merge(glob($root.'/resources/views/*.blade.php'), glob($root.'/resources/views/*/*.blade.php'), glob($root.'/src/*.php'), glob($root.'/src/*/*.php'));

        foreach ($files as $file) {
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file), $m);
            foreach ($m[1] as $key) {
                $keys[] = stripslashes($key);
            }
        }

        // Strings viewer.js receives from the layout.
        preg_match('/foreach \\(\\[(.*?)\\] as \\$fvKey\\)/s', file_get_contents($root.'/resources/views/layouts/blank_app_no_logo.blade.php'), $js);
        preg_match_all("/'([^']+)'/", $js[1] ?? '', $jsKeys);

        return array_values(array_unique(array_merge($keys, $jsKeys[1])));
    }

    public function test_every_bundled_language_translates_every_string(): void
    {
        $keys = $this->usedKeys();
        $this->assertGreaterThan(150, count($keys));

        foreach (glob(dirname(__DIR__, 2).'/resources/lang/*.json') as $file) {
            $lang = basename($file, '.json');
            if ($lang === 'en') {
                continue;
            }
            $translations = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $missing = array_values(array_diff($keys, array_keys($translations)));
            $this->assertSame([], $missing, "Missing {$lang} translations");

            foreach ($translations as $key => $value) {
                preg_match_all('/:[a-z]+/', $key, $a);
                preg_match_all('/:[a-z]+/', $value, $b);
                sort($a[0]);
                sort($b[0]);
                $this->assertSame($a[0], $b[0], "{$lang}: placeholders differ in \"{$key}\"");
            }
        }
    }

    public function test_viewer_js_strings_go_through_the_translator(): void
    {
        $js = file_get_contents(dirname(__DIR__, 2).'/resources/assets/file-viewer/viewer.js');

        foreach (['Link copied', 'Try again', 'Download file', 'Preview failed', 'Loading…'] as $text) {
            $this->assertMatchesRegularExpression('/\bt\(["\']'.preg_quote($text, '/').'["\']\)/u', $js);
        }
    }

    public function test_plural_strings_list_valid_categories_and_end_with_other(): void
    {
        foreach (glob(dirname(__DIR__, 2).'/resources/lang/*.json') as $file) {
            $lang = basename($file, '.json');
            foreach (json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) as $key => $value) {
                if (! str_starts_with($key, 'one: ')) {
                    continue;
                }
                $categories = array_map(fn ($part) => explode(':', $part, 2)[0], explode('|', $value));
                $this->assertSame([], array_diff($categories, ['zero', 'one', 'two', 'few', 'many', 'other']), "{$lang}: \"{$key}\"");
                $this->assertContains('other', $categories, "{$lang}: \"{$key}\" needs an \"other\" form");
                foreach (explode('|', $value) as $part) {
                    $this->assertNotSame('', trim(explode(':', $part, 2)[1] ?? ''), "{$lang}: empty form in \"{$key}\"");
                }
            }
        }
    }
}
