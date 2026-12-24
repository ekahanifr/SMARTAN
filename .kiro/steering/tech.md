# Tech Stack

## Backend
- **PHP ^8.2** / **Laravel 12.x**
- **SQLite** (default dev), compatible with MySQL/PostgreSQL
- **Laravel Pint** for PHP code style (PSR-12 based)
- **PHPUnit 11** for testing

## Frontend
- **Blade** templates (server-rendered)
- **Tailwind CSS v4** (via `@tailwindcss/vite` plugin — no config file, uses CSS-first config)
- **Vite 7** with `laravel-vite-plugin` for asset bundling
- **Axios** available globally via `resources/js/app.js`

## Key Packages
| Package | Purpose |
|---|---|
| `laravel/tinker` | REPL for debugging |
| `laravel/pail` | Real-time log viewer |
| `laravel/sail` | Docker-based local environment |
| `fakerphp/faker` | Factory data generation |

---

## Common Commands

### Full setup (first run)
```bash
composer run setup
```
Runs `composer install`, copies `.env`, generates app key, runs migrations, `npm install`, and `npm run build`.

### Start development servers (all-in-one)
```bash
composer run dev
```
Concurrently starts: PHP dev server, queue listener, Pail log viewer, and Vite HMR.

### Run tests
```bash
composer run test
# or
php artisan test
```

### Database
```bash
php artisan migrate          # run migrations
php artisan migrate:fresh --seed  # reset and seed
php artisan db:seed          # seed only
```

### Assets
```bash
npm run dev    # Vite dev server with HMR
npm run build  # production build
```

### Code style
```bash
./vendor/bin/pint            # auto-fix PHP style
```
