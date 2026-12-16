<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\PreviewFile;
use Vish4395\LaravelFileViewer\Tests\TestCase;

class ViewerUiTest extends TestCase
{
    private function render(string $path = 'a.pdf', string $contents = ''): string
    {
        $this->putFile($path, $contents !== '' ? $contents : $this->pdfBytes());

        return LaravelFileViewer::show($path, $path)->render();
    }

    public function test_pages_have_one_closing_head_and_body_tag_so_injected_scripts_cannot_land_inside_viewer_code(): void
    {
        $pages = [
            'a.pdf' => $this->pdfBytes(),
            'book.xlsx' => $this->zipBytes(['xl/workbook.xml' => '<workbook/>']),
            'notes.txt' => 'hello',
        ];

        foreach ($pages as $path => $contents) {
            $html = $this->render($path, $contents);

            $this->assertSame(1, substr_count($html, '</head>'), $path.' has more than one </head>');
            $this->assertSame(1, substr_count($html, '</body>'), $path.' has more than one </body>');
        }
    }

    public function test_viewer_pages_load_the_shared_shell(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('vendor/laravel-file-viewer/file-viewer/viewer.css', $html);
        $this->assertStringContainsString('vendor/laravel-file-viewer/file-viewer/viewer.js', $html);
        $this->assertStringContainsString('data-fv-theme="system"', $html);
        $this->assertStringContainsString('class="fv-header"', $html);
        $this->assertStringContainsString('data-fv-action="theme"', $html);
    }

    public function test_configured_theme_and_accent_are_applied(): void
    {
        config()->set('laravel-file-viewer.ui.theme', 'dark');
        config()->set('laravel-file-viewer.ui.accent', '#0ea5e9');

        $html = $this->render();

        $this->assertStringContainsString('data-fv-theme="dark"', $html);
        $this->assertStringContainsString('--fv-accent: #0ea5e9', $html);
    }

