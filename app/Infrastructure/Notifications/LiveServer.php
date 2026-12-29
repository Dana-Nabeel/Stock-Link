<?php

namespace App\Infrastructure\Notifications;

use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Support\Facades\Broadcast;
use Pusher\Pusher;

/** Reverb as configured, or nothing where live delivery is off (`BROADCAST_CONNECTION` is not `reverb`). */
final readonly class LiveServer
{
    public static function isOn(): bool
    {
        return config('broadcasting.default') === 'reverb';
    }

    public static function client(): ?Pusher
    {
        $broadcaster = self::isOn() ? Broadcast::connection('reverb') : null;

        return $broadcaster instanceof PusherBroadcaster ? $broadcaster->getPusher() : null;
    }

    /** @return array{key: string, host: string, port: int, tls: bool}|null what a browser needs to connect; no secret */
    public static function address(): ?array
    {
        $connection = config('broadcasting.connections.reverb');
        $host = $connection['options']['host'] ?? null;
        if (! self::isOn() || ! is_string($host) || $host === '') {
            return null;
        }

        return [
            'key' => (string) $connection['key'],
            'host' => $host,
            'port' => (int) $connection['options']['port'],
            'tls' => (bool) $connection['options']['useTLS'],
        ];
    }

    /** The live server as a Content-Security-Policy source: `wss://host`, with its port unless it is the usual one. */
    public static function origin(): ?string
    {
        $address = self::address();
        if ($address === null) {
            return null;
        }
        ['host' => $host, 'port' => $port, 'tls' => $tls] = $address;

        return ($tls ? 'wss://' : 'ws://').$host.($port === ($tls ? 443 : 80) ? '' : ':'.$port);
    }
}
