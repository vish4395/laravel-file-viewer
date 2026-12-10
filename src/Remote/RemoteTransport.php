<?php

namespace Vish4395\LaravelFileViewer\Remote;

/**
 * Performs one HTTP request to an address that RemoteUrlGuard has checked. Implementations must
 * connect to $target['ip'] (never re-resolve the host), must not follow redirects and must not
 * use a proxy. Bind your own in the container to replace the default cURL transport.
 */
interface RemoteTransport
{
    /**
     * @param  array<string, string>  $headers
     * @param  array{url: string, host: string, port: int, ip: string}  $target
     */
    public function send(string $method, string $url, array $headers, array $target, int $timeout): ?RemoteResponse;
}
