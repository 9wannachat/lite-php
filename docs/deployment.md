# Deployment

[ภาษาไทย](th/deployment.md)

LitePHP can run directly from copied application files or from a locally built release. PHP 8.2+ and the extensions used by the application are required on the server. The bundled frontend assets work without Composer, Node.js, npm, or compilation. Docker is optional.

## Choose a profile

| Profile | Server serves | Example |
|---|---|---|
| Standard | The app's public directory as an isolated document root | /srv/litephp/public at example.com/ |
| Portable | The app at a mount inside an existing web root, guarded by the server's public file allowlist | /srv/www/crm at example.com/crm/ |

Prefer Standard when you can choose a document root. Use Portable only after enabling and verifying the server rules below. Keep the framework, application configuration, secrets, logs, sessions, database files, and uploads private in both profiles.

## Direct deployment

Copy the application runtime directories (app, config, core, database when used, routes, resources, public, storage) plus bootstrap.php and ASSETS.json. Include third-party notices under licenses/assets. Keep the complete public/assets tree. The CLI, development tools, tests, AI instructions, and Git metadata are optional for this workflow.

For Standard, place the application outside other exposed document roots and point the virtual host at public. For Portable Apache, also copy deployment/portable/.htaccess and deployment/portable/index.php to the app directory root. Install deployment/portable/public.htaccess as public/.htaccess, then enable the overrides below. For Portable Nginx, install the corresponding location configuration before exposing the URL.

## Build deployment

Run the builder locally and copy its output to the server after verification.

    php lite build --profile=portable
    php lite release:verify dist/litephp/

Directory output defaults to dist/litephp/. Use --profile=standard for an isolated public directory, --output=PATH for a separate staging directory, or --zip for an optional compressed release. A configured PHP Zip extension is necessary to produce the ZIP. Target a fresh output location when building again.

## Apache 2.4 with PHP-FPM

Enable mod_dir, mod_rewrite, mod_proxy, and mod_proxy_fcgi. Enable mod_headers for hashed asset cache headers. Adjust the paths and FastCGI listener for your virtual host.

    <VirtualHost *:8080>
        ServerName localhost
        DocumentRoot "/srv/litephp/public"
        <Directory "/srv/litephp/public">
            Options SymLinksIfOwnerMatch
            AllowOverride FileInfo Indexes Options=Indexes,MultiViews
            Require all granted
        </Directory>
        <Files "index.php">
            SetHandler "proxy:fcgi://127.0.0.1:9000"
        </Files>
    </VirtualHost>

Standard uses public/.htaccess. For Portable, point the relevant Directory block at the app directory, such as /srv/www/crm, and keep the root .htaccess file enabled there. The package entry point at the app's root locates public/index.php internally. Use the regular physical subdirectory or configure an Alias for the mount. If automatic path detection differs from the URL exposed by your server, set LITEPHP_BASE_PATH explicitly for that application. Keep directory listing and MultiViews disabled, and validate the virtual host with apachectl configtest.

## Nginx with PHP-FPM

Standard uses [nginx.conf.example](../nginx.conf.example) under the http context. Adapt server_name, listen, root, and fastcgi_pass to the server. Enable the MIME type map for CSS, JavaScript, SVG, and WOFF2. For PHP-FPM at a Unix socket use a listener such as unix:/run/php/php8.2-fpm.sock.

Portable uses [the mounted location example](../deployment/portable/nginx.conf.example) inside your server block. For each app, change the mount path, physical application directory, FastCGI upstream, and matching LITEPHP_BASE_PATH parameter. Keep its regex asset and private-path locations before other matching server regexes. When the portable app occupies the entire domain, use [the root variant](../deployment/portable/nginx-root.conf.example). Validate with nginx -t before reloading.

## Shared hosting with a fixed public_html

If the host cannot verify the Portable rules, use Standard with a private sibling directory. Put the application in /home/account/litephp, then copy only the contents of public, including .htaccess and assets, into public_html. Change the bootstrap require path in public_html/index.php to the private app's absolute bootstrap.php path. For a managed build, make such server-specific entry-point changes before packaging and generating integrity checksums. Confirm the host executes PHP 8.2+ and honors rewrite restrictions.

## Base paths and persistent state

Set LITEPHP_HOSTS to the domains the application will receive. For nested mounts, use an explicit LITEPHP_BASE_PATH such as /crm or /apps/hrm if the server cannot supply a reliable script path. Preserve the same path over releases so links and session cookies stay scoped consistently.

Set a unique LITEPHP_APP_ID for each independently deployed application. Store configuration and secrets in the hosting environment and assign a separate absolute LITEPHP_STORAGE_PATH to each app. Keep SQLite and session storage private and writable by that app's PHP identity only. An application at / can hold cookies whose path applies to nested URLs. Unique cookie names keep neighboring deployments from interpreting one another's cookies.

## Safe updates

1. Back up the release and persistent data. Prepare a recovery plan before migrations, and activate maintenance if the update is incompatible or requires downtime.
2. Stage a new release on the same filesystem if the host supports an atomic release-directory switch. Otherwise, upload new immutable assets alongside the old hashed files first.
3. Copy or switch runtime files, then publish RELEASE.json last in the file-copy workflow. Leave production environment settings, storage, uploads, database files, and live sessions in place.
4. Test the new release before allowing traffic or pruning previously referenced hashed files. Keep old assets at least as long as older served pages can still reference them. Keep a known-good release available for recovery.

Hashed assets use a year-long immutable cache policy. Direct deployment adds a version query to unversioned assets and the server examples require revalidation. The application revalidates public HTML, while authenticated or otherwise sensitive responses should use no-store. Apps that add a service worker should include the release identifier in their own cache namespace and retain old caches until older clients have transitioned. LitePHP does not install a service worker.

If OPcache timestamp validation is disabled, reload the PHP-FPM pool or use the hosting provider's documented invalidation procedure after activation. CLI opcache_reset affects the CLI process and may not invalidate a separate PHP-FPM pool.

## Docker Compose

    docker compose config -q
    docker compose up --build -d
    docker compose ps

Compose binds Nginx to loopback at <http://localhost:8080> by default. PHP-FPM runs on the private network. The named storage volume persists across builds and docker compose down. For public access use a TLS reverse proxy and set LITEPHP_HOSTS.

## Verify the actual deployment

Request the home URL, a bundled asset, a missing route, and private paths such as /.env, /bootstrap.php, /RELEASE.json, and /storage/. Home and assets should be available. Private files should be denied, typically with 403 or 404. When Notes are enabled on a test deployment, confirm create, update, and delete and inspect cookies and redirects at the mounted path.

On a development machine with Docker and Python 3, run the integration tests against a source copy or two fresh outputs.

    sh tests/deployment.sh
    sh tests/deployment.sh /path/to/standard /path/to/portable

The test checks Apache and Nginx on a standard root and two nested portable applications, including asset serving, scoped sessions, CSRF, redirects, CRUD, and private-file denial.
