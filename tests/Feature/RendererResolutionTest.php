<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Tests\TestCase;

class RendererResolutionTest extends TestCase
{
    public static function files(): array
    {
        $ooxml = fn (string $part) => ['[Content_Types].xml' => '<Types/>', $part => '<x/>'];

        return [
            'pdf' => ['report.pdf', 'pdf', 'previewFilePdf'],
            'png' => ['photo.png', 'png', 'previewFileImage'],
            'svg' => ['logo.svg', 'svg', 'previewFileImage'],
            'tiff (no browser support)' => ['scan.tiff', "II*\0\x08\0\0\0\0\0\0\0", 'previewFileOffice'],
            'csv' => ['data.csv', "a,b\n1,2\n", 'previewFileCsv'],
            'json' => ['data.json', '{"a":1}', 'previewFileText'],
            'php' => ['script.php', "<?php echo 1;\n", 'previewFileText'],
            'markdown' => ['README.md', "# Title\n", 'previewFileText'],
            'glb' => ['scene.glb', 'glTF'.str_repeat("\0", 16), 'previewFile3d'],
            'stl' => ['part.stl', "solid x\nendsolid x\n", 'previewFile3d'],
            'obj' => ['mesh.obj', "v 0 0 0\n", 'previewFile3d'],
            'eml' => ['mail.eml', "From: a@example.com\r\nSubject: Hi\r\n\r\nBody", 'previewFileEmail'],
            'msg' => ['mail.msg', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", 'previewFileEmail'],
            'epub' => ['book.epub', 'PK', 'previewFileEpub'],
            'ipynb' => ['notebook.ipynb', '{"nbformat":4,"nbformat_minor":5,"metadata":{},"cells":[{"cell_type":"markdown","metadata":{},"source":["# Title"]},{"cell_type":"code","metadata":{},"execution_count":1,"source":["print(1)"],"outputs":[{"output_type":"stream","name":"stdout","text":["1\\n"]}]}]}', 'previewFileNotebook'],
            'geojson' => ['places.geojson', '{"type":"FeatureCollection","features":[]}', 'previewFileMap'],
            'gpx' => ['run.gpx', '<?xml version="1.0"?><gpx/>', 'previewFileMap'],
            'kml' => ['route.kml', '<?xml version="1.0"?><kml/>', 'previewFileMap'],
            'log' => ['laravel.log', "[2026-12-10 10:00:00] local.ERROR: <b>boom</b>\n", 'previewFileText'],
            'xml' => ['feed.xml', '<?xml version="1.0"?><feed/>', 'previewFileText'],
            'rss' => ['news.rss', '<?xml version="1.0"?><rss/>', 'previewFileText'],
            'yaml' => ['config.yml', "a: 1\n", 'previewFileText'],
            'txt' => ['notes.txt', 'hello', 'previewFileText'],
            'docx' => ['letter.docx', ['zip' => $ooxml('word/document.xml')], 'previewFileDocxjs'],
            'xlsx' => ['sheet.xlsx', ['zip' => $ooxml('xl/workbook.xml')], 'previewFileExcel'],
            'pptx' => ['deck.pptx', ['zip' => $ooxml('ppt/presentation.xml')], 'previewFilePptx'],
            'odt' => ['doc.odt', ['zip' => ['mimetype' => 'application/vnd.oasis.opendocument.text']], 'previewFileOdf'],
            'ods' => ['sheet.ods', ['zip' => ['mimetype' => 'application/vnd.oasis.opendocument.spreadsheet']], 'previewFileOdf'],
            'odp' => ['deck.odp', ['zip' => ['mimetype' => 'application/vnd.oasis.opendocument.presentation']], 'previewFileOdf'],
            'zip' => ['bundle.zip', ['zip' => ['a/b.txt' => 'x']], 'previewFileArchive'],
            'zip without extension' => ['backup', ['zip' => ['a.txt' => 'x']], 'previewFileArchive'],
            'legacy doc' => ['old.doc', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 504), 'previewFileOffice'],
            'legacy xls' => ['old.xls', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 504), 'previewFileOffice'],
            'legacy ppt' => ['old.ppt', "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\0", 504), 'previewFileOffice'],
            'rar' => ['files.rar', "Rar!\x1A\x07\x00".str_repeat("\0", 32), 'previewFileOffice'],
            'mp3' => ['song.mp3', 'ID3'.str_repeat("\0", 64), 'previewFileAudio'],
            'mp4' => ['clip.mp4', "\0\0\0\x18ftypmp42\0\0\0\0mp42isom".str_repeat("\0", 32), 'previewFileVideo'],
            'unknown binary' => ['blob.bin', random_bytes(64), 'previewFileOffice'],
        ];
    }

    #[DataProvider('files')]
    public function test_each_type_is_routed_to_the_right_view_and_renders(string $path, string|array $contents, string $view): void
    {
        $contents = match (true) {
            $contents === 'pdf' => $this->pdfBytes(),
            $contents === 'png' => $this->pngBytes(),
            $contents === 'svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"/>',
            is_array($contents) => $this->zipBytes($contents['zip']),
            default => $contents,
        };

        $this->putFile($path, $contents);

        $result = LaravelFileViewer::show(basename($path), $path, 'https://cdn.example.com/'.$path, 'public');

        $this->assertSame('laravel-file-viewer::'.$view, $result->name());

        $html = $result->render();
        $this->assertStringContainsString(e(basename($path)), $html);
    }

    public function test_odf_frame_receives_the_document_type(): void
    {
        $this->putFile('sheet.ods', $this->zipBytes(['mimetype' => 'application/vnd.oasis.opendocument.spreadsheet']));

        $html = LaravelFileViewer::show('sheet.ods', 'sheet.ods', null, 'public')->render();

        $this->assertStringContainsString('type=ods', $html);
    }

    public function test_google_fallback_is_opt_in(): void
    {
        $this->putFile('blob.bin', random_bytes(32));

        $this->assertSame('laravel-file-viewer::previewFileOffice', LaravelFileViewer::show('blob.bin', 'blob.bin')->name());

        config()->set('laravel-file-viewer.google_viewer_fallback', true);

        $view = LaravelFileViewer::show('blob.bin', 'blob.bin');
        $this->assertSame('laravel-file-viewer::previewFileGoogle', $view->name());
        $this->assertStringContainsString('https://docs.google.com/viewer?url=', $view->render());
    }

    public function test_text_viewer_uses_the_file_extension_not_the_url(): void
    {
        $this->putFile('app/script.php', "<?php echo 1;\n");

        $html = LaravelFileViewer::show('script.php', 'app/script.php')->render();

        $this->assertStringContainsString('var ext       = "php"', $html);
        $this->assertStringContainsString('data-autoloader-path="http://localhost/vendor/laravel-file-viewer/prism/components"', $html);
    }

    public function test_unknown_code_theme_falls_back_to_the_default(): void
    {
        config()->set('laravel-file-viewer.code_theme', '../../evil');
        $this->putFile('a.txt', 'x');

        $html = LaravelFileViewer::show('a.txt', 'a.txt')->render();

        $this->assertStringNotContainsString('evil', $html);
        $this->assertStringContainsString('data-code-theme="auto"', $html);
        $this->assertStringContainsString('themes/prism.min.css', $html);
    }
}
