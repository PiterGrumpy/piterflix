# Piterflix Agent Notes

Laravel 9 + MySQL streaming site (Netflix clone). Server-rendered Blade views; Spanish is used for routes, methods, UI copy, and most table names.

## Setup and commands

- Install dependencies: `composer install` then `npm install` (or run `npm install` inside the container).
- `.env` is git-ignored; `.env.example` is the template. The local `.env` targets Sail (`DB_HOST=mysql`, `DB_USERNAME=sail`); for a local MySQL server use `DB_HOST=127.0.0.1` instead. If you create a new `.env` from the example, run `php artisan key:generate`.
- Sail is configured in `docker-compose.yml`: app (PHP 8.2), MySQL 8.4, Redis 8, Mailpit 1.34, Meilisearch 1.59, Selenium 4.54 and phpMyAdmin 5.2. Ports: app 80, Vite 5173, MySQL 3306, Redis 6379, Meilisearch 7700, Mailpit SMTP 1025 / UI 8025, phpMyAdmin 8080. `MAIL_HOST` must be `mailpit`.
- Start it with `docker compose up -d --build`; the Sail build context is `./vendor/laravel/sail/runtimes/8.2`, so run `composer install` first. On PowerShell, invoke Sail through `bash vendor/bin/sail ...` or use `php artisan` directly.
- PHP stays on 8.2: Laravel 9 does not officially support 8.3+, and this Sail version only bundles runtimes up to 8.2.
- Reset the database with `php artisan migrate:fresh --seed`. The seeders create rows unconditionally, so rerunning `db:seed` on an existing database duplicates data. Seeding requires network access and a valid `TMDB_API_KEY`.
- Frontend: `npm run dev` or `npm run build` (Vite entries are `resources/css/app.css` and `resources/js/app.js`). A build is required to serve the site: without `public/build/manifest.json` every page throws a Vite manifest exception.
- Tests: `php artisan test` or `vendor/bin/phpunit`; single test: `php artisan test --filter=ExampleTest`. PHPUnit uses `DB_DATABASE=testing` from `phpunit.xml`.
- Format PHP with `vendor/bin/pint`. There is no CI, PHPStan, Psalm, or pre-commit config.

## Architecture

- Authentication is account-level: the `web` guard uses `App\Models\Cuenta` (see `config/auth.php`). There is no `App\Models\User`.
- After login the user picks a profile (`Usuario`). The selected profile id is stored in session as `current_user`; its admin flag is stored as `isAdmin`. `App\Http\Middleware\CheckCurrentUser` auto-selects the account's first profile. Use `session('current_user')` for profile-scoped data; `Auth::user()` returns the `Cuenta`.
- Admin routes require the `admin_access` middleware, which checks `session('current_user')->isAdmin`. They live in `routes/admin/admin.php` and are included at the end of `routes/web.php`; new admin routes belong there under the `/admin` prefix.
- Movies and series share one `medias` table/model, distinguished by `tipo` (`pelicula`/`serie`). Use `Media::peliculas()` / `Media::series()`. Pivot tables are `generoMedias`, `interpretacion`, `direccion`, `favoritos`, `descargas`, and `reproducciones`; many migration/table names are Spanish.
- Trust migrations and models over `documentacion/bbdd.md` and `database/streaming-backup.sql`: both describe an older schema (`producto_audiovisual`, `actor`, `users`) that no longer matches the code.
- Public views extend `layouts.layout` and use Bootstrap 5 loaded from a CDN in `resources/css/app.css`; admin views extend `adminlte::page` from `jeroennoten/laravel-adminlte`.

## External data and gotchas

- TMDB settings live in `config/constants.php` and are read from `.env`: `TMDB_API_KEY`, `TMDB_API_URL` and `TMDB_API_IMG` (the local `.env` includes a key). `DataBaseController` calls TMDB in its constructor (`cargarGeneros`), and `AsignarGeneros` in `DatabaseSeeder` fetches genres for every seeded media. Seeding and the admin "add from API" features therefore require network access.
- Do not instantiate `DataBaseController` in unit tests: construction performs HTTP requests and database writes.
- The included Breeze-style tests are stale: `tests/Feature/Auth/*` and `tests/Feature/ProfileTest.php` reference the missing `App\Models\User` and routes/flows that no longer match `Cuenta` authentication. `ExampleTest` hits `/`, which queries `medias`, so the `testing` database must exist and be migrated; the suite is not a reliable green baseline.
- Admin test credentials from the seeders: `admin@admin.com` / `password` (also noted in `README.md`).
