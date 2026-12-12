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
            glob(self::ROOT.'/resources/assets/file-viewer/*.css'),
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

    public function test_the_jquery_loaded_by_the_pptx_viewer_has_the_xss_fixes(): void
    {
        // jQuery before 3.5.0 can run scripts from HTML passed to .html() (CVE-2020-11022, CVE-2020-11023).
        $banner = (string) file_get_contents(dirname(__DIR__, 2).'/resources/assets/officetohtml/jquery/jquery.min.js', length: 200);
        $this->assertMatchesRegularExpression('/jQuery v(\d+\.\d+\.\d+)/', $banner);
        preg_match('/jQuery v(\d+\.\d+\.\d+)/', $banner, $m);
        $this->assertTrue(version_compare($m[1], '3.5.0', '>='), "jquery.min.js is {$m[1]}; use 3.5.0 or later");
    }

    public function test_pdf_views_disable_eval_in_pdfjs(): void
    {
        // pdf.js < 4.2.67 can execute JavaScript from crafted fonts unless eval is off (CVE-2024-4367).
        foreach (glob(self::ROOT.'/resources/views/{,*/}*.blade.php', GLOB_BRACE) as $view) {
            $source = file_get_contents($view);
            $calls = substr_count($source, 'getDocument(');

            if ($calls === 0) {
                continue;
            }

            $this->assertSame($calls, substr_count($source, 'isEvalSupported: false'), basename($view).' must pass isEvalSupported: false to every getDocument() call');
        }
    }

    public function test_draco_decoder_is_vendored_for_the_3d_viewer(): void
    {
        // KHR_draco_mesh_compression models need the decoder three.js ships (gltf variant,
        // three@0.181.2); it is copied by build/extra-viewers/build.mjs, never loaded from a CDN.
        foreach (['draco_decoder.js', 'draco_decoder.wasm', 'draco_wasm_wrapper.js'] as $file) {
            $this->assertFileExists(self::ROOT."/resources/assets/extra-viewers/draco/{$file}");
        }

        $this->assertFileExists(self::ROOT.'/resources/assets/extra-viewers/LICENSE-draco');

        $bundle = (string) file_get_contents(self::ROOT.'/resources/assets/extra-viewers/three.min.js');
        $this->assertStringContainsString('DRACOLoader:', $bundle, 'three.min.js must export DRACOLoader (rebuild build/extra-viewers)');

        // The bundle must be reproducible: the build entry exports DRACOLoader and build.mjs
        // copies the glTF decoder, so a rebuild cannot silently drop Draco support.
        $entry = (string) file_get_contents(self::ROOT.'/build/extra-viewers/entries/three.js');
        $this->assertStringContainsString('loaders/DRACOLoader.js', $entry, 'build/extra-viewers entry must import DRACOLoader');
        $this->assertStringContainsString('DRACOLoader, OBJLoader', $entry, 'build/extra-viewers entry must export DRACOLoader on window.FV3D');
        $build = (string) file_get_contents(self::ROOT.'/build/extra-viewers/build.mjs');
        $this->assertStringContainsString("examples/jsm/libs/draco", $build, 'build.mjs must copy the Draco decoder from three');
        $this->assertStringContainsString('draco_wasm_wrapper.js', $build);

        $view = (string) file_get_contents(self::ROOT.'/resources/views/previewFile3d.blade.php');
        $this->assertStringContainsString('setDRACOLoader', $view);
        $this->assertStringContainsString("asset('vendor/laravel-file-viewer/extra-viewers/draco')", $view, 'the decoder path must be a first-party asset, not a CDN');
        $this->assertStringContainsString("config('laravel-file-viewer.model.draco', true)", $view);
    }

    public function test_draco_browser_fixture_is_draco_compressed(): void
    {
        $file = self::ROOT.'/tests/Browser/fixtures/cube-draco.glb';
        $data = (string) file_get_contents($file);

        $this->assertSame('glTF', substr($data, 0, 4));
        $jsonLength = unpack('V', substr($data, 12, 4))[1];
        $json = json_decode(substr($data, 20, $jsonLength), true);

        $this->assertSame(['KHR_draco_mesh_compression'], $json['extensionsRequired'] ?? null);
        $this->assertSame(['KHR_draco_mesh_compression'], $json['extensionsUsed'] ?? null);
        $this->assertSame(0, $json['meshes'][0]['primitives'][0]['extensions']['KHR_draco_mesh_compression']['attributes']['POSITION'] ?? null);
        $this->assertGreaterThan(0, $json['buffers'][0]['byteLength'] ?? 0);
    }

    public function test_pptxjs_carries_the_documented_local_patches(): void
    {
        $source = file_get_contents(self::ROOT.'/resources/assets/officetohtml/PPTXjs/js/pptxjs.js');

        foreach (['patch 1', 'patch 2', 'patch 3', 'patch 4', 'patch 5', 'patch 6', 'patch 7', 'patch 8', 'patch 9'] as $patch) {
            $this->assertStringContainsString('laravel-file-viewer '.$patch, $source, "PPTXjs is missing {$patch}; see resources/assets/officetohtml/PPTXjs/PATCHES.md");
        }
    }
}
