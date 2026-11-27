# Deployment

[ภาษาไทย](th/deployment.md)

Set the document root to the public directory. Keep the project tree private and grant PHP write access only to storage and its configured session directory. Use HTTPS for deployments that accept credentials.

## Docker Compose

    docker compose config -q
    docker compose up --build -d
    docker compose ps

The default endpoint is <http://localhost:8080>. Compose binds to loopback and publishes only Nginx. PHP-FPM runs on the private Compose network, and the web image contains only public files. The PHP image includes PDO SQLite, MySQL, and PostgreSQL support. Runtime data in the named storage volume persists across rebuilds. Configure a TLS reverse proxy for network-facing deployment and set LITEPHP_HOSTS to the published domain. Build and deployment can run without Docker using the server options below.

Use docker compose down to stop services and preserve storage. Use [Installation](installation.md) for the optional SQLite example.

## Apache 2.4 with PHP-FPM

Enable mod_dir, mod_rewrite, mod_proxy, and mod_proxy_fcgi. Adjust the paths and FastCGI listener in your virtual host.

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

The included public/.htaccess rewrites application routes to index.php and blocks hidden files and additional PHP paths. Validate with apachectl configtest. Use the installed PHP-FPM server and its matching PHP CLI. Adjust the file owner and storage permissions for your web environment.

## Nginx with PHP-FPM

Use nginx.conf.example under the Nginx http context. Adapt the root, server_name, listen address, and FastCGI upstream to your server. For a Unix socket use a fastcgi_pass value such as unix:/run/php/php8.2-fpm.sock. Validate with nginx -t and reload the server through its service manager.

## Fixed document root on shared hosting

Put the project under a private directory such as /home/account/litephp. Copy public contents, including .htaccess, into /home/account/public_html. In the copied index.php, change the bootstrap require to use the private absolute path /home/account/litephp/bootstrap.php. Configure the host's PHP handler and confirm .htaccess rewrite support. The private directory must sit outside public_html.

## Smoke check

Request the home URL, a missing route, and a private path such as /.env or /bootstrap.php. Expect status 200 for the home page and 404 for the other URLs. If you enabled the notes example, create, update, and delete a row using the web form to confirm PHP can write to the configured database.

## Production ZIP

Run this on a development machine with PHP and its Zip extension.

    php tools/release/build.php

The output is dist/litephp-1.1.0.zip. The script prints the archive SHA-256 and verifies the bundled asset checksums. Extract into a private project directory and point Apache or Nginx at public, following the included README. Production does not need PHP Zip, Docker, Node, npm, an asset compilation step, or a CDN. Browser dependencies and development tooling are excluded except for the exact bundled runtime assets and license notices.

On a development machine with Docker, unzip, and Python 3, run sh tools/release/smoke.sh dist/litephp-1.1.0.zip to verify the clean archive on Apache and Nginx. The script uses disposable containers with no production dependency installation.
