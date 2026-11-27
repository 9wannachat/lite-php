# Engineering rules

- Target PHP 8.2+. Use native PHP and the documented extensions. PHP runtime requires no Composer, npm, or third-party server packages. The approved §17 browser assets are pinned, self-hosted, and bundled. Obtain explicit approval for dependency additions.
- Keep module boundaries in the [architecture guide](../../docs/architecture.md). Prefer existing interfaces and focused changes. Preserve public behavior and pre-existing data compatibility. Propose migration and obtain approval for breaking changes.
- Trace the normal entry point. Account for partial failure and retries when state changes. Keep private files outside public/ and preserve both Docker and copy-based deployment.
- Add behavior tests and regression tests for fixes. Run relevant checks before reporting. Preserve existing test coverage. Update public usage documentation in English and Thai when behavior changes.
