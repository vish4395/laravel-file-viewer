<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Vish4395\LaravelFileViewer\Conversion\ConversionManager;
use Vish4395\LaravelFileViewer\Conversion\ConvertFileJob;
use Vish4395\LaravelFileViewer\Events\ConversionCompleted;
use Vish4395\LaravelFileViewer\Events\ConversionFailed;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Tests\TestCase;

/**
 * The converters run stand-in scripts that behave like soffice/ffmpeg (write the expected output and
 * record their arguments and environment). They check how the package runs programs, not the programs.
 */
class ConversionTest extends TestCase
{
    private string $bin;

    private string $work;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->bin = sys_get_temp_dir().'/lfv-bin-'.uniqid();
        $this->work = sys_get_temp_dir().'/lfv-work-'.uniqid();
        mkdir($this->bin);
        mkdir($this->work);

        // soffice stand-in: writes <outdir>/<input name>.pdf
        $this->script('soffice', <<<'SH'
#!/bin/sh
printf '%s\n' "$@" > "$HOME/../args-soffice.txt"
env > "$HOME/../env-soffice.txt"
grep -q 'DisableMacrosExecution' "$HOME/profile/user/registrymodifications.xcu" && grep -q 'BlockUntrustedRefererLinks' "$HOME/profile/user/registrymodifications.xcu" && echo profile-macros-off > "$HOME/../profile-check.txt"
out=""; prev=""; for a in "$@"; do [ "$prev" = "--outdir" ] && out="$a"; prev="$a"; last="$a"; done
name=$(basename "$last"); name="${name%.*}"
printf '%%PDF-1.4\n%%converted\n' > "$out/$name.pdf"
SH);
        // ffmpeg stand-in: writes its last argument
        $this->script('ffmpeg', <<<'SH'
#!/bin/sh
printf '%s\n' "$@" > "$HOME/../args-ffmpeg.txt"
for a in "$@"; do last="$a"; done
printf 'MP4DATA' > "$last"
SH);
        $this->script('failing', "#!/bin/sh\necho 'boom' >&2\nexit 3\n");
        $this->script('slow', "#!/bin/sh\nsleep 5\n");

