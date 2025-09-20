# Translation Management Service (Laravel 10)

API-driven service to store and serve translations for multiple locales with tags, secure token-based access, performant search, and a streaming JSON export.

## Features

- **Multi-locale translations** with future-proof schema: `translations`, `tags`, `tag_translation`.
- **Tagging** for context such as `mobile`, `desktop`, `web`.
- **CRUD + Search endpoints**: filter by locale, key prefix, content (FULLTEXT if MySQL supports it), and tags.
- **Streaming JSON export** endpoint with ETag and CDN-friendly Cache-Control.
- **Token authentication** via Laravel Sanctum.
- **OpenAPI/Swagger docs** via L5-Swagger at `/api/documentation`.
- **Performance**: indexed queries, cursor-based streaming, pagination, response-time tests.
- **Scalability**: command to generate 100k+ records quickly.

## Tech Stack

- Laravel 10, PHP 8.1+
- MySQL (recommended)
- Sanctum (token auth)
- L5-Swagger (OpenAPI docs)

## Getting Started

1) Install dependencies

```bash
composer install
```

2) Configure environment for MySQL (example)

Edit `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=translation_management_service
DB_USERNAME=root
DB_PASSWORD=
```

3) Run migrations and seed an admin user

```bash
php artisan migrate --force
php artisan db:seed --force
```

Seeds an admin:

- Email: `admin@example.com`
- Password: `password`

4) Serve the app

```bash
php artisan serve
```

## Authentication

Obtain a token:

```http
POST /api/auth/login
Content-Type: application/json

{
  "email": "admin@example.com",
  "password": "password",
  "device_name": "local"
}
```

Use the token in subsequent requests:

```
Authorization: Bearer <token>
```

## API Endpoints

- `POST /api/auth/login` — login and get token
- `POST /api/auth/logout` — revoke current token
- `GET /api/translations` — list/search (query: `locale`, `key`, `content`, `tags`, `per_page`)
- `POST /api/translations` — create
- `GET /api/translations/{id}` — view
- `PUT|PATCH /api/translations/{id}` — update
- `DELETE /api/translations/{id}` — delete
- `GET /api/export/{locale}` — stream export with optional `tags`, `namespace`, `group`

All except login require `Authorization: Bearer <token>`.

## Swagger / OpenAPI

- Generate docs: `php artisan l5-swagger:generate`
- Open UI: visit `http://localhost:8000/api/documentation`

## Generating Large Test Data (100k+)

Use the provided artisan command:

```bash
php artisan tms:generate 100000 --attach-tags --auto
```

Options:

- `--auto` enables adaptive batching to minimize memory usage (recommended).
- `--batch=<n>` sets the starting batch size (default 1000). Auto-mode adjusts up/down as needed.
- `--attach-tags` also generates pivot records to tag translations.

Examples:

```bash
# Safe start for most machines
php artisan tms:generate 100000 --attach-tags --auto --batch=600

# Constrained memory
php artisan tms:generate 100000 --attach-tags --auto --batch=300

# Temporarily raise memory limit and use a larger starting batch
php -d memory_limit=1G artisan tms:generate 100000 --attach-tags --auto --batch=800
```

Generated content is readable in English and meaningfully localized for other locales (fr, es, de, it, pt). English phrases are derived from keys/namespace/group; other locales use small word-level dictionaries for common UI terms.

## Performance Notes

- **Indexes**: `translations` has unique index on `(t_key, locale)`, index on `locale`, and attempts FULLTEXT on `content` when supported.
- **Search**: uses FULLTEXT where available, falls back to `LIKE` otherwise.
- **Export**: streams with `cursor()` and adds `ETag` plus `Cache-Control: public, max-age=0, must-revalidate` to support CDN revalidation.
- **Response targets**: CRUD/search under ~200ms; export under ~500ms for large sets (machine-dependent).
- **Generator**: inserts in micro-chunks and adapts batch size based on memory usage to handle 100k+ records on modest machines.

## Testing

Run the test suite:

```bash
php artisan test
```

Feature tests include basic performance assertions for search and export endpoints.

## Docker (Laravel Sail)

Basic Sail scaffolding is included. To start with MySQL:

```bash
composer require laravel/sail --dev
php artisan sail:install --with=mysql
./sail up -d
./sail artisan migrate --force
./sail artisan db:seed --force
```

Then access the app at `http://localhost` (depending on your Sail ports). Update `.env` to match Sail's MySQL credentials.

## Security

- All API endpoints are protected by Sanctum tokens except login.
- Request validation is enforced on create/update.
- Avoids exposing sensitive data.

## Design Choices

- **SOLID** via repository (`App\Repositories\...`) and service (`App\Services\...`) layers.
- **Scalability** with normalized schema and query indexes.
- **Maintainability** with request objects, controllers, and clear separation of concerns.

## License

MIT
