<?php

namespace Tests;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Redis;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication {
        createApplication as private createApplicationFromTrait;
    }

    use LazilyRefreshDatabase;

    public function createApplication()
    {
        // Cache and sessions live in Valkey, which is shared by every test.
        // Give each parallel worker its own Valkey database for the default
        // and cache connections (TEST_TOKEN is set by paratest), before the
        // app boots and reads the config.
        $token = (int) (getenv('TEST_TOKEN') ?: 0);

        foreach (['REDIS_DB' => ($token * 2) % 128, 'REDIS_CACHE_DB' => ($token * 2 + 1) % 128] as $name => $value) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $_SERVER[$name] = (string) $value;
        }

        return $this->createApplicationFromTrait();
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Clear this worker's Valkey database so rate limits and sessions
        // do not leak between tests.
        Redis::connection('default')->flushdb();
        Redis::connection('cache')->flushdb();
    }
}
