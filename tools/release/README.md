# LitePHP production package

[ภาษาไทย](README.th.md)

Check the profile in RELEASE.json before copying files. Use PHP 8.2 or newer and the PHP extensions needed by your application.

- **Standard** Put the package in a private application directory and set the document root to public/. Configure PHP to run public/index.php. The included nginx.conf.example shows the Nginx configuration. Apache uses public/.htaccess with mod_rewrite.
- **Portable** You can copy the package directory into an existing web root only after configuring and verifying server protection. Apache uses the root .htaccess and the guard in public/.htaccess. Configure the virtual host to honor the rewrite and deny rules. Nginx uses the provided nested nginx.conf.example or nginx-root.conf.example for a root mount. Adjust paths and the PHP-FPM upstream. If you cannot verify the allowlist, use standard deployment with a private directory.

Set LITEPHP_HOSTS to the allowed domains without ports. Override base path detection with LITEPHP_BASE_PATH if needed. Give each application a distinct LITEPHP_APP_ID or mount path and set LITEPHP_STORAGE_PATH to its own absolute private data directory with write access for PHP. Keep environment configuration, persistent data, and session files outside publicly accessible directories. Keep the debug, gallery, and demo flags disabled unless explicitly needed.

When updating, keep the previous release, keep existing hashed assets available, copy assets and code first, and publish RELEASE.json last. For live systems, enable maintenance while copying or use a staged release switch on a host that supports it. Back up persistent state before risky migrations and verify the database schema before selecting a rollback release. The default manual mode does not run automatic migrations and uses the optional php lite migrate commands when an application needs them. Set each application's base path or application ID when running CLI migrations.

Confirm the home URL returns HTTP 200, its assets load from the same mount path, and requests for .env, bootstrap.php, and storage are denied. Check php lite version to see the package and installed release when PHP CLI is available.

Assets are bundled and ready to use. See [asset versions and checksums](ASSETS.json), [change history](CHANGELOG.md), and licenses/assets for notices.
