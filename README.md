# LitePHP

[ภาษาไทย](README.th.md)

Lightweight. Dependency-free. Deployment-ready.

LitePHP 1.2 is a small PHP 8.2+ application framework with a native router, constructor injection, PDO queries, PHP templates, and opt-in session and security components. The runtime uses PHP and its documented extensions. Composer, npm, and frontend builds are unnecessary.

## Quick start

Run Docker Compose from the project root.

    docker compose up --build -d

Open <http://localhost:8080>. To develop without Docker, run PHP's development server.

    php -S 127.0.0.1:8080 -t public public/index.php

The example home page works without a database. Enable the SQLite notes example using the steps in [Installation](docs/installation.md).

## Documentation

- [Installation, configuration, examples, and CLI](docs/installation.md)
- [Architecture](docs/architecture.md)
- [Frontend and components](docs/frontend.md)
- [AI-assisted development](docs/ai-development.md)
- [Controllers, HTTP, routing, and middleware](docs/routing.md)
- [PDO, models, and validation](docs/database.md)
- [Views, sessions, authentication, and security](docs/security.md)
- [Docker, Apache, Nginx, and shared hosting](docs/deployment.md)
- [Build commands](docs/build.md)
- [Builds, releases, and upgrades](docs/releases.md)
- [Database migrations](docs/migrations.md)

## Verify

    find . -name '*.php' -not -path './.git/*' -exec php -l {} \;
    php -l lite
    php tests/run.php

The test suite requires CLI PHP with PDO SQLite and Session. MySQL, MariaDB, and PostgreSQL integration tests can run against separately configured test databases. See [Database](docs/database.md).
