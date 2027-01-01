<?php

declare(strict_types=1);

// Merged over laravel/boost's own defaults.
return [
    /*
    | Serve Boost over HTTP at /mcp/boost (see routes/ai.php). Only the `boost`
    | service in docker-compose.yml sets this. Don't set it in .env: Boost's
    | tools read the database and logs, and nginx would expose them on APP_PORT.
    */
    'http' => env('BOOST_MCP_HTTP', false),
];
