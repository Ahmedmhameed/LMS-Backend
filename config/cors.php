<?php

$origins = env('CORS_ALLOWED_ORIGINS') ?? env('FRONTEND_URL', 'http://localhost:5173');
$patterns = [];
foreach (explode(',', (string) $origins) as $origin) {
    $origin = rtrim(trim($origin), '/');
    if ($origin !== '') {
        $patterns[] = '~\A'.preg_quote($origin, '~').'\z~';
    }
}

return [
    // Exact patterns make the middleware check Origin even for a single allowed site.
    'allowed_origins' => [],
    'allowed_origins_patterns' => $patterns,
];
