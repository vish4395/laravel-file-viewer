<?php

namespace Vish4395\LaravelFileViewer\Remote;

/**
 * Default transport, on ext-curl. CURLOPT_RESOLVE pins the host to the checked address (TLS is still
 * verified against the host name), redirects and proxies are off, only http/https are allowed, and the
 * body is handed over in chunks as it arrives through curl_multi, so it is never buffered whole.
 */
final class CurlTransport implements RemoteTransport
{
    public function send(string $method, string $url, array $headers, array $target, int $timeout): ?RemoteResponse
    {
        if (! function_exists('curl_init')) {
            return null;
        }

        $state = new class
        {
            public int $status = 0;

            /** @var array<string, string> */
            public array $headers = [];

            public bool $headersDone = false;

            public string $buffer = '';
        };

        $ip = str_contains($target['ip'], ':') ? '['.$target['ip'].']' : $target['ip'];
        $resolveHost = trim($target['host'], '[]');
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name.': '.str_replace(["\r", "\n"], '', $value);
        }

        // Always request the canonical URL built by RemoteUrlGuard, never a caller-supplied string.
        $ch = curl_init($target['url']);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_NOBODY => $method === 'HEAD',
            CURLOPT_RESOLVE => [$resolveHost.':'.$target['port'].':'.$ip],
            // Metadata requests must finish quickly; body downloads are limited by the stall timeout below.
            CURLOPT_TIMEOUT => $method === 'HEAD' ? $timeout : 0,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_PROXY => '',
            CURLOPT_NOPROXY => '*',
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            // Long downloads are fine; a stalled one is not.
            CURLOPT_LOW_SPEED_LIMIT => 1,
            CURLOPT_LOW_SPEED_TIME => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use ($state): int {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                    $state->status = (int) $m[1];
                    $state->headers = [];
                    $state->headersDone = false;
                } elseif (trim($line) === '') {
                    // 1xx responses are followed by the real one.
                    $state->headersDone = $state->status >= 200;
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $state->headers[strtolower(trim($name))] = trim($value);
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, string $data) use ($state): int {
                $state->buffer .= $data;

                return strlen($data);
            },
        ]);

        $mh = curl_multi_init();
        curl_multi_add_handle($mh, $ch);
        $running = 0;

        $pump = function () use ($mh, &$running): bool {
            $code = curl_multi_exec($mh, $running);
            if ($code !== CURLM_OK) {
                return false;
            }
            if ($running) {
                curl_multi_select($mh, 1.0);
            }

            return true;
        };

        $deadline = microtime(true) + $timeout;
        do {
            $ok = $pump();
        } while ($ok && $running && ! $state->headersDone && microtime(true) < $deadline);

        $close = function () use ($mh, $ch): void {
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            curl_multi_close($mh);
        };

        if (! $state->headersDone && ($state->status < 200 || curl_errno($ch))) {
            $close();

            return null;
        }

        // Defence in depth: refuse the response if the connection went anywhere but the checked address.
        $connected = (string) curl_getinfo($ch, CURLINFO_PRIMARY_IP);
        if ($connected !== '' && inet_pton($connected) !== inet_pton($target['ip'])) {
            $close();

            return null;
        }

        // Hands over whatever cURL has written so far (the write callback fills $state->buffer).
        $take = function () use ($state): string {
            $chunk = $state->buffer;
            $state->buffer = '';

            return $chunk;
        };

        return new RemoteResponse($state->status, $state->headers, function () use ($take, $pump, &$running, $close) {
            try {
                while (true) {
                    $chunk = $take();
                    if ($chunk !== '') {
                        yield $chunk;
                    }
                    if (! $running) {
                        $rest = $take();
                        if ($rest !== '') {
                            yield $rest;
                        }
                        break;
                    }
                    if (! $pump()) {
                        break;
                    }
                }
            } finally {
                $close(); // also runs when the consumer stops early (size limit, client gone)
            }
        });
    }
}
