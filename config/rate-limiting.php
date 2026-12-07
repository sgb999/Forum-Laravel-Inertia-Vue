<?php

declare(strict_types=1);

return [
    'global_per_minute' => (int) env('RATE_LIMIT_GLOBAL_PER_MINUTE', 100),
    'auth_per_minute'   => (int) env('RATE_LIMIT_AUTH_PER_MINUTE', 5),
];
