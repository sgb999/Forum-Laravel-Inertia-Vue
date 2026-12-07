<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of proxy IPs or CIDRs whose X-Forwarded-* headers
    | are trusted. Defaults to loopback and RFC 1918 private ranges so multi-hop
    | chains (e.g. host reverse proxy -> kamal-proxy -> container nginx)
    | resolve the first public client IP.
    |
    */
    'proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'),
];
