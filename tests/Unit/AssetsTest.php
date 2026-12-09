<?php

namespace Vish4395\LaravelFileViewer\Tests\Unit;

use PHPUnit\Framework\TestCase;

class AssetsTest extends TestCase
{
    private const ROOT = __DIR__.'/../..';

    public function test_every_asset_referenced_by_a_view_is_shipped(): void
    {
        $missing = [];

        foreach (glob(self::ROOT.'/resources/views/{,*/}*.blade.php', GLOB_BRACE) as $view) {
            preg_match_all("#asset\\('vendor/laravel-file-viewer/([^']+)'#", file_get_contents($view), $matches);

            foreach ($matches[1] as $path) {
                if (! file_exists(self::ROOT.'/resources/assets/'.rtrim($path, '/'))) {
                    $missing[] = basename($view).': '.$path;
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_every_prism_theme_in_the_config_is_shipped(): void
    {
        preg_match('/Available values:(.*?)\*\//s', file_get_contents(self::ROOT.'/config/config.php'), $m);
        $themes = array_filter(array_map('trim', preg_split('/[\s,*]+/', $m[1])));

        $this->assertNotEmpty($themes);
        foreach ($themes as $theme) {
            $this->assertFileExists(self::ROOT."/resources/assets/prism/themes/{$theme}.min.css");
        }
    }

    public function test_vendored_stylesheets_reference_only_local_files(): void
    {
        $problems = [];
        $css = array_merge(
            glob(self::ROOT.'/resources/assets/luckysheet/{,*/,*/*/}*.css', GLOB_BRACE),
            glob(self::ROOT.'/resources/assets/fontawesome/css/*.css'),
            glob(self::ROOT.'/resources/assets/videojs/{,*/,*/*/}*.css', GLOB_BRACE),
            glob(self::ROOT.'/resources/assets/viewerjs/*.css'),
        );

        foreach ($css as $file) {
            preg_match_all('/url\(\s*[\'"]?([^\'")]+)[\'"]?\s*\)/', file_get_contents($file), $matches);

            foreach (array_unique($matches[1]) as $url) {
                if (str_starts_with($url, 'data:') || str_starts_with($url, '#')) {
                    continue;
                }
                if (preg_match('#^(https?:)?//#', $url)) {
                    $problems[] = basename($file).' loads a remote file: '.$url;

                    continue;
                }
                $target = dirname($file).'/'.preg_replace('/[?#].*$/', '', $url);
                if (! file_exists($target)) {
                    $problems[] = basename($file).' references a missing file: '.$url;
                }
            }
        }

        $this->assertSame([], $problems);
    }
}
