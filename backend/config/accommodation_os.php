<?php

return [
    'url' => rtrim((string) env('ACCOMMODATION_OS_URL', 'http://127.0.0.1:8000'), '/'),
    'shared_secret' => (string) env('ACCOMMODATION_OS_SHARED_SECRET', ''),
    'ticket_ttl_seconds' => 120,
];