        config([
            'laravel-file-viewer.conversion.enabled' => true,
            'laravel-file-viewer.conversion.binaries.libreoffice' => $this->bin.'/soffice',
            'laravel-file-viewer.conversion.binaries.ffmpeg' => $this->bin.'/ffmpeg',
            'laravel-file-viewer.conversion.binaries.imagemagick' => $this->bin.'/missing-magick',
            'laravel-file-viewer.conversion.work_directory' => $this->work,
            'laravel-file-viewer.conversion.timeout' => 2,
        ]);
        putenv('APP_SECRET_FOR_TEST=leak-me');
    }

    protected function tearDown(): void
    {
        putenv('APP_SECRET_FOR_TEST');
        exec('rm -rf '.escapeshellarg($this->bin).' '.escapeshellarg($this->work));
        parent::tearDown();
    }

    private function script(string $name, string $body): void
    {
        file_put_contents($this->bin.'/'.$name, $body);
        chmod($this->bin.'/'.$name, 0755);
    }

    private function workDirsLeft(): array
    {
        return glob($this->work.'/lfv-*') ?: [];
    }

    public function test_a_legacy_word_file_is_converted_to_pdf_and_previewed(): void
    {
        Event::fake([ConversionCompleted::class]);
        $this->putFile('docs/Old memo; rm -rf ~.doc', "\xD0\xCF\x11\xE0legacy");

        $data = LaravelFileViewer::disk('public')->file('docs/Old memo; rm -rf ~.doc')->render()->getData();

        $this->assertSame('pdf', $data['extension']);
        $this->assertSame('application/pdf', $data['type']);
        $this->assertStringContainsString('variant=converted', $data['fileUrl']);
        // Download still gives the original file.
        $this->assertStringNotContainsString('variant=', $data['downloadUrl']);
        Event::assertDispatched(ConversionCompleted::class, fn ($e) => $e->converter === 'libreoffice' && $e->outputExtension === 'pdf');

        $response = $this->get($data['fileUrl']);
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $this->body($response));

        // The file name never reached the command line, and the job ran in its own profile.
        $args = file_get_contents($this->work.'/args-soffice.txt');
        $this->assertStringNotContainsString('rm -rf', $args);
        $this->assertStringContainsString('--headless', $args);
        $this->assertStringContainsString('-env:UserInstallation=file://', $args);
        // The fresh profile disables macros and link updates.
        $this->assertStringContainsString('profile-macros-off', file_get_contents($this->work.'/profile-check.txt'));
        // The web server's environment is not passed on.
        $this->assertStringNotContainsString('leak-me', file_get_contents($this->work.'/env-soffice.txt'));
        $this->assertSame([], $this->workDirsLeft());
    }

    public function test_results_are_cached_and_keyed_on_the_file_version(): void
    {
        $this->putFile('a.doc', 'v1');
        LaravelFileViewer::disk('public')->file('a.doc')->render();
        unlink($this->work.'/args-soffice.txt');

        LaravelFileViewer::disk('public')->file('a.doc')->render();
        $this->assertFileDoesNotExist($this->work.'/args-soffice.txt', 'second render should use the cache');

        touch(Storage::disk('public')->path('a.doc'), time() + 60);
        LaravelFileViewer::disk('public')->file('a.doc')->render();
        $this->assertFileExists($this->work.'/args-soffice.txt', 'a changed file is converted again');
    }

    public function test_video_conversion_only_reads_local_files(): void
    {
        $this->putFile('clip.avi', 'RIFFxxxxAVI ');

        $data = LaravelFileViewer::disk('public')->file('clip.avi')->render()->getData();

        $this->assertSame('mp4', $data['extension']);
        $this->assertSame('video/mp4', $data['type']);
        $args = file('/'.ltrim($this->work, '/').'/args-ffmpeg.txt', FILE_IGNORE_NEW_LINES);
        $this->assertSame('file', $args[array_search('-protocol_whitelist', $args, true) + 1]);
        // The demuxer is forced and is the only one allowed: no hls/concat detection from content.
        $this->assertSame('avi', $args[array_search('-f', $args, true) + 1]);
        $this->assertSame('avi', $args[array_search('-format_whitelist', $args, true) + 1]);
        $this->assertLessThan(array_search('-i', $args, true), array_search('-f', $args, true));
        $this->assertContains('+faststart', $args);
    }

    public function test_failures_fall_back_to_the_normal_page_and_clean_up(): void
    {
        Event::fake([ConversionFailed::class]);
        config(['laravel-file-viewer.conversion.binaries.libreoffice' => $this->bin.'/failing']);
        $this->putFile('a.doc', 'x');

        $data = LaravelFileViewer::disk('public')->file('a.doc')->render()->getData();

        $this->assertSame('doc', $data['extension']);
        Event::assertDispatched(ConversionFailed::class, fn ($e) => str_contains($e->reason, 'exit 3') && str_contains($e->reason, 'boom'));
        $this->assertSame([], $this->workDirsLeft());
    }

    public function test_timeouts_stop_the_program(): void
    {
        Event::fake([ConversionFailed::class]);
        config(['laravel-file-viewer.conversion.binaries.libreoffice' => $this->bin.'/slow', 'laravel-file-viewer.conversion.timeout' => 1]);
        $this->putFile('a.doc', 'x');

        $started = microtime(true);
        LaravelFileViewer::disk('public')->file('a.doc')->render();

        $this->assertLessThan(4, microtime(true) - $started);
        Event::assertDispatched(ConversionFailed::class);
        $this->assertSame([], $this->workDirsLeft());
    }

    public function test_missing_programs_and_disabled_conversion_show_the_download_page(): void
    {
        $this->putFile('scan.tiff', "II*\0");
        $this->assertSame('laravel-file-viewer::previewFileOffice', LaravelFileViewer::disk('public')->file('scan.tiff')->render()->name());

        config(['laravel-file-viewer.conversion.enabled' => false]);
        $this->putFile('a.doc', 'x');
        $this->assertSame('doc', LaravelFileViewer::disk('public')->file('a.doc')->render()->getData()['extension']);
    }

    public function test_large_files_are_not_converted(): void
    {
        Event::fake([ConversionFailed::class]);
        config(['laravel-file-viewer.conversion.max_size' => 3]);
        $this->putFile('a.doc', 'too big');

        $this->assertSame('doc', LaravelFileViewer::disk('public')->file('a.doc')->render()->getData()['extension']);
        Event::assertDispatched(ConversionFailed::class, fn ($e) => str_contains($e->reason, 'max_size'));
    }

    public function test_converted_files_are_served_only_after_the_originals_gate(): void
    {
        $this->putFile('a.doc', 'x');
        $url = LaravelFileViewer::disk('public')->file('a.doc')->render()->getData()['fileUrl'];

        Gate::define('view-file', fn ($user = null) => false);
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);
        $this->get($url)->assertForbidden();

        config(['laravel-file-viewer.authorization.gate' => null]);
        Storage::disk('public')->delete('a.doc');
        $this->get($url)->assertNotFound();
    }

    public function test_queued_conversion_shows_a_preparing_page_and_dispatches_once(): void
    {
        Queue::fake();
        config(['cache.default' => 'array', 'laravel-file-viewer.conversion.queue' => true]);
        $this->putFile('a.doc', 'x');

        $view = LaravelFileViewer::disk('public')->file('a.doc')->render();
        LaravelFileViewer::disk('public')->file('a.doc')->render();

        $this->assertSame('laravel-file-viewer::previewFileConverting', $view->name());
        Queue::assertPushed(ConvertFileJob::class, 1);

        (new ConvertFileJob('public', 'a.doc'))->handle(app(ConversionManager::class));
        $this->assertSame('pdf', LaravelFileViewer::disk('public')->file('a.doc')->render()->getData()['extension']);
    }

    public function test_clear_cache_removes_old_conversions(): void
    {
        $this->putFile('a.doc', 'x');
        LaravelFileViewer::disk('public')->file('a.doc')->render();
        $this->assertNotEmpty(Storage::disk('local')->allFiles('laravel-file-viewer/cache/converted'));

        $this->artisan('file-viewer:clear-cache', ['--all' => true])->assertSuccessful();

        $this->assertEmpty(Storage::disk('local')->allFiles('laravel-file-viewer/cache/converted'));
    }
}
