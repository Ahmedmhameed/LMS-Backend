<?php

$frontendOrigin = rtrim((string) env('FRONTEND_URL', ''), '/');

return [
    // Keep Laravel's existing wildcard policy while explicitly registering the SPA.
    'allowed_origins' => $frontendOrigin === '' ? ['*'] : ['*', $frontendOrigin],
];
