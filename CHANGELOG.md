# Changelog

All notable changes to `methorz/mezzio-hexagonal-skeleton` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [3.3.1] - 2026-12-15

### Fixed
- The installer limits `.github/dependabot.yml` of the generated project to what exists there: Composer for `/backend` only (the root `composer.json` is removed) and the Docker images. The GitHub Actions entry is dropped because the skeleton's workflows are removed. The skeleton repository keeps its own entries unchanged.

## [3.3.0] - 2026-12-15

### Added
- `.github/workflows/ci.yml`: tests on PHP 8.5.13 and 8.6.0, PHPStan and PHPCS, `composer validate --strict` (root and `backend/`), `docker compose config` for both compose files, and `composer audit`. Actions are pinned to commit SHAs, Composer to 2.11.4, and the workflow token is read-only.
- `SECURITY.md` (reports through GitHub private vulnerability reporting) and `CONTRIBUTING.md`.
- Installer tests (`backend/src/SkeletonInstaller/Tests/`) for the minimal and the hexagonal architecture.
- `scripts/compose.sh`: detects Docker Compose once (the `docker compose` plugin, otherwise `docker-compose`).
- The production backend has a healthcheck on `/health`.

### Changed
- The installer requires the current MethorZ releases: `methorz/http-dto` `^4.1`, `methorz/http-problem-details` `^1.3`, `methorz/http-request-logger` `^1.4`, `methorz/http-cache-middleware` `^2.0`, `methorz/openapi-generator` `^2.0`, `methorz/jwt-auth-middleware` `^1.4` and `methorz/swift-db` `^3.0` (suggested by `composer.json`). The new majors have breaking changes: see the `UPGRADE.md` or `CHANGELOG.md` of each package.
- **Hexagonal modules:** the `ConfigProvider` of `HealthCheck` and `Article` moved from `Application\Config` to `Infrastructure\Config`, so that Application no longer imports Infrastructure (the dependency rule of the hexagonal architecture guide). Existing projects: move the class and update `config/config.php`.
- `setup.sh`, the Makefile and `scripts/*.sh` use the detected Compose command instead of always calling `docker-compose`, which Compose v2-only installations do not provide.
- The installer reads and writes `backend/composer.json` only. The root `composer.json` is removed with the installer, so changes written there were lost.
- The installer removes the skeleton's `.github/workflows/ci.yml`, `SECURITY.md` and `CONTRIBUTING.md` from the new project.
- PHPStan analyses the installer as well (only its templates in `Resources/` stay excluded); the Composer-specific entry point is in `SkeletonInstaller\Composer\ScriptHandler`.
- Production image: nginx listens on port 8080 inside the container; `docker-compose.prod.yml` maps `BACKEND_PORT` to it. `backend/data` is a named volume (`backend_data_prod`), `data/cache` a tmpfs that starts empty with every container.
- Supervisord logs to the container output instead of `/var/log/supervisor`.

### Security
- The production image no longer contains Composer: dependencies are installed in a separate build stage.
- The production container runs as `www-data` (supervisord, PHP-FPM and nginx) with a read-only root filesystem, `cap_drop: ALL` and `no-new-privileges`. The application code belongs to root and cannot be changed at runtime; only `data/`, `/tmp` and the log directories are writable. The database service also drops all capabilities and sets `no-new-privileges`.
- PHP-FPM in the production image listens on `127.0.0.1:9000` instead of all interfaces.
- The Content-Security-Policy no longer allows `'unsafe-inline'` scripts and styles; the API serves JSON only.

### Fixed
- The installer did not save the project name, the `composer docs` script or the `@docs` step of `composer check` (OpenAPI generator): it changed them in memory only. The project name also fell back to `app/unnamed`, because the project directory was taken from a relative path.
- `php bin/console app:health-check`, shown after installing Symfony Console, failed with "command not defined": `bin/console` now registers the example command (minimal architecture). The hexagonal architecture has no example command and no longer shows this hint.
- The hexagonal installer summary named a `Base/` module that does not exist; shared code is in `Core/`.
- `.env.example` uses the ports of `docker-compose.yml` and `setup.sh` (`BACKEND_PORT=8081`, `DB_PORT=33060`).

## [3.2.0] - 2026-12-14

