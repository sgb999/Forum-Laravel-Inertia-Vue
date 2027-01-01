<?php

use Laravel\Mcp\Server\Registrar;

test('Boost is served over HTTP only in local with the flag on', function (string $environment, bool $flag, bool $served) {
    app()->detectEnvironment(fn () => $environment);
    config(['boost.http' => $flag]);

    require base_path('routes/ai.php');

    expect(app(Registrar::class)->getWebServer('mcp/boost') !== null)->toBe($served);
})->with([
    'local, flag on' => ['local', true, true],
    'local, flag off' => ['local', false, false],
    'production, flag on' => ['production', true, false],
]);
