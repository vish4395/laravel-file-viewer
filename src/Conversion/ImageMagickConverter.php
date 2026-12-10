<?php

namespace Vish4395\LaravelFileViewer\Conversion;

use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Image formats browsers do not show (TIFF, HEIC, PSD, TGA) → PNG, first frame/layer only, with
 * ImageMagick resource limits. The input format is forced from the extension (e.g. "tiff:input"), so
 * ImageMagick never guesses a risky coder (MSL, MVG, URL…) from the file's content.
 */
class ImageMagickConverter extends ProcessConverter
{
    /** Extension → ImageMagick coder. */
    private const CODERS = ['tif' => 'tiff', 'tiff' => 'tiff', 'heic' => 'heic', 'heif' => 'heic', 'psd' => 'psd', 'tga' => 'tga'];

    protected array $extensions = ['tif', 'tiff', 'heic', 'heif', 'psd', 'tga'];

    public function name(): string
    {
        return 'imagemagick';
    }

    protected function binaryKey(): string
    {
        return 'imagemagick';
    }

    protected function defaultBinary(): string
    {
        return 'magick';
    }

    public function outputExtension(PreviewFile $file): string
    {
        return 'png';
    }

    public function convert(string $input, string $workDir, PreviewFile $file): string
    {
        $coder = self::CODERS[$file->extension] ?? null;
        if ($coder === null) {
            throw new \RuntimeException('Unsupported image type.');
        }

        $output = $workDir.'/output.png';
        $this->run([
            '-limit', 'memory', '256MiB', '-limit', 'map', '512MiB', '-limit', 'disk', '1GiB',
            '-limit', 'width', '16KP', '-limit', 'height', '16KP', '-limit', 'time', '60',
            $coder.':'.$input.'[0]', '-auto-orient', '-strip', 'png:'.$output,
        ], $workDir);

        if (! is_file($output)) {
            throw new \RuntimeException('imagemagick produced no output.');
        }

        return $output;
    }
}
