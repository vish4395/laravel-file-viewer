<?php

namespace Vish4395\LaravelFileViewer\Conversion;

use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Video the browser cannot play → MP4 (H.264/AAC, fast start); audio → MP3. FFmpeg may only read
 * local files (-protocol_whitelist file), so a crafted playlist cannot make it fetch URLs.
 * FFmpeg (LGPL/GPL depending on the build) is installed separately; it is not bundled.
 */
class FfmpegConverter extends ProcessConverter
{
    /** @var list<string> */
    public const AUDIO = ['wma', 'amr', 'ape', 'ra', 'ac3', 'aif', 'aiff'];

    protected array $extensions = ['avi', 'mkv', 'wmv', 'flv', 'mpg', 'mpeg', 'm2ts', 'mts', 'ts', '3gp', 'vob', 'asf', 'wma', 'amr', 'ape', 'ra', 'ac3', 'aif', 'aiff'];

    public function name(): string
    {
        return 'ffmpeg';
    }

    protected function binaryKey(): string
    {
        return 'ffmpeg';
    }

    protected function defaultBinary(): string
    {
        return 'ffmpeg';
    }

    public function outputExtension(PreviewFile $file): string
    {
        return in_array($file->extension, self::AUDIO, true) ? 'mp3' : 'mp4';
    }

    public function convert(string $input, string $workDir, PreviewFile $file): string
    {
        $audio = $this->outputExtension($file) === 'mp3';
        $output = $workDir.'/output.'.($audio ? 'mp3' : 'mp4');

        $args = ['-nostdin', '-hide_banner', '-loglevel', 'error', '-protocol_whitelist', 'file', '-y', '-i', $input];
        $args = array_merge($args, $audio
            ? ['-vn', '-c:a', 'libmp3lame', '-b:a', '192k']
            : ['-map', '0:v:0?', '-map', '0:a:0?', '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-pix_fmt', 'yuv420p',
                '-vf', 'scale=trunc(iw/2)*2:trunc(ih/2)*2', '-movflags', '+faststart', '-c:a', 'aac', '-b:a', '128k']);
        $args[] = $output;

        $this->run($args, $workDir);

        if (! is_file($output)) {
            throw new \RuntimeException('ffmpeg produced no output.');
        }

        return $output;
    }

    /** First frame after one second as PNG, for thumbnails. */
    public function poster(string $input, string $workDir): string
    {
        $output = $workDir.'/poster.png';
        $this->run(['-nostdin', '-hide_banner', '-loglevel', 'error', '-protocol_whitelist', 'file', '-y', '-ss', '1', '-i', $input, '-frames:v', '1', $output], $workDir);
        if (! is_file($output)) {
            // Very short clips: take the first frame.
            $this->run(['-nostdin', '-hide_banner', '-loglevel', 'error', '-protocol_whitelist', 'file', '-y', '-i', $input, '-frames:v', '1', $output], $workDir);
        }

        return $output;
    }
}