### Added
- `error_handler.status_map` configuration for the skeleton's JSON error handler: exception class (or parent class/interface) => HTTP status 400-599, first match wins, checked before `getStatusCode()`. Invalid entries raise an error when the error handler is created instead of being ignored.
- `.github/dependabot.yml`: weekly updates for Composer (`/`, `/backend`), GitHub Actions and the Docker images (`docker/backend`, `docker/installer`).
- `docker/mysql/init/`, which `docker-compose.prod.yml` mounts at `/docker-entrypoint-initdb.d`; the directory was missing from the repository. Put `.sql`, `.sql.gz` or `.sh` files there to run them on the first start with an empty data volume.

### Changed
- **Breaking (optional packages):** methorz package floors raised to the 2026-12-14 releases: http-dto `^4.0` (strict scalar casts, ISO-8601 dates only, malformed JSON answers 400; see its UPGRADE.md), swift-db `^2.0` (identifiers are validated and quoted, `update()`/`delete()` refuse joins, limits and ordering; see its UPGRADE.md), http-problem-details `^1.2`, http-request-logger `^1.3`, http-cache-middleware `^1.2`, openapi-generator `^1.2`, jwt-auth-middleware `^1.3`. All of them allow PHP 8.6.
- PHP requirement is now `~8.5.13 || ~8.6.0`. Docker images and the installer image stay on PHP 8.5.13.
- Direct dependencies raised: laminas-config-aggregator `^1.21`, laminas-servicemanager `^4.6`, mezzio `^3.29`, mezzio-fastroute `^3.15`, mezzio-helpers `^5.21`; development: laminas-development-mode `^3.16`, phpstan `^2.4`, slevomat/coding-standard `^8.32`, monolog `^3.13`.
- Database images moved to the 8.4 LTS series: `mysql:8.4` (development) and `percona/percona-server:8.4` (production). Existing 8.0 data volumes need the steps in README, "Upgrading from MySQL 8.0".
- Composer 2.11.4 in the Docker images, copied from `composer/composer`.

### Security
- Dependency floors raised: laminas-diactoros `^3.10.1`, symfony/validator, cache and console `^7.4.23 || ^8.1.11`, phpunit `^13.5`, squizlabs/php_codesniffer `^4.0.4`.
- The development database port is bound to `127.0.0.1` only.
- Nginx no longer sends its version number and sets `X-XSS-Protection: 0` (the browser XSS auditor it enabled is itself exploitable).
- **High: public default database credentials.** `setup.sh` wrote `root` / `app_password` and a fixed `JWT_SECRET` into `.env`, and `docker-compose.prod.yml` loaded that same file, so these values could reach production. `setup.sh` now generates the database passwords and `JWT_SECRET` (file mode 600) and warns about old defaults in an existing `.env`. `docker-compose.yml` and `docker-compose.prod.yml` have no default passwords (`${VAR:?}`), and production reads the separate `.env.prod` (template `.env.prod.example`, git-ignored): `make deploy-prod`, `make stop-prod` and `scripts/build.sh` pass `--env-file .env.prod`. `docker-compose.prod.yml` requires `DEPLOY_ENV`, which only `.env.prod` sets, so running it without `--env-file .env.prod` stops instead of reading the development `.env`; add `DEPLOY_ENV=production` to an existing `.env.prod`. `.env.example` leaves the passwords and `JWT_SECRET` empty, so a copied file without real values does not start. No configuration falls back to `app_password` any more (`migrations.global.php`, `database.local.php.dist`, `docker/backend/start.sh`); `start.sh` stops when `DB_PASSWORD` is not set and passes it to `mysql` through `MYSQL_PWD` instead of the command line. The database healthchecks read the root password from the container environment instead of the command line. `make db-shell` uses the container's credentials.
- **Medium: error details in production images.** The last-resort handler in `public/index.php` hid the exception message, file and trace only for `APP_ENV=production`, which the production image did not set. Details are now shown only for `APP_ENV=development`, and the production image sets `APP_ENV=production`.
- **Medium: CORS allowed every origin with credentials.** `cors.global.php` defaulted to `*` with `credentials_allowed`. Origins now come only from the explicit `CORS_ALLOWED_ORIGINS` list (unset or empty: no cross-origin access), and credentials are allowed only when every entry is an exact origin: mezzio-cors matches entries with `fnmatch()`, so `*` and any pattern such as `https://*`, `**` or `*://*` would accept foreign origins. Nginx no longer handles CORS: the development configuration sent `Access-Control-Allow-Origin: *`, and both configurations answered every `OPTIONS` request with 204 before the application, which broke preflights for listed origins.
- **Medium: unauthenticated write routes.** The hexagonal Article module's `POST`, `PUT` and `DELETE` routes required no authentication even with `methorz/jwt-auth-middleware` installed. They now set `'auth' => ['required' => true]`; `jwt-auth.global.php` maps the JWT exceptions to 401 (403 for missing scopes). The compose files pass `JWT_SECRET`, `JWT_ALGORITHM` and `CORS_ALLOWED_ORIGINS` to the backend container. Behaviour change: clients of these routes need a valid JWT.
- **High: route options were dropped.** `config/routes.php` registered the module routes without their `options`, so route-level settings such as `'auth' => ['required' => true]` never reached `methorz/jwt-auth-middleware` and protected routes answered without a token. The options are now set on every route (a non-array value is an error).
- **Medium: JWT middleware piped before the implicit HEAD/OPTIONS middleware.** The installer inserted `JwtAuthenticationMiddleware` directly after `RouteMiddleware`, so `ImplicitHeadMiddleware` could answer `HEAD` on a protected `GET` route without a token check. It is now piped immediately before `DispatchMiddleware`; the installer fails if that marker is missing from `pipeline.php`.
- Low: static files served by the production Nginx lost all security headers (a location with its own `add_header` drops the inherited ones). The headers moved to `docker/backend/nginx-security-headers.conf`, included at server level and in the static file location.
- Low: production PHP sets `session.cookie_samesite = Lax` and `zend.exception_ignore_args = On` (no function arguments, such as passwords, in stack traces).

