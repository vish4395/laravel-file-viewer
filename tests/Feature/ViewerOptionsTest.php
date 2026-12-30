<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Tests\TestCase;
use Vish4395\LaravelFileViewer\ViewerOptions;

class ViewerOptionsTest extends TestCase
{
    private function renderFluent(callable $configure, string $path = 'a.pdf'): string
    {
        $this->putFile($path, $this->pdfBytes());

        return $configure(LaravelFileViewer::disk('public')->file($path))->render()->render();
    }

    public function test_defaults_show_every_control_and_no_watermark(): void
    {
        $html = $this->renderFluent(fn ($p) => $p);

        $this->assertStringContainsString('fa-solid fa-download', $html);
        $this->assertStringContainsString('data-fv-action="copy"', $html);
        $this->assertStringContainsString('data-pdf="print"', $html);
        $this->assertStringContainsString('data-fv-print="on"', $html);
        $this->assertStringNotContainsString('data-fv-watermark', $html);
    }

    public function test_downloadable_false_removes_every_way_to_the_file_url_in_the_ui(): void
    {
        $html = $this->renderFluent(fn ($p) => $p->downloadable(false));

        $this->assertStringNotContainsString('fa-solid fa-download', $html);
        $this->assertStringNotContainsString('data-fv-action="copy"', $html);
        $this->assertStringNotContainsString('Open in new tab', $html);
        $this->assertStringContainsString('var downloadUrl = null;', $html);
    }

    public function test_printable_false_hides_print_and_blanks_browser_printing(): void
    {
        $html = $this->renderFluent(fn ($p) => $p->printable(false));

        $this->assertStringNotContainsString('data-pdf="print"', $html);
        $this->assertStringContainsString('data-fv-print="off"', $html);
        $this->assertStringContainsString('@media print { body { display: none !important; } }', $html);
        $this->assertStringContainsString('var canPrint = false;', $html);
    }

    public function test_fullscreen_and_theme_overrides(): void
    {
        $html = $this->renderFluent(fn ($p) => $p->fullscreen(false)->theme('dark'));

        $this->assertStringNotContainsString('data-fv-action="fullscreen"', $html);
        $this->assertStringContainsString('data-fv-theme="dark"', $html);
        // The explicit theme is not replaced by the one remembered in the browser.
        $this->assertStringNotContainsString("localStorage.getItem('laravel-file-viewer:theme')", $html);
    }

    public function test_watermark_fills_placeholders_and_is_escaped(): void
    {
        $user = new User;
        $user->forceFill(['name' => 'Asha <b>Rao</b>', 'email' => 'asha@example.com']);
        $this->actingAs($user);

        $html = $this->renderFluent(fn ($p) => $p->watermark('Confidential · :name · :email'));

        $this->assertStringContainsString('data-fv-watermark', $html);
        preg_match("/url\\('data:image\\/svg\\+xml;base64,([^']+)'\\)/", $html, $m);
        $svg = base64_decode($m[1] ?? '');
        $this->assertStringContainsString('Confidential · Asha &lt;b&gt;Rao&lt;/b&gt; · asha@example.com', $svg);
        $this->assertStringNotContainsString('<b>', $svg);
    }

    public function test_guest_placeholders_collapse_cleanly(): void
    {
        $this->assertSame('Confidential', ViewerOptions::fillPlaceholders('Confidential · :name · :email'));
    }

    public function test_config_watermark_applies_and_can_be_turned_off_per_preview(): void
    {
        config(['laravel-file-viewer.watermark.text' => 'Internal']);

        $this->assertStringContainsString('data-fv-watermark', $this->renderFluent(fn ($p) => $p));
        $this->assertStringNotContainsString('data-fv-watermark', $this->renderFluent(fn ($p) => $p->watermark('')));
    }

    public function test_options_travel_through_the_signed_preview_url(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());
        $url = LaravelFileViewer::disk('public')->file('a.pdf')->downloadable(false)->watermark('Draft')->previewUrl();

        $html = $this->get($url)->assertOk()->getContent();

        $this->assertStringNotContainsString('fa-solid fa-download', $html);
        $this->assertStringContainsString('data-fv-watermark', $html);

