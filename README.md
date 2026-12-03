<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## TCMS development environment

This repository is initialized on Laravel 13 and uses Docker Compose for PHP-FPM, Nginx, and an isolated MySQL 8.4 database. The database is stored in a new Compose named volume; it does not connect to or alter host MySQL databases.

### First run

1. Copy `.env.example` to `.env` and set unique random values for `DB_PASSWORD` and `DB_ROOT_PASSWORD`.
2. Generate the Laravel application key with `docker compose run --rm --no-deps app php artisan key:generate`.
3. Build and start the services with `docker compose up -d --build`.
4. Apply migrations to this Compose database with `docker compose exec app php artisan migrate --force`.
5. Open <http://localhost:8080>. The optional Vite dev server can be started with `docker compose --profile dev up -d vite`; it is available at <http://localhost:5173>.

### Admin access

After the `is_admin` migration has been applied to the intended application database, create an administrator interactively with `docker compose exec app php artisan admin:create`. The command prompts for the name, email, and a confirmed password (minimum 12 characters); it has no default credentials. Sign in at `/admin/login`. Public registration is not available.

For local HTTP development, keep `SESSION_SECURE_COOKIE=false`. For an HTTPS deployment (including TLS terminated by a trusted reverse proxy), set `SESSION_SECURE_COOKIE=true` in that deployment's environment before starting the app container. This flag is passed to PHP-FPM by Compose and is not hardcoded on for local HTTP.

The current checkout already has a local ignored `.env` with generated credentials. Keep that file private and out of source control. Compose reads it at runtime; `.dockerignore` keeps it out of build contexts and image layers.

### Common commands

```sh
docker compose ps
docker compose logs -f app nginx db
docker compose stop
docker compose up -d --build
```

`docker compose down` removes containers and networks while preserving database and application volumes. Do not add `--volumes` when stopping the development stack; that deletes its persisted data.

To back up and restore the development database, create a private backup directory first:

```sh
mkdir -p backups
docker compose exec -T db sh -c 'exec mysqldump --single-transaction -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' > backups/tcms.sql
docker compose exec -T db sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < backups/tcms.sql
```

Protect backup files as sensitive data and store production backups outside the application host.

### Configuration file guide

- `Dockerfile` defines the PHP-FPM application image, Composer dependency stage, compiled Vite assets and optional Node development image.
- `compose.yaml` defines app, Nginx, MySQL, optional Vite, health checks, private networks and persistent named volumes.
- `.env.example` documents local runtime settings; `.env` holds private local values and is ignored by Git.
- `.dockerignore` excludes `.env`, Git data, local dependencies and build artifacts from Docker image contexts.
- `docker/nginx/default.conf` serves Laravel's `public` directory, forwards PHP requests to FPM and blocks dotfiles.
- `docker/php/zz-tcms.ini` sets PHP runtime limits and OPcache behavior for this environment.
- `package.json` and `package-lock.json` lock frontend dependencies and scripts; `vite.config.js` wires Laravel's asset plugin to Tailwind CSS.
- `resources/css/app.css` imports Tailwind CSS. The build uses system fonts and does not fetch font assets from a third party.

The application includes admin authentication and a database-backed dashboard. TCMS management modules beyond the dashboard remain out of scope for this phase.
