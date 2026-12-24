# Project Structure

## Top-level layout

```
SMARTAN/
├── app/                  # PHP application code
├── bootstrap/            # Laravel bootstrap and cache
├── config/               # Laravel config files
├── database/             # Migrations, factories, seeders
├── public/               # Web root (index.php, compiled assets)
├── resources/            # Views, CSS, JS source
├── routes/               # Route definitions
├── storage/              # Logs, cache, uploaded files
├── tests/                # PHPUnit test suites
└── vendor/               # Composer dependencies (do not edit)
```

## `app/` — Application Code

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php              # Login / logout
│   │   ├── AdminVerificationController.php # Account approval
│   │   ├── Admin/
│   │   │   ├── AdminDashboardController.php
│   │   │   └── DisputeController.php
│   │   ├── Petani/
│   │   │   ├── StockController.php
│   │   │   └── OrderController.php
│   │   ├── Pengantar/
│   │   │   └── ShipmentController.php
│   │   └── Pengepul/
│   │       ├── CatalogController.php
│   │       └── QcController.php
│   └── Middleware/
├── Models/               # Eloquent models (UUID PKs throughout)
└── Services/
    ├── EscrowService.php           # Wallet lock/release/refund
    ├── ShrinkageService.php        # QC evaluation logic
    └── OrderTransactionService.php # Order state transitions
```

Controllers are grouped by role in subdirectories. Business logic lives in `app/Services/`, not in controllers.

## `resources/views/` — Blade Templates

```
resources/views/
├── admin/
│   ├── dashboard/
│   └── disputes/
├── auth/           # login, pending-approval
├── pengepul/
│   ├── catalog/
│   └── qc/
└── petani/
    ├── orders/
    └── stocks/
```

Views mirror the controller grouping by role.

## `routes/web.php`

Single route file. Routes are grouped by role with prefixes and middleware:
- `/admin/*` — guarded by `can:access-admin`
- `/petani/*`, `/pengantar/*`, `/pengepul/*` — guarded by `verified.account` middleware

## `database/`

```
database/
├── factories/     # Model factories for testing
├── migrations/    # Chronological schema migrations
└── seeders/       # UserSeeder provides four demo accounts
```

## Key Conventions

- **All primary keys are UUIDs** (`$keyType = 'string'`, `$incrementing = false`). The UUID is auto-generated in `boot()` via `Str::uuid()`. Apply this pattern to every new model.
- **All balance/stock mutations use `DB::transaction()` and `lockForUpdate()`** to prevent race conditions.
- **Service classes** (`EscrowService`, `ShrinkageService`, `OrderTransactionService`) own the business logic; controllers call services and return responses.
- **Shipment status changes must be logged** to `ShipmentLog` with actor, old status, new status, and optional notes.
- Route names follow the convention `{role}.{resource}.{action}` (e.g. `petani.stocks.index`, `admin.disputes.resolve`).
- 4-space indentation, UTF-8, LF line endings (enforced by `.editorconfig`).
