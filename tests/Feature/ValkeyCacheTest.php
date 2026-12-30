<?php

use Illuminate\Support\Facades\Cache;

test('the redis cache store round-trips values through Valkey', function () {
    Cache::store('redis')->forget('testcontainers.valkey');

    Cache::store('redis')->put('testcontainers.valkey', 'pong', 60);

    expect(Cache::store('redis')->get('testcontainers.valkey'))->toBe('pong');
});
