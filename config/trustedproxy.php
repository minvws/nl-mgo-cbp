<?php

declare(strict_types=1);

return [
    // Read by Laravel's TrustProxies middleware. Comma-separated IPs/CIDRs, or "*" for the calling proxy.
    // Unset = trust no proxies.
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
