<?php

namespace Vish4395\LaravelFileViewer\Remote;

/**
 * Status and headers of a remote response, with its body as a stream of chunks read on demand.
 */
final class RemoteResponse
{
    /**
     * @param  array<string, string>  $headers  Lower-case names.
     * @param  \Closure(): iterable<string>  $body
     */
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        private readonly \Closure $body,
    ) {}

    public function header(string $name): string
    {
        return $this->headers[strtolower($name)] ?? '';
    }

    /** @return iterable<string> */
    public function chunks(): iterable
    {
        return ($this->body)();
    }
}
