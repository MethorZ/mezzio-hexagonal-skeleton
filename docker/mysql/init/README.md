# MySQL init scripts (production)

`docker-compose.prod.yml` mounts this directory at `/docker-entrypoint-initdb.d` of the database
container. Files ending in `.sh`, `.sql` or `.sql.gz` run in alphabetical order, once, when the
data volume is created; other files (such as this README) are ignored.

Schema changes belong in Doctrine Migrations (`backend/migrations/`), which run on every backend start.
Never put passwords in files here: they are part of the repository.