### Fixed
- Production PHP configuration no longer references the deprecated `E_STRICT` constant.
- Database migrations never ran: `start.sh` looked for `bin/doctrine-migrations` instead of `vendor/bin/doctrine-migrations` and ignored failures. Migrations now run at container start and a failure stops the container. `migrations-db.php` takes the connection from `doctrine.migrations.connection` instead of parsing the DSN, which broke once the DSN carried a port.
- Without methorz/http-problem-details, JWT authentication failures answered 500: the JWT exceptions carry no status code. `jwt-auth.global.php` maps them to 401 (403 for missing scopes) through `error_handler.status_map`.
- The development Nginx configuration dropped the security headers on static files (a location with its own `add_header` drops the inherited ones). It now includes `nginx-security-headers.conf` like production, which adds the Content-Security-Policy in development as well.

## [3.1.1] - 2026-11-30

### Security
- PHP requirement raised to `~8.5.13`. PHP 8.5.13 fixes use-after-free bugs that can lead to remote code execution (CVE-2026-129474, CVE-2026-129496), PHP-FPM request smuggling (CVE-2026-129289) and a PHP-FPM local privilege escalation (CVE-2026-129291), among others. Docker images and the installer image are pinned to `php:8.5.13`.
- Development dependency `phpunit/phpunit` raised to `^13.4.4` (CVE-2026-119193: code execution via a shared temporary directory in PHPT coverage handling).

## [3.1.0] - 2026-10-22

### Added
- Generated apps render uncaught exceptions as JSON through Mezzio's `ErrorHandler`, which is now always piped. Exceptions with a `getStatusCode()` method keep their 4xx/5xx status, so domain errors such as "article not found" return 404 instead of 500 without methorz/http-problem-details. Server errors are written to the PHP error log and only show details in development mode. methorz/http-problem-details still takes over when it is installed.
- Hexagonal projects store articles in `data/articles.json` through the new `FileArticleRepository`, so the Article API works across requests without a database. `InMemoryArticleRepository` remains available for tests, `DbArticleRepository` for swift-db.
- Minimal projects ship a `HealthCheckHandler` test.
- Every project ships a test that boots the real container, pipeline and routes, so wiring errors fail `composer test`.

### Changed
- Environment settings moved from `config/autoload/{development,production,testing}.global.php` to `config/environment/{development,testing,production}.php`. `config.php` loads exactly one of them based on `APP_ENV` and falls back to `production`.

