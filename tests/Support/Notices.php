<?php

namespace Tests\Support;

use DateTimeInterface;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Story 9 helpers: stored notifications, written with the query builder, and a Reverb whose HTTP API is replaced by
 * recorded answers, so a test reads exactly what the application sends to it.
 */
final class Notices
{
    public const string BASE = '/api/notifications';

    public const string CHANNEL = '/api/broadcasting/auth';

    public const string SOCKET = '1234.5678';

    /**
     * One stored notification; returns its id.
     *
     * @param  array<string, mixed>  $data
     */
    public static function stored(int $userId, string $type = 'order.submitted', array $data = ['reference' => 'SL-20261228-000001', 'order_id' => 7],
        ?DateTimeInterface $at = null, bool $read = false, ?string $id = null): string
    {
        $id ??= (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $id, 'type' => $type, 'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => $userId,
            'data' => json_encode($data), 'read_at' => $read ? ($at ?? now()) : null,
            'created_at' => $at ?? now(), 'updated_at' => $at ?? now(),
        ]);

        return $id;
    }

    /** The user's list, details or count in the given language. */
    public static function get(string $session, string $path = '', string $language = 'en'): TestResponse
    {
        Accounts::forgetRequest();

        return test()->withCredentials()->withCookie(config('session.cookie'), $session)
            ->getJson(self::BASE.$path, ['Accept-Language' => $language] + Accounts::SPA);
    }

    public static function read(?string $session, string $id): TestResponse
    {
        return Reviews::post($session, self::BASE."/{$id}/read");
    }

    /** Asks to listen on a channel, as the browser does when its socket opens. */
    public static function listen(?string $session, mixed $channel, mixed $socket = self::SOCKET): TestResponse
    {
        return Reviews::post($session, self::CHANNEL, ['channel_name' => $channel, 'socket_id' => $socket]);
    }

    /** @return list<array<string, mixed>> every notification row, to prove "nothing changes" */
    public static function snapshot(): array
    {
        return DB::table('notifications')->orderBy('id')->get()->map(fn (object $row) => (array) $row)->all();
    }

    /**
     * Turns live delivery on, with these answers from Reverb (by default it accepts every call).
     *
     * @param  list<mixed>|null  $answers
     */
    public static function reverb(?array $answers = null): ReverbCalls
    {
        $calls = new ReverbCalls;
        $stack = HandlerStack::create(new MockHandler($answers ?? array_map(fn () => new Response(200, [], '{}'), range(1, 20))));
        $stack->push(Middleware::history($calls->history));
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb' => [
                'driver' => 'reverb', 'key' => 'live-key', 'secret' => $calls->signingKey, 'app_id' => 'live-app',
                'options' => ['host' => 'live.stocklink.test', 'port' => 443, 'scheme' => 'https', 'useTLS' => true],
                'client_options' => ['handler' => $stack],
            ],
        ]);
        Broadcast::purge('reverb');

        return $calls;
    }
}
