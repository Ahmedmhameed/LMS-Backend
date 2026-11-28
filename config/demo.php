<?php

return [
    'enabled' => (bool) env('DEMO_MODE', false),
    'allow_production' => (string) env('DEMO_ALLOW', '0') === '1',
    'password' => env('DEMO_PASSWORD'),
];
