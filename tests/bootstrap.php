<?php

use Aws\S3\S3Client;
use Docker\API\Exception\NotFoundException;
use Testcontainers\Container\GenericContainer;
use Testcontainers\ContainerClient\DockerContainerClient;
use Testcontainers\Modules\PostgresContainer;
use Testcontainers\Utils\PortGenerator\PortGenerator;
use Testcontainers\Wait\WaitForExec;
use Testcontainers\Wait\WaitForHttp;

/**
 * Starts throwaway PostgreSQL, Valkey and RustFS containers for this test run
 * and points Laravel at them. Tests need Docker, but no pre-existing services.
 *
 * Parallel workers inherit the connection from the process that started the
 * containers, so they skip starting their own.
 */
(function (): void {
    if (getenv('TEST_SERVICES_STARTED')) {
        return;
    }

    // The library ignores Docker contexts, which Docker Desktop on Linux relies on.
    if (! getenv('DOCKER_HOST') && ! file_exists('/var/run/docker.sock')) {
        $host = trim((string) shell_exec("docker context inspect --format '{{.Endpoints.docker.Host}}'"));

        if ($host !== '') {
            putenv("DOCKER_HOST={$host}");
        }
    }

    if (! getenv('DOCKER_HOST') && ! file_exists('/var/run/docker.sock')) {
        fwrite(STDERR, "Tests need Docker: the suite starts PostgreSQL, Valkey and RustFS containers with Testcontainers (tests/bootstrap.php), but no Docker socket or DOCKER_HOST was found. Start Docker and retry.\n");
        exit(1);
    }

    // Port 0 lets Docker pick a free one; the library's own random pick can already be taken.
    $portZero = new class implements PortGenerator
    {
        public function generatePort(): int
        {
            return 0;
        }
    };

    $registerCleanup = static function (string $name): void {
        register_shutdown_function(static function () use ($name): void {
            try {
                DockerContainerClient::getDockerClient()->containerDelete($name, ['force' => true]);
            } catch (NotFoundException) {
                // Never created, or already removed.
            } catch (Throwable $exception) {
                // Best effort: a second fatal error here would bury the one that ended the run.
                fwrite(STDERR, "Could not remove test container {$name}: {$exception->getMessage()}\n");
            }
        });
    };

    if (function_exists('pcntl_signal')) {
        pcntl_async_signals(true);
        pcntl_signal(SIGINT, fn () => exit(130));
        pcntl_signal(SIGTERM, fn () => exit(143));
    }

    // Docker publishes the port on every interface, so the password is new each run.
    $dbPassword = bin2hex(random_bytes(16));
    $dbName = 'forum-tests-'.bin2hex(random_bytes(6));
    $registerCleanup($dbName);

    $postgres = (new PostgresContainer('18-alpine', 'postgres', $dbPassword, 'forum_test'))
        ->withPortGenerator($portZero)
        // Keeps data in memory, and stops the image's volume from outliving the container.
        ->withTmpfs('/var/lib/postgresql')
        ->withName($dbName)
        ->withAutoRemove(true)
        ->withLabels(['forum.tests' => 'true'])
        ->withWait(new WaitForExec(['pg_isready', '-h', '127.0.0.1', '-U', 'postgres'], timeout: 60_000))
        ->start();

    $valkeyPassword = bin2hex(random_bytes(16));
    $valkeyName = 'forum-tests-'.bin2hex(random_bytes(6));
    $registerCleanup($valkeyName);

    $valkey = (new GenericContainer('valkey/valkey:8-alpine'))
        ->withExposedPorts(6379)
        // Two Valkey databases per parallel worker: default and cache (see Tests\TestCase).
        ->withCommand(['valkey-server', '--databases', '128', '--requirepass', $valkeyPassword])
        ->withPortGenerator($portZero)
        ->withName($valkeyName)
        ->withAutoRemove(true)
        ->withLabels(['forum.tests' => 'true'])
        ->withWait(new WaitForExec(['valkey-cli', '-a', $valkeyPassword, 'ping'], timeout: 60_000))
        ->start();

    $rustfsName = 'forum-tests-'.bin2hex(random_bytes(6));
    $registerCleanup($rustfsName);

    $rustfsAccessKey = 'forum_test';
    $rustfsSecretKey = bin2hex(random_bytes(16));

    $rustfs = (new GenericContainer('rustfs/rustfs@sha256:69bd3c4d8d79b74723bfd68c9fbd9085155d4d4b44a5a136d87502f3075cc68c'))
        ->withExposedPorts(9000)
        ->withEnvironment([
            'RUSTFS_VOLUMES' => '/data',
            'RUSTFS_ADDRESS' => '0.0.0.0:9000',
            'RUSTFS_CONSOLE_ADDRESS' => '0.0.0.0:9001',
            'RUSTFS_CONSOLE_ENABLE' => 'true',
            'RUSTFS_ACCESS_KEY' => $rustfsAccessKey,
            'RUSTFS_SECRET_KEY' => $rustfsSecretKey,
        ])
        ->withPortGenerator($portZero)
        ->withName($rustfsName)
        ->withAutoRemove(true)
        ->withLabels(['forum.tests' => 'true'])
        ->withWait((new WaitForHttp(9000, timeout: 60_000))->withPath('/health')->withExpectedStatusCode(200))
        ->start();

    // The S3 disk needs a bucket; create it before any test reads the config.
    (new S3Client([
        'version' => 'latest',
        'region' => 'us-east-1',
        'endpoint' => sprintf('http://%s:%d', $rustfs->getHost(), $rustfs->getMappedPort(9000)),
        'use_path_style_endpoint' => true,
        'credentials' => ['key' => $rustfsAccessKey, 'secret' => $rustfsSecretKey],
    ]))->createBucket(['Bucket' => 'forum-test']);

    $environment = [
        'TEST_SERVICES_STARTED' => '1',
        'DB_HOST' => $postgres->getHost(),
        'DB_PORT' => (string) $postgres->getMappedPort(5432),
        'DB_USERNAME' => 'postgres',
        'DB_PASSWORD' => $dbPassword,
        'REDIS_URL' => '',
        'REDIS_PASSWORD' => $valkeyPassword,
        'REDIS_HOST' => $valkey->getHost(),
        'REDIS_PORT' => (string) $valkey->getMappedPort(6379),
        'AWS_ENDPOINT' => sprintf('http://%s:%d', $rustfs->getHost(), $rustfs->getMappedPort(9000)),
        'AWS_ACCESS_KEY_ID' => $rustfsAccessKey,
        'AWS_SECRET_ACCESS_KEY' => $rustfsSecretKey,
        'AWS_DEFAULT_REGION' => 'us-east-1',
        'AWS_BUCKET' => 'forum-test',
        'AWS_USE_PATH_STYLE_ENDPOINT' => 'true',
    ];

    foreach ($environment as $name => $value) {
        putenv("{$name}={$value}");
        $_ENV[$name] = $_SERVER[$name] = $value;
    }
})();
