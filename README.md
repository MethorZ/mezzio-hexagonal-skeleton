# Mezzio Skeleton with Architecture Choice

> Mezzio skeleton with architecture choice: **Minimal** or **Hexagonal (DDD)**. Modern PHP 8.5.13+ development with optional packages.

[![PHP Version](https://img.shields.io/badge/php-~8.5.13%20%7C%7C%20~8.6.0-blue)](https://www.php.net/)
[![Mezzio](https://img.shields.io/badge/mezzio-%5E3.29-purple)](https://docs.mezzio.dev/)
[![Docker](https://img.shields.io/badge/docker-ready-brightgreen)](https://www.docker.com/)
[![License](https://img.shields.io/badge/license-BSD--3--Clause-blue.svg)](LICENSE.md)

## Overview

A modern Mezzio skeleton that lets you **choose your architecture** during setup:

- **PHP 8.5.13+** with strict types
- **Mezzio Framework** for PSR-15 middleware
- **Laminas ServiceManager** for dependency injection
- **FastRoute** for high-performance routing
- **Docker** ready with PHP 8.5 + Nginx
- **Quality tools**: PHPStan (level 9), PHP_CodeSniffer, PHPUnit
- **Architecture choice**: Minimal or Hexagonal (DDD)

## Architecture Options

During the interactive setup, you'll choose between two architectural approaches:

### 🏗️ Minimal Architecture
**Best for**: Small to medium projects, APIs, microservices, rapid prototyping

- Simple, flat structure
- Request handlers in `Application/Handler/`
- Straightforward and easy to understand
- Quick to get started

### 🎯 Hexagonal Architecture (Ports & Adapters / DDD)
**Best for**: Complex domains, large teams, long-term maintainability

- Domain-Driven Design with clear layer separation
- Business logic independent of framework
- Modular structure (Core, HealthCheck, Article example modules)
- Ports & Adapters pattern
- Comprehensive ARCHITECTURE.md guide included

**After setup**, your project will have an architecture-specific README with detailed guidance for your chosen approach.

## Prerequisites

- Docker and Docker Compose

## Getting Started

### With Composer (One Command)

```bash
composer create-project methorz/mezzio-hexagonal-skeleton my-project
```

> **Note:** If you have PHP < 8.5.13 on your host machine, use:
> ```bash
> composer create-project methorz/mezzio-hexagonal-skeleton my-project --ignore-platform-req=php
> ```
> This is safe because everything runs in Docker with PHP 8.5.13.

That's it! The setup will automatically:
- Run the interactive package installer
- Install all dependencies via Docker
- Build and start containers
- Launch your application at **http://localhost:8081**

**No PHP required on your host machine** - everything runs in Docker!

### Without Composer (Two Commands)

```bash
git clone https://github.com/MethorZ/mezzio-hexagonal-skeleton.git my-project
cd my-project
./setup.sh
```

Same automated process runs from here. Visit **http://localhost:8081** when complete.

## What Happens During Setup

The setup process is fully automated:

1. **Architecture selection** - Choose between Minimal or Hexagonal architecture
2. **Interactive package selection** - Choose which optional packages to install (Monolog, Validator, Database, etc.)
3. **Package configuration** - ConfigProviders and middleware automatically registered
4. **Dependency installation** - Selected packages installed via Docker
5. **Docker image building** - Custom PHP 8.5 + Nginx images built
6. **Container startup** - Application containers started
7. **Development mode** - Development environment configured
8. **Verification & cleanup** - Setup verified, then setup files automatically removed

After successful setup, the project is production-ready with no setup artifacts left behind.

### Daily Development

```bash
make start         # Start containers
make stop          # Stop containers
make shell         # Access backend shell
make logs-f        # View logs
make cs-fix        # Run code style fixes
make quality       # Run all quality checks
```

**Application URL**: http://localhost:8081

### Troubleshooting

If setup fails:
- Setup files are **kept** for debugging
- Check logs: `make logs` or `docker compose logs`
- After fixing issues, retry: `./setup.sh`
- If setup succeeds on retry, files are cleaned up automatically

## Optional Packages

The skeleton includes an **interactive installer** that prompts for optional packages when you create a new project. The installer will:

- Ask which packages you want to install
- Update `composer.json` with your selections
- Copy relevant configuration files
- Remove itself from your new project

### Core Infrastructure
- **Monolog** - Application logging
- **Symfony Validator** - Request validation with attributes
- **Symfony Cache** - Redis, APCu, filesystem caching
- **Symfony Console** - CLI command support

### MethorZ Packages
- **methorz/http-dto** - Auto-map JSON requests to typed PHP objects
- **methorz/http-problem-details** - RFC 7807 JSON error responses
- **methorz/http-request-logger** - HTTP request/response logging middleware
- **methorz/http-cache-middleware** - HTTP caching with ETag/304
- **methorz/openapi-generator** - Auto-generate OpenAPI/Swagger docs

### Database Layer
- **methorz/swift-db** - High-performance MySQL layer with Laravel-style query builder
  - Bulk operations, master/slave support, query builder
  - See: https://github.com/MethorZ/swift-db

### Adding Packages Later

To add packages after initial setup:

```bash
# From project root
make shell
# Inside container:
composer require methorz/swift-db
```

## Project Structure

The project structure depends on your architecture choice:

- **Minimal**: Simple `backend/src/App/Application/` structure
- **Hexagonal**: Modular structure with `Core/`, `HealthCheck/`, `Article/` modules

**Example (Minimal Architecture)**:
```
project/
├── backend/
│   ├── src/
│   │   └── App/                    # Application module
│   │       └── Application/
│   │           ├── Config/         # ConfigProvider
│   │           └── Handler/        # HTTP handlers
│   ├── config/                     # Configuration files
│   ├── public/                     # Web root
│   ├── composer.json
│   ├── phpstan.neon
│   ├── phpcs.xml.dist
│   └── phpunit.xml.dist
├── docker/                         # Docker configuration
├── docker-compose.yml
├── Makefile
└── README.md
```

See your architecture-specific README after project creation for detailed structure documentation.

## Command Reference

All commands run inside Docker containers - no PHP required on your host machine!

```bash
make help          # Show all available commands
make start         # Start development environment
make stop          # Stop containers
make restart       # Restart containers
make shell         # Access backend shell (inside container)
make logs          # View container logs
make logs-f        # Follow container logs
make cs-check      # Check code style (PSR-12)
make cs-fix        # Auto-fix code style issues
make analyze       # Run PHPStan (level 9)
make phpunit       # Run PHPUnit tests
make quality       # Run all quality checks (style + analysis + tests)
```

## Adding Your Code

1. Add handlers to `backend/src/App/Application/Handler/`
2. Register routes in `backend/src/App/Application/Config/ConfigProvider.php`
3. Add services and factories as needed

Example handler:

```php
<?php

declare(strict_types=1);

namespace App\Application\Handler;

use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class MyHandler implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return new JsonResponse(['message' => 'Hello World']);
    }
}
```

## Configuration

Configuration is aggregated in `backend/config/config.php`:

- `config/environment/{development,testing,production}.php` - Environment settings; exactly one is loaded, selected by `APP_ENV` (default `production`)
- `config/autoload/*.global.php` - Settings for all environments
- `config/autoload/local.php` - Local overrides (not committed, copy from `local.php.dist`)
- `config/development.config.php` - Development mode (`composer development-enable`), enables `debug` and disables the config cache

### Secrets and Security Settings

- **Development**: `setup.sh` writes `.env` with generated database passwords and a generated `JWT_SECRET`, unique per project. `docker-compose.yml` has no default passwords and refuses to start without them. The database reads its passwords only when its volume is created: if you change them later, recreate the volume (`make clean`) or change them in MySQL too. `.env` files from older versions with `root` / `app_password` trigger a warning in `setup.sh`.
- **Production**: `docker-compose.prod.yml` reads `.env.prod`, never the development `.env`. Copy `.env.prod.example` to `.env.prod` (git-ignored), set every value, then run `make deploy-prod` or `docker compose --env-file .env.prod -f docker-compose.prod.yml up -d`. Missing database values stop compose with an error, and so does a missing `DEPLOY_ENV` (set only in `.env.prod`), which catches a run without `--env-file .env.prod`.
- **Production container**: the image contains no Composer and runs supervisord, PHP-FPM and nginx as `www-data` (nginx on port 8080, which `BACKEND_PORT` maps to). `docker-compose.prod.yml` makes the root filesystem read-only, drops all capabilities and sets `no-new-privileges`. Writable are only `backend/data` (volume `backend_data_prod`, for example `data/articles.json`), `data/cache` (emptied on every start), `/tmp` and the log directories.
- **Error details**: the production image sets `APP_ENV=production`. The last-resort error output of `public/index.php` shows the exception message, file and trace only when `APP_ENV=development`.
- **CORS** (`mezzio/mezzio-cors`): `CORS_ALLOWED_ORIGINS` is an explicit comma-separated list (e.g. `https://app.example.com`). Unset or empty allows no cross-origin access. Credentials are allowed only when every entry is an exact origin: mezzio-cors matches entries as `fnmatch()` patterns, so `*` or any entry containing `*`, `?`, `[` or `\` turns credentials off. CORS and `OPTIONS` preflights are handled only by the application; do not add CORS headers in Nginx.
- **Authentication** (hexagonal example): `POST`, `PUT` and `DELETE /articles` set the route option `'auth' => ['required' => true]`. `methorz/jwt-auth-middleware` enforces it (it accepts only the keys `required` and `scopes`) and needs `JWT_SECRET` (HS256) or `JWT_PUBLIC_KEY_PATH` (RS256). Without the middleware these routes are **not** protected: install it or add your own authentication. Authentication failures answer 401 (403 for missing scopes), with or without `methorz/http-problem-details`: `jwt-auth.global.php` maps the JWT exceptions in `error_handler.status_map` (class or parent class => status 400-599, first match wins) for the skeleton's JSON error handler and in `problem_details.exception_map` for problem details. The installer pipes the middleware in `backend/config/pipeline.php` after `RouteMiddleware` and the implicit HEAD/OPTIONS middleware, immediately before `DispatchMiddleware`; keep it there if you edit the pipeline, or `HEAD` requests to protected `GET` routes skip the token check.

## Quality Tools

All quality tools are pre-configured and ready to use:

- **PHPStan** - Level 9 static analysis
- **PHP_CodeSniffer** - PSR-12 code style checking
- **PHP Code Beautifier** - Automatic code style fixing
- **PHPUnit** - Unit testing framework

**Run quality checks:**

```bash
make quality
```

This runs: code style check → static analysis → unit tests (all inside Docker)

## Docker Services

- **Backend**: PHP 8.5-FPM + Nginx (Port 8081)
- **Database**: MySQL 8.4 LTS (Port 33060, reachable from this machine only) - optional

### Container Naming

Docker Compose automatically names containers based on your project folder name:
- If your project is in `my-project/`, containers will be named `my-project-backend-1` and `my-project-database-1`
- This allows multiple projects to run simultaneously without conflicts

### Port Configuration

Each project needs unique ports if running multiple projects simultaneously. Edit your `.env` file:

```bash
BACKEND_PORT=8081  # Change to 8082, 8083, etc. for other projects
DB_PORT=33060      # Change to 33061, 33062, etc. for other projects
```

### Upgrading from MySQL 8.0

MySQL 8.0 and Percona Server 8.0 reached end of life in April 2026. If you move an existing project to the 8.4 images, its data volume is upgraded in place on the first start and cannot be downgraded again, so back it up first:

```bash
docker compose exec -T database sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --all-databases --single-transaction' > backup.sql
```

For the production stack, use `docker compose --env-file .env.prod -f docker-compose.prod.yml exec -T database ...`.

**Development** (`docker-compose.yml`): change the image to `mysql:8.4` and start it. No further steps are needed for users with the default authentication plugin.

**Production** (`docker-compose.prod.yml`): the old configuration set `--default-authentication-plugin=mysql_native_password`. That option no longer exists in 8.4 (the server does not start with it), and 8.4 does not load the plugin, so users created with it cannot log in, although the healthcheck still reports healthy.

1. While 8.0 is still running, switch every such user (as root):

   ```sql
   ALTER USER 'root'@'localhost' IDENTIFIED WITH caching_sha2_password BY '<root password>';
   ALTER USER 'root'@'%' IDENTIFIED WITH caching_sha2_password BY '<root password>';
   ALTER USER '<DB_USER>'@'%' IDENTIFIED WITH caching_sha2_password BY '<DB_PASSWORD>';
   ```

2. Change the image to `percona/percona-server:8.4`, remove `--default-authentication-plugin`, and replace `--innodb_log_file_size=128M` with `--innodb_redo_log_capacity=256M`.

If you already started 8.4 and logins fail, add `--mysql-native-password=ON` to `command`, run the statements above, then remove the flag again.

## License

BSD 3-Clause License - see [LICENSE.md](LICENSE.md)

---

**Built with Mezzio and modern PHP practices**
