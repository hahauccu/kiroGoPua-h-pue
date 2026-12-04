<?php

/*
|--------------------------------------------------------------------------
| Trusted proxies (deployment spec, DEPL-REQ-012)
|--------------------------------------------------------------------------
|
| Laravel's global TrustProxies middleware reads this value when bootstrap/app.php
| does not call trustProxies(). Unset means no proxy is trusted, so a forged
| X-Forwarded-For header cannot change the rate limit key. Set TRUSTED_PROXIES
| to a comma-separated list of proxy addresses or CIDR ranges when the app runs
| behind a reverse proxy or load balancer. Kept in config so `php artisan
| optimize` caches it (DEPL-REQ-014).
|
*/

return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
