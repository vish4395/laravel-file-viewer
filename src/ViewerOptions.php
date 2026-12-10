<?php

namespace Vish4395\LaravelFileViewer;

use Illuminate\Support\Carbon;

/**
 * Per-preview display options, layered over the config defaults.
 *
 * Hiding the download button or printing, and showing a watermark, are deterrents only: they
 * cannot stop screenshots, the browser's developer tools or someone determined to copy the file.
 * Use the authorization gate to control who can open a file.
 */
final class ViewerOptions
{
    public const THEMES = ['system', 'light', 'dark'];

    /**
     * Keeps only known keys with valid values, so the result is safe to put in a signed URL
     * and to read back from one.
     *
     * @param  array<string, mixed>  $options
     * @return array{theme?: string, download?: bool, print?: bool, fullscreen?: bool, watermark?: string, locale?: string}
     */
    public static function normalize(array $options): array
    {
        $clean = [];

        if (isset($options['theme']) && in_array($options['theme'], self::THEMES, true)) {
            $clean['theme'] = $options['theme'];
        }

        foreach (['download', 'print', 'fullscreen'] as $flag) {
            if (array_key_exists($flag, $options) && $options[$flag] !== null) {
                $clean[$flag] = filter_var($options[$flag], FILTER_VALIDATE_BOOLEAN);
            }
        }

        if (isset($options['locale']) && is_string($options['locale']) && preg_match('/^[a-z]{2,3}(?:[_-][A-Za-z0-9]{2,8})?$/', $options['locale'])) {
            $clean['locale'] = $options['locale'];
        }

        if (isset($options['watermark']) && is_string($options['watermark'])) {
            $text = trim(mb_substr($options['watermark'], 0, 200));
            $clean['watermark'] = $text;
        }

        return $clean;
    }

    /**
     * The options the views use: overrides merged over the config, watermark placeholders filled in.
     *
     * @param  array<string, mixed>  $overrides
     * @return array{theme: string, theme_forced: bool, download: bool, print: bool, fullscreen: bool, watermark: ?string, locale: ?string}
     */
    public static function resolve(array $overrides = []): array
    {
        $overrides = self::normalize($overrides);
        $theme = config('laravel-file-viewer.ui.theme', 'system');

        $resolved = [
            'theme' => in_array($theme, self::THEMES, true) ? $theme : 'system',
            'download' => (bool) config('laravel-file-viewer.toolbar.download', true),
            'print' => (bool) config('laravel-file-viewer.toolbar.print', true),
            'fullscreen' => (bool) config('laravel-file-viewer.toolbar.fullscreen', true),
            'watermark' => config('laravel-file-viewer.watermark.text'),
            'locale' => null,
        ];

        $resolved = array_merge($resolved, $overrides);
        // A theme chosen for this preview wins over the one the user last picked in the switcher.
        $resolved['theme_forced'] = isset($overrides['theme']);
        $watermark = is_string($resolved['watermark']) ? self::fillPlaceholders($resolved['watermark']) : '';
        $resolved['watermark'] = $watermark !== '' ? $watermark : null;

        return $resolved;
    }

    /**
     * Replaces :name, :email, :date, :time, :datetime and :app with values for the current
     * request. Placeholders for a guest become empty, and separators left dangling are trimmed.
     */
    public static function fillPlaceholders(string $text): string
    {
        $user = auth()->user();
        $now = Carbon::now();

        $values = [
            ':datetime' => $now->format('Y-m-d H:i'),
            ':date' => $now->format('Y-m-d'),
            ':time' => $now->format('H:i'),
            ':email' => (string) ($user->email ?? ''),
            ':name' => (string) ($user->name ?? ''),
            ':app' => (string) config('app.name', ''),
        ];

        $text = strtr($text, $values);
        $text = preg_replace('/(\s*[·|,\-–—]\s*){2,}/u', ' · ', $text) ?? $text;

        return trim($text, " \t\n\r\0\x0B·|,-–—");
    }

    /**
     * Switches the app locale for the rest of this request when the preview asks for one.
     * Called before anything is formatted, so sizes and labels all use the same language.
     *
     * @param  array<string, mixed>  $viewer
     */
    public static function applyLocale(array $viewer): void
    {
        $locale = $viewer['locale'] ?? null;
        $locale = is_string($locale) && $locale !== '' ? $locale : app()->getLocale();
        $locale = self::matchLocale($locale);

        if ($locale !== app()->getLocale()) {
            app()->setLocale($locale);
        }
    }

    /**
     * The closest locale the viewer has translations for, so that an app set to "pt" gets the
     * Brazilian Portuguese strings and "es_MX" or "es-AR" get Spanish. Tried in order: the locale
     * itself, the same locale spelled with "_" or "-", the base language ("es_MX" → "es"), then a
     * shipped regional variant of the base language ("pt" → "pt_BR", "zh" → "zh_CN"). Traditional
     * Chinese ("zh_TW", "zh_HK", "zh_Hant") is never mapped to Simplified. Returns the locale
     * unchanged when nothing matches, so Laravel's fallback locale applies as before.
     */
    public static function matchLocale(string $locale): string
    {
        $available = self::translatedLocales();
        if ($available === []) {
            return $locale;
        }

        $byLower = [];
        foreach ($available as $name) {
            $byLower[strtolower(str_replace('-', '_', $name))] = $name;
        }

        $wanted = strtolower(str_replace('-', '_', $locale));
        if (isset($byLower[$wanted])) {
            return $byLower[$wanted] === $locale ? $locale : $byLower[$wanted];
        }

        if (self::isTraditionalChinese($wanted)) {
            return $locale;
        }

        $base = explode('_', $wanted)[0];
        if ($base === 'en') {
            return $locale; // the keys are English: no need to change the app's locale
        }
        if (isset($byLower[$base])) {
            return $byLower[$base];
        }

        foreach ($byLower as $lower => $name) {
            if (str_starts_with($lower, $base.'_') && ! self::isTraditionalChinese($lower)) {
                return $name;
            }
        }

        return $locale;
    }

    /**
     * Locales with viewer translations: the package's own files, published or added ones in
     * lang/vendor/laravel-file-viewer, and app-level lang/{locale}.json files that translate the
     * viewer's strings. English is always available (the keys are English).
     *
     * @return list<string>
     */
    public static function translatedLocales(): array
    {
        static $cache = [];
        $langPath = app()->langPath();
        if (isset($cache[$langPath])) {
            return $cache[$langPath];
        }

        $locales = ['en'];
        foreach ([dirname(__DIR__).'/resources/lang', $langPath.'/vendor/laravel-file-viewer'] as $dir) {
            foreach (glob($dir.'/*.json') ?: [] as $file) {
                $locales[] = basename($file, '.json');
            }
        }
        foreach (glob($langPath.'/*.json') ?: [] as $file) {
            $contents = @file_get_contents($file);
            if (is_string($contents) && str_contains($contents, '"Preview failed"')) {
                $locales[] = basename($file, '.json');
            }
        }

        return $cache[$langPath] = array_values(array_unique($locales));
    }

    private static function isTraditionalChinese(string $lower): bool
    {
        return in_array($lower, ['zh_tw', 'zh_hk', 'zh_mo', 'zh_hant'], true) || str_starts_with($lower, 'zh_hant');
    }
}
