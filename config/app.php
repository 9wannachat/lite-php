<?php

declare(strict_types=1);

return [
    'secure_cookies' => getenv('LITEPHP_SECURE_COOKIES') !== '0',
    'debug' => getenv('LITEPHP_DEBUG') === '1',
    'hosts' => array_values(array_filter(array_map(static fn ($host) => strtolower(trim($host)), explode(',', getenv('LITEPHP_HOSTS') ?: 'localhost,127.0.0.1,[::1]')))),
];
