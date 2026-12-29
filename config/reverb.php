<?php

// Laravel Reverb, the WebSocket server of live notifications (ADR-0005, Story 9 threat model).
return [

    'default' => 'reverb',

    'servers' => [

        'reverb' => [
            // Reverb listens on this machine only; NGINX proxies the public secure WebSocket host to it.
            'host' => env('REVERB_SERVER_HOST', '127.0.0.1'),
            'port' => env('REVERB_SERVER_PORT', 8080),
            'path' => '',
            'hostname' => env('REVERB_HOST'),
            'options' => [
                'tls' => [],
            ],
            // A 500-character rejection reason grows to several bytes a character once it is escaped twice as JSON.
            'max_request_size' => 30_000,
            'scaling' => [
                'enabled' => false,
            ],
            'pulse_ingest_interval' => 15,
            'telescope_ingest_interval' => 15,
        ],

    ],

    'apps' => [

        'provider' => 'config',

        'apps' => [
            [
                'key' => env('REVERB_APP_KEY'),
                'secret' => env('REVERB_APP_SECRET'),
                'app_id' => env('REVERB_APP_ID'),
                'options' => [
                    'host' => env('REVERB_HOST'),
                    'port' => env('REVERB_PORT', 443),
                    'scheme' => env('REVERB_SCHEME', 'https'),
                    'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
                ],
                // Only pages of this application may open a connection.
                'allowed_origins' => [parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)],
                'ping_interval' => 60,
                'activity_timeout' => 30,
                // Above about 1,000 connections Reverb needs the ext-uv extension (ADR-0005).
                'max_connections' => (int) env('REVERB_APP_MAX_CONNECTIONS', 1000),
                'max_message_size' => 10_000,
                'max_channels_per_connection' => 5,
                // Browsers only listen: a client event could reach another tab as a false notification.
                'accept_client_events_from' => 'none',
                'rate_limiting' => [
                    'enabled' => true,
                    'max_attempts' => 60,
                    'decay_seconds' => 60,
                    'terminate_on_limit' => true,
                ],
            ],
        ],

    ],

];