    public function test_invalid_theme_and_accent_fall_back_to_safe_defaults(): void
    {
        config()->set('laravel-file-viewer.ui.theme', 'neon');
        config()->set('laravel-file-viewer.ui.accent', 'red;}</style><script>alert(1)</script>');

        $html = $this->render();

        $this->assertStringContainsString('data-fv-theme="system"', $html);
        $this->assertStringContainsString('--fv-accent: #4f46e5', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
    }

    public function test_theme_switcher_can_be_turned_off(): void
    {
        config()->set('laravel-file-viewer.ui.theme_switcher', false);

        $html = $this->render();

        $this->assertStringNotContainsString('data-fv-action="theme"', $html);
        $this->assertStringNotContainsString("localStorage.getItem('laravel-file-viewer:theme')", $html);
    }

    public function test_toolbar_actions_follow_the_config(): void
    {
        config()->set('laravel-file-viewer.toolbar.copy_link', false);
        config()->set('laravel-file-viewer.toolbar.download', false);

        $html = $this->render();

        $this->assertStringNotContainsString('data-fv-action="copy"', $html);
        $this->assertStringNotContainsString('download="a.pdf"', $html);
        $this->assertStringContainsString('data-fv-action="fullscreen"', $html);
    }

    public function test_unsupported_files_get_a_download_page_with_the_extension(): void
    {
        $html = $this->render('archive.rar', 'Rar!');

        $this->assertStringContainsString('No preview available', $html);
        $this->assertStringContainsString('(RAR)', $html);
    }

    public function test_pdf_viewer_disables_pdfjs_eval(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('isEvalSupported: false', $html);
    }

    public function test_pdf_viewer_has_outline_and_print(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('id="fv-pdf-outline"', $html);
        $this->assertStringContainsString('data-pdf="print"', $html);
        // Outline titles are text, and only http(s)/mailto links are followed.
        $this->assertStringContainsString('label.textContent =', $html);
        $this->assertStringContainsString('/^(https?|mailto):$/', $html);
    }

    public function test_markdown_gets_the_split_preview_with_a_sanitizer(): void
    {
        $html = $this->render('readme.md', "# Title\n\n<script>alert(1)</script>\n");

        $this->assertStringContainsString('id="fv-md-modes"', $html);
        $this->assertStringContainsString('vendor/laravel-file-viewer/marked/lib/marked.umd.js', $html);
        $this->assertStringContainsString('vendor/laravel-file-viewer/dompurify/dist/purify.min.js', $html);
        $this->assertStringContainsString('DOMPurify.sanitize(', $html);
    }

    public function test_plain_text_does_not_load_the_markdown_tools(): void
    {
        $html = $this->render('notes.txt', 'hello');

        $this->assertStringNotContainsString('fv-md-modes', $html);
        $this->assertStringNotContainsString('marked.umd.js', $html);
    }

    public function test_notebook_viewer_renders_cells_and_sanitizes_output_html(): void
    {
        $notebook = json_encode([
            'nbformat' => 4,
            'nbformat_minor' => 5,
            'metadata' => ['kernelspec' => ['language' => 'python']],
            'cells' => [
                ['cell_type' => 'markdown', 'metadata' => [], 'source' => ['# Title']],
                ['cell_type' => 'code', 'metadata' => [], 'execution_count' => 1, 'source' => ['print(1)'], 'outputs' => [
                    ['output_type' => 'execute_result', 'metadata' => [], 'execution_count' => 1, 'data' => ['text/html' => '<b>one</b>', 'text/plain' => ['one']]],
                ]],
            ],
        ]);

        $html = $this->render('analysis.ipynb', (string) $notebook);

        $this->assertStringContainsString('vendor/laravel-file-viewer/dompurify/dist/purify.min.js', $html);
        $this->assertStringContainsString('vendor/laravel-file-viewer/marked/lib/marked.umd.js', $html);
        $this->assertStringContainsString('DOMPurify.sanitize(', $html);
        $this->assertStringContainsString("data['text/html']", $html);
        $this->assertSame('application/x-ipynb+json', PreviewFile::resolveMimeType('application/json', 'analysis.ipynb'));
    }

    public function test_pptx_viewer_loads_the_embedded_font_decoder(): void
    {
        $html = $this->render('deck.pptx', $this->zipBytes(['ppt/presentation.xml' => '<p:presentation/>']));

        $this->assertStringContainsString('vendor/laravel-file-viewer/mtx-decompressor/dist/index.js', $html);
        $this->assertStringContainsString('loadEmbeddedFonts(buffer)', $html);
        // Slide HTML built by PPTXjs is sanitized before insertion (PPTXjs patch 6).
        $this->assertStringContainsString('vendor/laravel-file-viewer/dompurify/dist/purify.min.js', $html);
        $this->assertStringContainsString('window.FileViewerSanitizeSlide = function', $html);
        $this->assertLessThan(strpos($html, 'PPTXjs/js/pptxjs.js'), strpos($html, 'window.FileViewerSanitizeSlide = function'));
        // Embedded fonts get private names so a deck cannot replace the viewer's interface fonts.
        $this->assertStringContainsString("'fv-embed-' + (aliasCount++)", $html);
        $this->assertStringContainsString('new FontFace(alias,', $html);
    }

    public function test_pptx_viewer_reads_notes_animations_and_hidden_slides(): void
    {
        $html = $this->render('deck.pptx', $this->zipBytes(['ppt/presentation.xml' => '<p:presentation/>']));

        $this->assertStringContainsString('function parseDeckModel(buffer)', $html);
        $this->assertStringContainsString('data-pptx="notes"', $html);
        $this->assertStringContainsString('data-pptx="grid"', $html);
        $this->assertStringContainsString('function playTransition(', $html);
    }

    public function test_google_fonts_are_off_unless_enabled(): void
    {
        $deck = $this->zipBytes(['ppt/presentation.xml' => '<p:presentation/>']);

        $this->assertStringContainsString('var GOOGLE_FONTS = false;', $this->render('a.pptx', $deck));

        config()->set('laravel-file-viewer.pptx.google_fonts', true);
        $this->assertStringContainsString('var GOOGLE_FONTS = true;', $this->render('b.pptx', $deck));
    }

    public function test_3d_viewer_wires_the_vendored_draco_decoder(): void
    {
        $model = (string) file_get_contents(dirname(__DIR__).'/Browser/fixtures/cube-draco.glb');
        $html = $this->render('cube-draco.glb', $model);

        $this->assertStringContainsString('var DRACO_ENABLED = true;', $html);
        // @json() escapes slashes, hence the backslashes in the expected value.
        $this->assertStringContainsString('extra-viewers\\/draco', $html);
        $this->assertStringContainsString('setDRACOLoader', $html);
        $this->assertStringContainsString('extra-viewers/three.min.js', $html);

        config()->set('laravel-file-viewer.model.draco', false);
        $this->assertStringContainsString('var DRACO_ENABLED = false;', $this->render('cube-draco.glb', $model));
    }

    public function test_archives_over_the_size_limit_are_not_downloaded(): void
    {
        config()->set('laravel-file-viewer.archive.max_size', 10);
        $html = $this->render('big.zip', $this->zipBytes(['a.txt' => str_repeat('x', 100)]));

        $this->assertMatchesRegularExpression('/var MAX_BYTES = 10;/', $html);
        $this->assertStringContainsString('This archive is too large to preview', $html);
    }

    public function test_json_gets_a_tree_view_and_other_text_does_not(): void
    {
        $this->assertStringContainsString('id="fv-json-pane"', $this->render('data.json', '{"a":1}'));
        $this->assertStringNotContainsString('id="fv-json-pane"', $this->render('notes.txt', 'hello'));
    }

    public function test_spreadsheets_render_in_an_isolated_sandbox(): void
    {
        $html = $this->render('book.xlsx', $this->zipBytes(['xl/workbook.xml' => '<workbook/>']));

        // Luckysheet inserts cell text as HTML: it must run in an opaque-origin sandbox.
        $this->assertStringContainsString('sandbox="allow-scripts"', $html);
        $this->assertStringNotContainsString('allow-same-origin', $html);
        $this->assertStringNotContainsString('<script src="http://localhost/vendor/laravel-file-viewer/luckysheet/luckysheet.umd.js"', $html);
        $this->assertStringContainsString('id="fv-xls-find"', $html);
    }

    public function test_viewer_shell_emits_frontend_events_to_same_origin_parents_only(): void
    {
        $js = file_get_contents(dirname(__DIR__, 2).'/resources/assets/file-viewer/viewer.js');

        $this->assertMatchesRegularExpression('/postMessage\(\{ type: MESSAGE_TYPE, event: name, detail[^}]*\}, window\.location\.origin\)/', $js);
        $this->assertStringContainsString('event.origin !== window.location.origin', $js);
        $this->assertStringContainsString("UI.emit('page-change'", $this->render());
    }

    public function test_embed_script_directive_and_api(): void
    {
        $html = Blade::render('@fileViewerScripts');
        $this->assertStringContainsString('vendor/laravel-file-viewer/file-viewer/embed.js', $html);

        $js = file_get_contents(dirname(__DIR__, 2).'/resources/assets/file-viewer/embed.js');
        foreach (['create(options)', 'open(source, options = {})', 'close() {', 'destroy() {', 'showModal()', 'this.frame.src = "about:blank"'] as $needle) {
            $this->assertStringContainsString($needle, $js);
        }
        // Only http(s) sources are loaded into the iframe.
        $this->assertStringContainsString('u.protocol === "https:" || u.protocol === "http:"', $js);
        // The build exposes window.FileViewer and nothing else.
        $this->assertDoesNotMatchRegularExpression('/^var /m', $js);
    }

    public function test_log_files_get_the_log_viewer_and_stay_plain_text(): void
    {
        $html = $this->render('laravel.log', "[2026-12-10 10:00:00] local.ERROR: <html><script>alert(1)</script>\n");

        $this->assertStringContainsString('id="fv-log-pane"', $html);
        $this->assertStringContainsString('window.FileViewerLog', $html);
        $this->assertStringContainsString('Text file', $html); // not "HTML file"
        $this->assertSame('text/plain', PreviewFile::resolveMimeType('text/html', 'laravel.log'));
    }

    public function test_xml_files_get_the_tree_view(): void
    {
        $html = $this->render('catalog.xml', '<?xml version="1.0"?><catalog><book id="1"/></catalog>');

        $this->assertStringContainsString('id="fv-json-pane"', $html);
        $this->assertStringContainsString('var IS_XML = true;', $html);
        $this->assertStringContainsString("parseFromString(text, 'application/xml')", $html);
        $this->assertStringNotContainsString('id="fv-log-pane"', $html);
    }

    public function test_spreadsheet_table_view_sorts_and_filters_as_text(): void
    {
        $html = $this->render('book.xlsx', 'PK');

        $this->assertStringContainsString('id="fv-xls-table"', $html);
        $this->assertStringContainsString('id="fv-xls-table-open"', $html);
        // Cell text is inserted as text in the parent page, never as HTML.
        $this->assertStringContainsString('td.textContent = text', $html);
        $this->assertStringNotContainsString('innerHTML', substr($html, strpos($html, 'Table view: sort and filter the parsed data')));
    }
}
