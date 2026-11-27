<?php

declare(strict_types=1);

return [
    'framework_version' => '1.2.0',
    'application_version' => getenv('LITEPHP_APP_VERSION') ?: '1.0.0',
    'direct_id' => getenv('LITEPHP_RELEASE_ID') ?: null,
    'storage' => getenv('LITEPHP_STORAGE_PATH') ?: dirname(__DIR__) . '/storage',
    'mode' => getenv('LITEPHP_MIGRATION_MODE') ?: 'manual',
    'connection' => getenv('LITEPHP_MIGRATION_CONNECTION') ?: null,
    'approved' => [],
    'approvals_file' => getenv('LITEPHP_MIGRATION_APPROVALS') ?: null,
    'rollback_id' => getenv('LITEPHP_ROLLBACK_RELEASE_ID') ?: null,
    'recovery_plan' => getenv('LITEPHP_RECOVERY_PLAN') ?: null,
    'maintenance' => getenv('LITEPHP_MAINTENANCE') === '1',
    'retry' => getenv('LITEPHP_UPGRADE_RETRY') ?: '',
    'application_id' => getenv('LITEPHP_APP_ID') ?: null,
];
