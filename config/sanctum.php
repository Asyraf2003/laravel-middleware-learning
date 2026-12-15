<?php

use App\Application\ApiSession;

// The API accepts only bearer tokens. Blade uses the web session and CSRF.
return [
    'guard' => [],
    'expiration' => ApiSession::LIFETIME_MINUTES,
    'routes' => false,
];
