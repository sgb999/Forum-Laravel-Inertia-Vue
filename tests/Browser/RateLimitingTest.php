<?php

use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('global');
});

test('direct page load over the global rate limit renders the 429 error page with guest nav and recovery link', function () {
    config(['rate-limiting.global_per_minute' => 2]);

    for ($i = 0; $i < 2; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get(route('login.index'))
            ->assertOk();
    }

    visit('/login')
        ->assertSee('429 — Too Many Requests')
        ->assertSee('You have made too many requests.')
        ->assertSee('Return home')
        ->assertSee('Login')
        ->assertSee('Sign Up')
        ->assertNoJavaScriptErrors();
});

test('inertia navigation over the global rate limit renders the 429 error page and recovery link navigates home', function () {
    config(['rate-limiting.global_per_minute' => 2]);

    $page = visit('/')
        ->assertSee('Login')
        ->click('Login')
        ->assertSee('429 — Too Many Requests')
        ->assertSee('You have made too many requests.')
        ->assertSee('Return home')
        ->assertSee('Login')
        ->assertSee('Sign Up')
        ->assertNoJavaScriptErrors();

    RateLimiter::clear('global');

    $page->click('Return home')
        ->assertPathIs('/')
        ->assertNoJavaScriptErrors();
});
