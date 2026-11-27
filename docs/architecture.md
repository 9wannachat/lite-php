# Architecture

[ภาษาไทย](th/architecture.md)

| Path | Responsibility |
|---|---|
| core/ | Framework modules and the middleware contract. |
| app/ | Application controllers, services, models, and repositories. |
| config/ | Configuration defaults and connection settings. |
| routes/ | Route registration. |
| resources/ | Native PHP templates and example schema. |
| storage/ | Private writable runtime files. |
| public/ | Web entry point and optional public assets. |
| cli/ | Optional developer commands. |
| tests/ | Native PHP test suite. |
| docs/ | Framework and deployment documentation. |
| docker/ | Optional container build and PHP settings. |

Bootstrap registers the autoloader and creates the container, router, and application. The autoloader maps the LitePHP namespace to core and App to app. It checks case at each path component, rejects symlink components, and supports an optional trusted class map.

Container bindings resolve from a class name or a factory closure. Use bind for fresh resolution, singleton to reuse a resolved instance, and instance to supply an existing object. The container can resolve concrete classes through class-typed constructor parameters. Supply factories for required scalars, union types, or dependencies that need configuration.

Global middleware wraps route matching and dispatch. Matched route middleware wraps the controller. Controllers accept a Request and return a Response. Business services own domain logic and repositories own data access. Use the database abstraction from a repository and keep PDO and HTTP globals out of services.

The web entry point captures a request and sends the resulting response. Application termination hooks execute after the send attempt. Production error handling logs the exception class and sends a generic response. The CLI uses the same bootstrap and runs separately from the web lifecycle.
