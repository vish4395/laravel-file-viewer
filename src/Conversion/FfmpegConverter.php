<?php

namespace Vish4395\LaravelFileViewer\Conversion;

use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Video the browser cannot play → MP4 (H.264/AAC, fast start); audio → MP3. FFmpeg may only open
 * local files (-protocol_whitelist file) with the one demuxer the extension implies (-f and
 * -format_whitelist), so a crafted file cannot act as a playlist that fetches URLs or other files.
 * FFmpeg (LGPL/GPL depending on the build) is installed separately; it is not bundled.
 */
class FfmpegConverter extends ProcessConverter
{
    /** @var list<string> */
    public const AUDIO = ['wma', 'amr', 'ape', 'ra', 'ac3', 'aif', 'aiff'];

    protected array $extensions = ['avi', 'mkv', 'wmv', 'flv', 'mpg', 'mpeg', 'm2ts', 'mts', 'ts', '3gp', 'vob', 'asf', 'wma', 'amr', 'ape', 'ra', 'ac3', 'aif', 'aiff'];

    /**
     * Extension → the only demuxer FFmpeg may use. Forcing it (and whitelisting just it) stops FFmpeg
     * from detecting playlist-like formats (hls, concat, subfile…) in a crafted file, which could make it
     * read other local files.
     */
    public const DEMUXERS = [
        'avi' => 'avi', 'mkv' => 'matroska', 'webm' => 'matroska', 'wmv' => 'asf', 'asf' => 'asf', 'wma' => 'asf',
        'flv' => 'flv', 'mpg' => 'mpeg', 'mpeg' => 'mpeg', 'vob' => 'mpeg', 'm2ts' => 'mpegts', 'mts' => 'mpegts',
        'ts' => 'mpegts', '3gp' => 'mov', 'mov' => 'mov', 'mp4' => 'mov', 'm4v' => 'mov', 'ogv' => 'ogg',
        'amr' => 'amr', 'ape' => 'ape', 'ra' => 'rm', 'ac3' => 'ac3', 'aif' => 'aiff', 'aiff' => 'aiff',
    ];

    /** @return list<string> Input options: local file only, one forced demuxer. */
    public static function inputOptions(string $extension): array
    {
        $demuxer = self::DEMUXERS[$extension] ?? null;
        if ($demuxer === null) {
            throw new \RuntimeException('No safe demuxer for .'.$extension);
        }

        return ['-protocol_whitelist', 'file', '-format_whitelist', $demuxer, '-f', $demuxer];
    }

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

        $args = array_merge(['-nostdin', '-hide_banner', '-loglevel', 'error', '-y'], self::inputOptions($file->extension), ['-i', $input]);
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
    public function poster(string $input, string $workDir, string $extension): string
    {
        $output = $workDir.'/poster.png';
        $in = self::inputOptions($extension);
        $this->run(array_merge(['-nostdin', '-hide_banner', '-loglevel', 'error', '-y', '-ss', '1'], $in, ['-i', $input, '-frames:v', '1', $output]), $workDir);
        if (! is_file($output)) {
            // Very short clips: take the first frame.
            $this->run(array_merge(['-nostdin', '-hide_banner', '-loglevel', 'error', '-y'], $in, ['-i', $input, '-frames:v', '1', $output]), $workDir);
        }

        return $output;
    }
}
