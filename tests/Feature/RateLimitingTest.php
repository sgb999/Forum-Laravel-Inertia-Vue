<?php

use App\Models\Chat;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    RateLimiter::clear('global');
});

test('rate limits are configurable in one place with expected defaults', function () {
    expect(config('rate-limiting.global_per_minute'))->toBe(100)
        ->and(config('rate-limiting.auth_per_minute'))->toBe(5);
});

test('global rate limit throttles web requests per client ip and returns 429 with Retry-After', function () {
    config(['rate-limiting.global_per_minute' => 3]);

    for ($i = 0; $i < 3; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.1'])
            ->get(route('login.index'))
            ->assertOk();
    }

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.1'])
        ->get(route('login.index'));

    $response->assertStatus(429)
        ->assertHeader('Retry-After');

    // A different client IP has its own bucket.
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.2'])
        ->get(route('login.index'))
        ->assertOk();
});

test('global rate limit keys signed-in users by user id across web and api without double counting', function () {
    config(['rate-limiting.global_per_minute' => 2]);

    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $chat = Chat::create([
        'user_id_1' => $userA->id,
        'user_id_2' => $userB->id,
    ]);

    // 1 web request + 1 api request should consume 2 attempts total (not 3).
    $this->actingAs($userA)
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
        ->get(route('login.index'))
        ->assertRedirectToRoute('post.show');

    $this->actingAs($userA)
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
        ->getJson(route('message.index', $chat))
        ->assertOk();

    // 3rd request for userA hits the limit.
    $this->actingAs($userA)
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
        ->getJson(route('message.index', $chat))
        ->assertStatus(429)
        ->assertHeader('Retry-After');

    // userB on the same IP still has their own bucket.
    $this->actingAs($userB)
        ->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
        ->getJson(route('message.index', $chat))
        ->assertOk();
});

test('two-hop trusted proxy chain isolates visitors and ignores spoofed leftmost X-Forwarded-For entries', function () {
    config(['rate-limiting.global_per_minute' => 2]);

    // Chain: visitor -> external edge proxy (172.17.0.1) -> kamal-proxy (172.18.0.2) -> app.
    // Spoofed leftmost XFF entry (198.51.100.99) must not be trusted or used as the bucket key.
    for ($i = 0; $i < 2; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.2'])
            ->withHeader('X-Forwarded-For', '198.51.100.99, 203.0.113.10, 172.17.0.1')
            ->get(route('login.index'))
            ->assertOk();
    }

    // Same real visitor with a different spoofed leftmost IP still hits 203.0.113.10's bucket.
    $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.2'])
        ->withHeader('X-Forwarded-For', '198.51.100.77, 203.0.113.10, 172.17.0.1')
        ->get(route('login.index'))
        ->assertStatus(429)
        ->assertHeader('Retry-After');

    // Different real visitor through the same proxy hops and same spoofed leftmost IP gets its own bucket.
    $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.2'])
        ->withHeader('X-Forwarded-For', '198.51.100.99, 203.0.113.20, 172.17.0.1')
        ->get(route('login.index'))
        ->assertOk();
});

test('unauthenticated api traffic is rate limited with 429 instead of returning 401 forever', function () {
    config(['rate-limiting.global_per_minute' => 2]);

    for ($i = 0; $i < 2; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.50'])
            ->getJson('/api/message/1')
            ->assertStatus(401);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.50'])
        ->getJson('/api/message/1')
        ->assertStatus(429)
        ->assertHeader('Retry-After');

    // A different client IP still reaches auth and gets 401.
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.51'])
        ->getJson('/api/message/1')
        ->assertStatus(401);
});

test('login and registration enforce the stricter auth rate limit', function () {
    config([
        'rate-limiting.global_per_minute' => 100,
        'rate-limiting.auth_per_minute'   => 2,
    ]);

    for ($i = 0; $i < 2; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
            ->post(route('login.post'), [
                'email'    => 'nobody@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.30'])
        ->post(route('login.post'), [
            'email'    => 'nobody@example.com',
            'password' => 'wrong-password',
        ])
        ->assertStatus(429)
        ->assertHeader('Retry-After');

    for ($i = 0; $i < 2; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.31'])
            ->post(route('register.post'), [])
            ->assertRedirect();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.31'])
        ->post(route('register.post'), [])
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});

test('inertia requests over the rate limit render the Error component with 429 and Retry-After', function () {
    config(['rate-limiting.global_per_minute' => 1]);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.40'])
        ->get(route('login.index'))
        ->assertOk();

    // Direct browser request gets the Inertia Error page rendered via the root view.
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.40'])
        ->get(route('login.index'))
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 429)
            ->has('retryAfter'));

    // Inertia XHR request gets an Inertia JSON payload with X-Inertia: true.
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.40'])
        ->withHeader('X-Inertia', 'true')
        ->get(route('login.index'))
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'Error')
        ->assertJsonPath('props.status', 429)
        ->assertJsonStructure(['props' => ['retryAfter']]);
});

test('csrf-rejected web post requests count toward the global rate limit and return 429 once exceeded', function () {
    config([
        'rate-limiting.global_per_minute' => 2,
        'rate-limiting.auth_per_minute'   => 100,
    ]);

    app()->detectEnvironment(fn () => 'local');

    try {
        for ($i = 0; $i < 2; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.60'])
                ->post(route('login.post'), [
                    'email'    => 'nobody@example.com',
                    'password' => 'wrong-password',
                ])
                ->assertStatus(419);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.60'])
            ->post(route('login.post'), [
                'email'    => 'nobody@example.com',
                'password' => 'wrong-password',
            ])
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }
});
