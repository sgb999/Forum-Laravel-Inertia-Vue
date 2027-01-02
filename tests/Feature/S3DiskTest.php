<?php

use Illuminate\Support\Facades\Storage;

test('the s3 disk round-trips objects through RustFS', function () {
    $path = 'testcontainers/'.uniqid().'.txt';

    Storage::disk('s3')->put($path, 'hello');

    expect(Storage::disk('s3')->exists($path))->toBeTrue()
        ->and(Storage::disk('s3')->get($path))->toBe('hello');

    Storage::disk('s3')->delete($path);

    expect(Storage::disk('s3')->exists($path))->toBeFalse();
});
