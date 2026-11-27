# Builds, releases, and upgrades

[ภาษาไทย](th/releases.md)

Use the [build command reference](build.md) to create a verified directory or optional ZIP.

## Deploy and publish a release

Follow [server setup](deployment.md) before copying. Keep production config, secrets, application database, sessions, logs, caches, and uploads in private persistent storage owned by the app. Set LITEPHP_STORAGE_PATH to a writable, absolute, non-public directory on the target. Give each application a stable LITEPHP_APP_ID, particularly when more than one deployment uses the same database or the migration CLI. Keep session cookie path and application ID stable across updates.

1. Verify the directory or ZIP locally, and back up application data as needed. Record the database recovery procedure before approving migrations.
2. Prefer extracting to a fresh release directory followed by a controlled document-root switch. Enable LITEPHP_MAINTENANCE=1 when clients must be held while deploying. For in-place updates, keep maintenance active throughout the copy. Static assets may still be served during maintenance.
3. Copy new hashed assets first and retain the older hashed assets that may still be requested. The builder retains active assets from up to two previous successful build directories when those directories remain available. Keep any other still-referenced versions separately during a rolling deployment.
4. Copy approved code and templates next. Publish RELEASE.json last using an atomic same-filesystem rename. Preserve private config and persistent state. A manifest contains file integrity checksums. Obtain release files through a trusted channel, because checksums alone do not authenticate the publisher.
5. For manual migrations, apply the reviewed batch before ending maintenance. Switch maintenance off, exercise a representative request, and verify the installed marker in storage/.litephp/installed.json or with php lite version. Requests see HTTP 503 while another upgrade holds the lock or when the new release is blocked.

A direct source deployment can set LITEPHP_RELEASE_ID and LITEPHP_APP_VERSION to opt in to release detection without generating a manifest. Use a new ID for each intentional direct update. Direct deployments with no release ID use content-versioned assets and skip release activation. Build releases derive the identity from RELEASE.json.

## Migration safety and recovery

Set LITEPHP_MIGRATION_MODE to manual, safe-auto, auto, or disabled. Manual is the default. Pending manual migrations block activation until an operator applies them. Disabled explicitly skips migration evaluation. Both automatic modes require exact reviewed checksums and reject destructive operations. See [migration operations and approvals](migrations.md).

Set LITEPHP_MIGRATION_APPROVALS to an absolute private JSON file mapping migration IDs to approved SHA-256 strings. LITEPHP_RECOVERY_PLAN is a reference to an approved procedure, without passwords or backup contents. When several app hosts share a database, use the same application ID for the same app. Shared writable storage is needed for a common filesystem release marker. Driver-level migration locks still coordinate DDL on the same database when the app instances use local release markers.

If activation fails, keep the previous installed marker. Inspect the deployment and database migration status. Restore missing files, finish the manual batch, or resolve an interrupted operation after reconciling the real schema. Change LITEPHP_UPGRADE_RETRY to a new value to retry the same release. To deliberately select an older package, set LITEPHP_ROLLBACK_RELEASE_ID to that package's ID and use a new retry value if necessary. Rollback of code does not roll back the database. Rehearse any database restore independently. Remove rollback configuration after recovery.

## Cache behavior

Built templates use the asset manifest with content-hashed filenames. Direct deployments add a content-based query version to logical assets. Server examples mark hashed files immutable for a year and revalidate unhashed filenames. Public HTML revalidates and varies on Cookie and Authorization. Session-backed, authorized, cookie-setting, and error responses are private and no-store. Add an explicit private policy to application responses that depend on other identity mechanisms.

Use UpgradeManager::cacheNamespace() when storing framework-generated route, configuration, view, or asset cache artifacts. New releases select a new namespace, so old generated artifacts are bypassed without altering application caches or persistent data. If you add a service worker, key its static cache by release ID and leave authenticated responses out of it. Retire old worker caches after activation and use network revalidation for HTML.

Deploy with PHP OPcache timestamp validation enabled or perform the PHP-FPM or Apache worker reload required for your configuration after switching code. Restart long-lived workers. A PHP CLI command cannot reliably reset the web worker cache. Verify the new release through HTTP after the switch and check old asset URLs before pruning them.
