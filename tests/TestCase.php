<?php

namespace Vish4395\LaravelFileViewer\Tests;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Orchestra\Testbench\TestCase as Orchestra;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Vish4395\LaravelFileViewer\LaravelFileViewerServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [LaravelFileViewerServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('app.url', 'http://localhost');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Independent of any APP_URL left in the Testbench skeleton (e.g. by composer serve).
        URL::forceRootUrl('http://localhost');
        URL::forceScheme('http');
        Storage::fake('public');
    }

    /**
     * Write a fixture to the fake public disk and return its path.
     */
    protected function putFile(string $path, string $contents): string
    {
        Storage::disk('public')->put($path, $contents);

        return $path;
    }

    /**
     * Body of a streamed or file response (TestResponse::streamedContent() only reads file
     * responses from Laravel 12 on).
     */
    protected function body(TestResponse $response): string
    {
        $base = $response->baseResponse;

        if ($base instanceof BinaryFileResponse) {
            ob_start();
            $base->sendContent();

            return (string) ob_get_clean();
        }

        return $response->streamedContent();
    }

    protected function zipBytes(array $entries): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'lfv');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();
        $bytes = file_get_contents($tmp);
        unlink($tmp);

        return $bytes;
    }

    protected function pdfBytes(): string
    {
        return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
    }

    protected function pngBytes(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    }
}
