# LitePHP production package

[ภาษาไทย](README.th.md)

1. Extract the archive to a private application directory. Configure Apache or Nginx to serve the public directory and to execute public/index.php through PHP 8.2 or newer.
2. Set LITEPHP_HOSTS to the allowed domain names without ports. Preserve the default settings that disable debug mode, the gallery, and the demo. Keep HTTPS and secure cookies enabled when using sessions.
3. Give the PHP worker write access to storage and its configured session path. Enable only the needed PHP extensions. A database and PDO driver are needed when the application uses data storage.
4. Confirm GET / returns HTTP 200, /assets/app.css serves a stylesheet, and /ui, /.env, and /bootstrap.php return HTTP 404.

Use the included public/.htaccess for Apache with mod_rewrite, and adapt nginx.conf.example for Nginx with PHP-FPM. For fixed public_html hosting, copy only files from public into public_html and change its index.php bootstrap require to use the private app's absolute bootstrap.php path.

All assets are bundled and self-hosted. You can deploy with PHP and the web server alone. See [asset versions and checksums](ASSETS.json), [change history](CHANGELOG.md), and licenses/assets for third-party notices.
