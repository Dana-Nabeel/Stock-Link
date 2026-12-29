<?php

namespace Tests\Support;

use Psr\Http\Message\RequestInterface;

/** What the application sent to Reverb's HTTP API in one test (Story 9). */
final class ReverbCalls
{
    /** @var list<array{request: RequestInterface}> */
    public array $history = [];

    /** Signs channel authorizations; made at run time, so no key sits in the repository. */
    public readonly string $signingKey;

    public function __construct()
    {
        $this->signingKey = bin2hex(random_bytes(16));
    }

    /** @return list<string> "METHOD path" of every call */
    public function paths(): array
    {
        return array_map(fn (array $call) => $call['request']->getMethod().' '.$call['request']->getUri()->getPath(), $this->history);
    }

    /** @return list<array{channels: list<string>, name: string, data: array<string, mixed>}> every event sent to a channel */
    public function events(): array
    {
        return array_map(function (array $call) {
            $body = json_decode((string) $call['request']->getBody(), true);

            return ['channels' => $body['channels'] ?? [$body['channel']], 'name' => $body['name'], 'data' => json_decode($body['data'], true)];
        }, $this->history);
    }
}