        // Changing the options breaks the signature.
        $this->get(str_replace('%22download%22%3Afalse', '%22download%22%3Atrue', $url))->assertForbidden();
    }

    public function test_unknown_or_invalid_options_are_dropped(): void
    {
        $this->assertSame(
            ['download' => false],
            ViewerOptions::normalize(['theme' => 'neon', 'download' => 'false', 'evil' => '<script>'])
        );
    }

    public function test_blade_component_accepts_the_options(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());

        $html = Blade::render('<x-laravel-file-viewer::viewer path="a.pdf" :downloadable="false" watermark="Draft" theme="dark" />');

        preg_match('/src="([^"]+)"/', $html, $m);
        parse_str((string) parse_url(html_entity_decode($m[1]), PHP_URL_QUERY), $query);
        $this->assertSame(['theme' => 'dark', 'download' => false, 'watermark' => 'Draft'], json_decode($query['opts'], true));
    }

    public function test_gallery_lists_allowed_files_with_signed_preview_urls(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());
        $this->putFile('b.txt', 'hello');

        $html = LaravelFileViewer::disk('public')->gallery(['a.pdf', ['path' => 'b.txt', 'name' => 'Notes'], '../x', 'missing.pdf'])
            ->watermark('Draft')->render()->render();

        $this->assertSame(2, substr_count($html, 'class="fv-gallery-item"'));
        $this->assertStringContainsString('Notes', $html);
        $this->assertStringContainsString('laravel-file-viewer/preview?', $html);
        // Each file page draws the watermark; the gallery shell does not add a second one.
        $this->assertStringNotContainsString('data-fv-watermark', $html);
    }

    public function test_gallery_respects_the_gate_and_404s_when_nothing_is_left(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());
        Gate::define('view-file', fn ($user = null) => false);
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);

        $this->expectException(HttpException::class);
        LaravelFileViewer::disk('public')->gallery(['a.pdf'])->render();
    }

    public function test_the_twelve_most_spoken_languages_ship(): void
    {
        foreach (['en', 'zh_CN', 'hi', 'es', 'ar', 'fr', 'bn', 'pt_BR', 'ru', 'id', 'de', 'ja'] as $locale) {
            $this->assertContains($locale, ViewerOptions::translatedLocales(), $locale);
        }
    }

    public function test_locales_match_the_closest_translation(): void
    {
        $cases = [
            'pt' => 'pt_BR', 'pt-BR' => 'pt_BR', 'pt_br' => 'pt_BR', 'pt_PT' => 'pt_BR',
            'es_MX' => 'es', 'es-AR' => 'es', 'fr_CA' => 'fr', 'ar_EG' => 'ar',
            'zh' => 'zh_CN', 'zh-CN' => 'zh_CN', 'zh_Hans' => 'zh_CN',
            'zh_TW' => 'zh_TW', 'zh-Hant' => 'zh-Hant',   // Traditional Chinese is never shown as Simplified
            'en_US' => 'en_US', 'en' => 'en', 'de' => 'de', 'de_AT' => 'de', 'de-DE' => 'de', 'hi' => 'hi',
            'ja' => 'ja', 'ja_JP' => 'ja', 'ja-JP' => 'ja',
        ];

        foreach ($cases as $given => $expected) {
            $this->assertSame($expected, ViewerOptions::matchLocale($given), $given);
        }
    }

    public function test_the_app_locale_is_matched_when_no_preview_locale_is_given(): void
    {
        app()->setLocale('pt');
        $html = $this->renderFluent(fn ($p) => $p);

        $this->assertStringContainsString('lang="pt-BR"', $html);
        $this->assertStringContainsString('Baixar', $html);
    }

    public function test_arabic_renders_right_to_left_and_translated(): void
    {
        $html = $this->renderFluent(fn ($p) => $p->locale('ar'));

        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('تنزيل', $html);
    }

    public function test_german_renders_translated(): void
    {
        $html = $this->renderFluent(fn ($p) => $p->locale('de'));

        $this->assertStringContainsString('lang="de"', $html);
        $this->assertStringContainsString('Herunterladen', $html);
    }

    public function test_japanese_renders_translated(): void
    {
        $html = $this->renderFluent(fn ($p) => $p->locale('ja'));

        $this->assertStringContainsString('lang="ja"', $html);
        $this->assertStringContainsString('ダウンロード', $html);
    }
}
