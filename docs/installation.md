# Installation

[ภาษาไทย](th/installation.md)

Copy the repository to a private project directory. Serve the public directory using the web server of your choice. For local development, run:

    php -S 127.0.0.1:8080 -t public public/index.php

Use PHP 8.2 or newer. The home route uses PHP's standard functionality including JSON, Reflection, and SPL. Enable PDO and the PDO driver for your database to use database features. MariaDB uses PDO MySQL. Enable Session for authentication, CSRF, and session helpers, Fileinfo for uploaded-file inspection, and Tokenizer for CLI generators. Mbstring is optional and changes validation length checks from bytes to UTF-8 characters.

## Configuration

PHP reads process environment variables. Set them in your shell or pass them to PHP-FPM through its configuration. Docker Compose reads a project-local .env file for interpolation and forwards the variables declared in compose.yaml. Keep secrets outside the web root and version control.

| Variable | Default | Purpose |
|---|---|---|
| LITEPHP_HOSTS | localhost,127.0.0.1,[::1] | Comma-separated allowed Host names, without ports. |
| LITEPHP_SECURE_COOKIES | 1 | Set to 0 for local HTTP development. Keep 1 for HTTPS. |
| LITEPHP_DEBUG | 0 | Set to 1 to show exception details on a private development server. |
| LITEPHP_EXAMPLE_NOTES | 0 | Set to 1 to enable the unauthenticated local CRUD example. |
| LITEPHP_DATABASE_DSN | sqlite:storage/app.sqlite | PDO DSN. The default uses an absolute path in the project. |
| LITEPHP_DATABASE_USER | unset | PDO username. |
| LITEPHP_DATABASE_PASSWORD | unset | PDO password. |
| LITEPHP_PORT | 8080 | Host port published by Docker Compose. |

## SQLite notes example

Initialize the SQLite schema from CLI PHP.

    php -r '$app = require "bootstrap.php"; $app->container->get(LitePHP\Database\Database::class)->query(file_get_contents("resources/notes.sql"));'
    LITEPHP_EXAMPLE_NOTES=1 LITEPHP_SECURE_COOKIES=0 php -S 127.0.0.1:8080 -t public public/index.php

Open <http://localhost:8080/notes> and try creating, editing, and deleting a note.

For Docker, enable the routes and initialize the named volume as the PHP-FPM worker user.

    LITEPHP_EXAMPLE_NOTES=1 LITEPHP_SECURE_COOKIES=0 docker compose up --build -d
    docker compose exec -T --user www-data php php -r '$app = require "bootstrap.php"; $app->container->get(LitePHP\Database\Database::class)->query(file_get_contents("resources/notes.sql"));'

## CLI

    php lite about
    php lite doctor
    php lite route:list
    php lite create:controller AccountController
    php lite create:model Account
    php lite create:service BillingService
    php lite create:middleware AuditMiddleware
    php lite create:validator AccountValidator

Generators create PHP files under app and refuse to overwrite existing files. Models use the lowercase class name as the initial table name. Update the generated table constant to match your schema. Use your database's usual schema tools for schema changes.
