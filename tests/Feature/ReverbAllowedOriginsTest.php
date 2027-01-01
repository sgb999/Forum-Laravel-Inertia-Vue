<?php

use Laravel\Reverb\Application;
use Laravel\Reverb\Connection;
use Laravel\Reverb\Contracts\WebSocketConnection;
use Laravel\Reverb\Protocols\Pusher\Contracts\ChannelManager;
use Laravel\Reverb\Protocols\Pusher\EventHandler;
use Laravel\Reverb\Protocols\Pusher\Server;
use Symfony\Component\Process\Process;

/**
 * Load config/reverb.php in an isolated PHP process with the given env overrides.
 *
 * @param  array<string, string|false>  $env
 * @return array<int, string>
 */
function loadReverbAllowedOrigins(array $env): array
{
    $code = sprintf(
        'require %s; $config = require %s; echo json_encode($config["apps"]["apps"][0]["allowed_origins"]);',
        var_export(base_path('vendor/autoload.php'), true),
        var_export(config_path('reverb.php'), true),
    );

    $process = new Process([PHP_BINARY, '-r', $code], base_path(), array_merge([
        'REVERB_ALLOWED_ORIGINS' => false,
        'APP_URL' => false,
    ], $env));
    $process->mustRun();

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

test('allowed_origins falls back to the APP_URL host and never contains a wildcard', function () {
    $origins = loadReverbAllowedOrigins(['APP_URL' => 'https://forum.example.com:8443/sub']);

    expect($origins)->toBe(['forum.example.com'])
        ->and($origins)->not->toContain('*');
});

test('blank or whitespace-only REVERB_ALLOWED_ORIGINS falls back to the APP_URL host', function () {
    $origins = loadReverbAllowedOrigins([
        'APP_URL' => 'http://localhost:8000',
        'REVERB_ALLOWED_ORIGINS' => '  , ,  ',
    ]);

    expect($origins)->toBe(['localhost']);
});

test('REVERB_ALLOWED_ORIGINS parses comma-separated hostnames, trims spaces, and drops empty entries', function () {
    $origins = loadReverbAllowedOrigins([
        'APP_URL' => 'https://ignored.example.com',
        'REVERB_ALLOWED_ORIGINS' => ' forum.example.com , , staging.forum.example.com , ',
    ]);

    expect($origins)->toBe(['forum.example.com', 'staging.forum.example.com']);
});

test('missing APP_URL host with unset REVERB_ALLOWED_ORIGINS returns an empty list', function () {
    $origins = loadReverbAllowedOrigins(['APP_URL' => '']);

    expect($origins)->toBe([]);
});

test('Reverb server accepts a connection whose Origin host matches allowed_origins', function () {
    $allowedOrigins = loadReverbAllowedOrigins(['APP_URL' => 'https://forum.example.com:8443']);
    $app = new Application('id', 'key', 'secret', 60, 30, $allowedOrigins, 10_000);

    $socket = Mockery::mock(WebSocketConnection::class);
    $socket->shouldReceive('id')->andReturn('conn-1');
    $socket->shouldReceive('send')->never();
    $connection = new Connection($socket, $app, 'https://forum.example.com:8443');

    $handler = Mockery::mock(EventHandler::class);
    $handler->shouldReceive('handle')
        ->once()
        ->with($connection, 'pusher:connection_established');

    $server = app()->make(Server::class, [
        'channels' => Mockery::mock(ChannelManager::class),
        'handler' => $handler,
    ]);
    $server->open($connection);
});

test('Reverb server rejects a connection whose Origin host is not in allowed_origins', function () {
    $allowedOrigins = loadReverbAllowedOrigins(['APP_URL' => 'https://forum.example.com']);
    $app = new Application('id', 'key', 'secret', 60, 30, $allowedOrigins, 10_000);

    $socket = Mockery::mock(WebSocketConnection::class);
    $socket->shouldReceive('id')->andReturn('conn-2');
    $socket->shouldReceive('close')->once();
    $socket->shouldReceive('send')
        ->once()
        ->withArgs(function (string $payload): bool {
            $decoded = json_decode($payload, true);
            $data = json_decode($decoded['data'] ?? '', true);

            return ($decoded['event'] ?? null) === 'pusher:error'
                && ($data['code'] ?? null) === 4009;
        });
    $connection = new Connection($socket, $app, 'https://evil.example.com');

    $handler = Mockery::mock(EventHandler::class);
    $handler->shouldReceive('handle')->never();

    $server = app()->make(Server::class, [
        'channels' => Mockery::mock(ChannelManager::class),
        'handler' => $handler,
    ]);
    $server->open($connection);
});