### Fixed
- `debug` was enabled in every environment, production included: all three environment files matched the `*.global.php` pattern and `testing.global.php`, loaded last, set `debug => true`. Error responses in production therefore contained stack traces.
- The production Docker image can be built: the build context is the project root, so the Dockerfile can copy `backend/`. A `.dockerignore` keeps vendor, runtime data and development-mode config out of the image. The obsolete `version` key is removed from `docker-compose.prod.yml`.
- Production containers no longer time out at startup: the image installs the MySQL client that `start.sh` uses to wait for the database, and `start.sh` keeps the image's optimized autoloader instead of regenerating it with dev classes.
- `backend/config/development.config.php` is no longer tracked, so generated projects only run in development mode after `composer development-enable` (which `setup.sh` runs).
- README examples for the database configuration and the project layout match the generated files.

### Removed
- The unused `updateHandlerForDTO()` installer step and its templates (`Resources/handlers`, `request`, `response`, `config-provider`). The minimal templates already generate the http-dto variant.
- Stale `MezzioInstaller` exclusions from the PHP_CodeSniffer configuration.

## [3.0.0] - 2026-10-22

### Changed
- **BREAKING**: PHP requirement raised to `~8.5.12` (patched for php2shell: CVE-2026-109618, CVE-2026-109619). Docker images are pinned to `php:8.5.12` and Composer 2.10.3, with php2shell defense-in-depth settings in production.
- Updated Mezzio, Laminas, Symfony and tooling constraints. Optional MethorZ packages use tagged releases instead of `dev-main` (http-dto ^2.2.1, jwt-auth-middleware ^1.2.1, http-request-logger ^1.2.1, http-problem-details ^1.1, http-cache-middleware ^1.1, openapi-generator ^1.1, swift-db ^1.3).
- Config files follow the `.global.php` naming convention (`app.{env}.php` became `{env}.global.php`; `database.php` became `database.local.php.dist`).
- The Monolog `LoggerInterface` factory is only registered through the logging option.

### Added
- Templates can vary per package group: `Name.<group>.php` is copied only when the group is selected, `Name.no-<group>.php` only when it is not.
- Plain PSR-15 handlers and responses for installs without methorz/http-dto, request classes without validator attributes for installs without Symfony Validator; `DbArticleRepository` is only copied with swift-db.
- Hexagonal projects declare `ramsey/uuid` directly and ship a HealthCheck handler test.
- A pinned installer image used by `setup.sh` and the Makefile.

### Fixed
- Article module: invalid IDs and status filters raise domain errors (400), missing articles return 404, and `DbArticleRepository` validates row values and handles a NULL `updated_at`.
- Removed the unsupported CORS `allowed_methods` setting; code style fixes across the skeleton.

## [2.0.0] - 2025-12-31

### Changed
- **BREAKING**: Minimal and hexagonal projects share one structure: `backend/composer.json` is the only Composer file, Composer always runs from `backend/`, and the root `composer.json` and quality configs are removed after installation.

### Fixed
- "Cannot read config from App\Application\Config\ConfigProvider" errors caused by autoloader path mismatches.

## [1.0.6] - 2025-12-31

### Fixed
- The root `composer.json` is no longer written for hexagonal projects.

## [1.0.5] - 2025-12-30

### Fixed
- The root `composer.json` and quality configs are removed for hexagonal projects.

## [1.0.4] - 2025-12-30

### Changed
- Hexagonal projects no longer keep a root `composer.json`.

### Fixed
- Optional packages are synced to `backend/composer.json` for hexagonal projects.

## [1.0.3] - 2025-12-30

### Fixed
- Hexagonal autoloader paths in Docker: Composer runs from `backend/` and the root `vendor-dir` setting is removed.

## [1.0.2] - 2025-12-30

### Changed
- README documents the architecture choice; the lock file is no longer tracked.

## [1.0.1] - 2025-12-30

### Fixed
- "Cannot read config from HealthCheck\Application\Config\ConfigProvider" in hexagonal projects: explicit namespace mappings, `backend/composer.json` is updated as well, and `start.sh` regenerates the autoloader.

## [1.0.0] - 2025-12-26

### Added
- Initial release: Mezzio skeleton with an interactive installer for minimal or hexagonal architecture and optional packages.
