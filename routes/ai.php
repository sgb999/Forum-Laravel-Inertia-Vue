<?php

declare(strict_types=1);

use Laravel\Boost\Mcp\Boost;
use Laravel\Mcp\Facades\Mcp;

// Loaded by laravel/mcp, a dev dependency, so production never reads this file.
if (app()->environment('local') && config('boost.http')) {
    Mcp::web('/mcp/boost', Boost::class);
}
