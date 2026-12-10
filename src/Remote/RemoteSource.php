<?php

namespace Vish4395\LaravelFileViewer\Remote;

use Symfony\Component\HttpFoundation\StreamedResponse;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Security\RemoteUrlGuard;

/**
 * Fetches files from remote URLs for the viewer, through RemoteUrlGuard. Redirects are followed
 * by hand so every hop is checked again; each request goes to the checked address (see
 * RemoteTransport); the body is relayed in chunks and cut off at remote.max_size, so a remote file
 * is never held in PHP memory.
 */
class RemoteSource
{
    public function __construct(
        private readonly RemoteUrlGuard $guard,
        private readonly RemoteTransport $transport,
    ) {}

    /**
     * Type, size and date of a remote file, from a HEAD request (or a one-byte GET when HEAD is refused).
     *
     * @return array{url: string, type: ?string, size: int, lastModified: ?int}|null
     */
    public function inspect(string $url): ?array
    {
        $result = $this->request('HEAD', $url);
        if ($result === null || in_array($result[0]->status, [403, 405, 501], true)) {
            $result = $this->request('GET', $url, ['Range' => 'bytes=0-0']);
        }
        if ($result === null || $result[0]->status >= 400) {
            return null;
        }

        [$res, $finalUrl] = $result;
        $this->drain($res, 1024); // HEAD has no body, the ranged GET one byte; never read more than a little

        $size = (int) $res->header('Content-Length');
        if (preg_match('#/(\d+)\s*$#', $res->header('Content-Range'), $m)) {
            $size = (int) $m[1];
        }
        $modified = $res->header('Last-Modified');

        return [
            'url' => $finalUrl,
            'type' => $res->header('Content-Type') ?: null,
            'size' => $size,
            'lastModified' => $modified !== '' && ($t = strtotime($modified)) ? $t : null,
        ];
    }

    /**
     * Relays a remote file to the browser. A client Range header is passed on, so video seeking
     * works when the remote server supports ranges.
     *
     * @param  array<string, string>  $headers  Headers to send (type, disposition, security headers).
     */
    public function stream(string $url, ?string $range, array $headers): ?StreamedResponse
    {
        $result = $this->request('GET', $url, $range ? ['Range' => $range] : []);
        if ($result === null) {
            return null;
        }

        [$res] = $result;
        if ($res->status >= 400 && $res->status !== 416) {
            return null;
        }

        $max = (int) config('laravel-file-viewer.remote.max_size', 50 * 1024 * 1024);
        $length = $res->header('Content-Length');
        if ($max > 0 && $length !== '' && (int) $length > $max) {
            return null;
        }

        $status = in_array($res->status, [206, 416], true) ? $res->status : 200;
        foreach (['Content-Length', 'Content-Range', 'Accept-Ranges', 'ETag', 'Last-Modified'] as $name) {
            if ($res->header($name) !== '') {
                $headers[$name] = $res->header($name);
            }
        }

        return new StreamedResponse(function () use ($res, $max) {
            $sent = 0;
            foreach ($res->chunks() as $chunk) {
                $sent += strlen($chunk);
                if ($max > 0 && $sent > $max) {
                    break; // no or wrong Content-Length: stop at the limit
                }
                echo $chunk;
                flush();
            }
        }, $status, $headers);
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{RemoteResponse, string}|null The response and the URL it came from.
     */
    private function request(string $method, string $url, array $headers = []): ?array
    {
        $hops = max(0, (int) config('laravel-file-viewer.remote.max_redirects', 3));
        $timeout = max(1, (int) config('laravel-file-viewer.remote.timeout', 15));

        for ($i = 0; $i <= $hops; $i++) {
            $target = $this->guard->check($url);
            if ($target === null) {
                return null;
            }

            // The caller authorized the first URL; every redirect target is authorized too, on the
            // canonical form that is about to be fetched.
            if ($i > 0) {
                LaravelFileViewer::authorize(LaravelFileViewer::REMOTE, $target['url'], 'redirect');
            }

            try {
                $response = $this->transport->send($method, $target['url'], $headers + ['User-Agent' => 'laravel-file-viewer'], $target, $timeout);
            } catch (\Throwable) {
                return null;
            }

            if ($response === null) {
                return null;
            }

            if (! in_array($response->status, [301, 302, 303, 307, 308], true)) {
                return [$response, $target['url']];
            }

            $this->drain($response, 8192);

            $location = $response->header('Location');
            if ($location === '') {
                return null;
            }
            $url = $this->absolute($location, $target['url']);
        }

        return null; // too many redirects
    }

    /** Reads and discards at most $limit bytes, then closes the connection. */
    private function drain(RemoteResponse $response, int $limit): void
    {
        $chunks = $response->chunks();
        $read = 0;
        foreach ($chunks as $chunk) {
            $read += strlen($chunk);
            if ($read >= $limit) {
                break;
            }
        }
        unset($chunks); // destroying the generator runs its cleanup (closes the cURL handle)
    }

    private function absolute(string $location, string $base): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $b = parse_url($base);
        $origin = $b['scheme'].'://'.$b['host'].(isset($b['port']) ? ':'.$b['port'] : '');
        if (str_starts_with($location, '//')) {
            return $b['scheme'].':'.$location;
        }
        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }
        $dir = isset($b['path']) ? preg_replace('#/[^/]*$#', '/', $b['path']) : '/';

        return $origin.$dir.$location;
    }
}
