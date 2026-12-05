# AGENTS.md — Cross-Agent Instructions for Bagisto 2.4.x

## Do Not Edit

- `vendor/`, `node_modules/`, `composer.lock`, `package-lock.json`
- `public/themes/*/build/` — Vite build output
- `storage/` — runtime caches, logs, compiled views
- `*.hot` files — Vite HMR markers
- `packages/Webkul/*/src/Resources/assets/` — only edit if working on frontend; always run `npm run build` from the respective package directory after

## Repository Map

```
├── app/                        # Thin Laravel app shell (middleware, providers)
├── bootstrap/
│   ├── app.php                 # Middleware, exceptions, routing
│   └── providers.php           # All service provider registrations
├── config/
│   ├── concord.php             # Concord module (model proxy) registrations
│   ├── themes.php              # Shop + Admin theme config (Vite paths)
│   ├── elasticsearch.php       # Elasticsearch connection
│   └── ...                     # Standard Laravel configs
├── database/
│   ├── migrations/             # App-level migrations
│   └── seeders/
├── packages/Webkul/            # ★ All Bagisto packages live here (40 packages)
│   ├── Admin/                  # Admin panel (controllers, views, DataGrids, reporting, e2e-pw tests)
│   ├── Shop/                   # Customer storefront (controllers, views, e2e-pw tests)
│   ├── Core/                   # Helpers, models, jobs, listeners, exchange rates
│   ├── Product/                # Product models, types, indexers, repositories
│   ├── Sales/                  # Orders, invoices, shipments, refunds
│   ├── Checkout/               # Cart, checkout flow
│   ├── Customer/               # Customer models, auth
│   ├── Category/               # Category tree (nested set)
│   ├── Attribute/              # EAV attribute system
│   ├── Payment/                # Base payment classes (CashOnDelivery, MoneyTransfer)
│   ├── Paypal/                 # PayPal integration
│   ├── Stripe/                 # Stripe integration
│   ├── Razorpay/               # Razorpay integration
│   ├── PayU/                   # PayU integration
│   ├── Shipping/               # Base shipping carriers
│   ├── Inventory/              # Stock management
│   ├── CartRule/               # Cart promotion rules
│   ├── CatalogRule/            # Catalog price rules
│   ├── Tax/                    # Tax calculation
│   ├── DataGrid/               # Admin data table component
│   ├── DataTransfer/           # Import/export
│   ├── CMS/                    # CMS pages
│   ├── Marketing/              # SEO, URL rewrites, search terms, campaigns
│   ├── Theme/                  # Theme management
│   ├── MagicAI/                # AI features (Laravel AI SDK)
│   ├── Notification/           # Notifications
│   ├── BookingProduct/         # Booking product type
│   ├── Rule/                   # Shared rule engine base
│   ├── User/                   # Admin user management
│   ├── Installer/              # Installation wizard
│   ├── SocialLogin/            # OAuth social login
│   ├── SocialShare/            # Social sharing
│   ├── Sitemap/                # XML sitemap generation
│   ├── GDPR/                   # GDPR compliance
│   ├── RMA/                    # Return merchandise authorization
│   ├── FPC/                    # Full page cache
│   ├── ImageCache/             # Image caching/resizing
│   ├── DebugBar/               # Debug toolbar
│   ├── BreezeFront/            # Breeze frontend theme
│   └── NewTheme/               # New theme scaffold
├── routes/
│   ├── web.php                 # Minimal — packages define their own routes
│   └── console.php
├── tests/
│   └── Pest.php                # Pest configuration binding test cases to packages
├── phpunit.xml                 # Test suites per package
├── pint.json                   # Pint config (preset: laravel)
├── vite.config.js              # Root Vite config
└── docker-compose.yml          # Sail: MySQL 8, Redis, Elasticsearch 7.17, Kibana, Mailpit
```

## Package Internal Structure

Every package in `packages/Webkul/{Name}/src/` follows:

```
├── Config/                     # admin-menu.php, system.php, acl.php, carriers.php, etc.
├── Contracts/                  # Interfaces for each model
├── Database/
│   ├── Migrations/
│   ├── Factories/
│   └── Seeders/
├── DataGrids/                  # DataGrid classes (extends Webkul\DataGrid\DataGrid)
├── Http/
│   ├── Controllers/
│   ├── Middleware/
│   └── Requests/               # Form Request validation classes
├── Jobs/
├── Listeners/
├── Models/                     # Eloquent models + Proxy classes
├── Observers/
├── Providers/
│   ├── {Name}ServiceProvider.php
│   └── ModuleServiceProvider.php  # Concord model registration
├── Repositories/               # Prettus L5 repositories
├── Resources/
│   ├── assets/                 # JS, CSS, images (Vite-compiled)
│   ├── lang/{locale}/          # 21 locales
│   └── views/
├── Routes/
│   ├── admin-routes.php
│   └── shop-routes.php
└── Type/                       # (Product package) Product type classes
```

## Key Architecture Patterns

- **Concord Module System**: Models registered in each package's `ModuleServiceProvider`, wired via `config/concord.php`. Every data entity has a Contract (interface), Model, and Proxy (three-component system).
- **Repository Pattern**: All DB access through repositories extending `Webkul\Core\Eloquent\Repository` (Prettus L5). Repository `model()` returns the Contract class, not the Model.
- **Path Repositories**: `composer.json` uses `"type": "path"` for `packages/*/*`, packages are symlinked — no `composer update` needed for package code changes. Run `composer dump-autoload` after adding new packages.
- **Service Providers**: Each package has a main ServiceProvider (routes, views, translations, migrations, config) registered in `bootstrap/providers.php`.
- **Dual Route Files**: Admin routes (`['web', 'admin']` middleware, `config('app.admin_url')` prefix) and Shop routes (`['web', 'locale', 'theme', 'currency']` middleware).
- **21 Locales**: ar, bn, ca, de, en, es, fa, fr, he, hi_IN, id, it, ja, nl, pl, pt_BR, ru, sin, tr, uk, zh_CN. Translation changes must be applied to ALL locale files. Verify with `php artisan bagisto:translations:check`.

## Commands

### Testing
```bash
# Pest (PHP)
php artisan test --compact                              # Run all tests
php artisan test --compact --filter=testName             # Run specific test
php artisan test --compact packages/Webkul/Admin/tests   # Run package tests

# Playwright (E2E) — Admin (run from packages/Webkul/Admin)
cd packages/Webkul/Admin && npm install && npx playwright install --with-deps chromium
cd packages/Webkul/Admin && npx playwright test --config=tests/e2e-pw/playwright.config.ts

# Playwright (E2E) — Shop (run from packages/Webkul/Shop)
cd packages/Webkul/Shop && npm install && npx playwright install --with-deps chromium
cd packages/Webkul/Shop && npx playwright test --config=tests/e2e-pw/playwright.config.ts
```

### Code Style
```bash
vendor/bin/pint --dirty          # Fix changed files only
vendor/bin/pint                  # Fix all files
vendor/bin/pint --test           # Check only (CI uses this)
```

### Frontend (run from within each package: Admin, Shop, or Installer)
```bash
cd packages/Webkul/Admin && npm install && npm run build    # Admin production build
cd packages/Webkul/Shop && npm install && npm run build     # Shop production build
cd packages/Webkul/Admin && npm run dev                     # Admin dev server with HMR
cd packages/Webkul/Shop && npm run dev                      # Shop dev server with HMR
```

### Database
```bash
php artisan migrate              # Run migrations
php artisan db:seed              # Seed database
```

## CI Workflows (.github/workflows/)

| Workflow | Trigger | What it does |
|----------|---------|--------------|
| `pest_tests.yml` | push, PR | Installs Bagisto, runs `vendor/bin/pest` |
| `pint_tests.yml` | push, PR | Runs `pint --test` (style check) |
| `admin_playwright_tests.yml` | push, PR | Admin E2E tests |
| `shop_playwright_tests.yml` | push, PR | Shop E2E tests |
| `translation_tests.yml` | push, PR | Translation key consistency |

## Safety Rails

- **Never modify `bootstrap/providers.php` or `config/concord.php`** without understanding the full provider chain — removing a provider breaks the entire module.
- **Translations are 21 files per key.** Missing a locale will fail CI. When adding/removing translation keys, hit all 21 files.
- **Pint must pass.** Run `vendor/bin/pint --dirty` before finalizing any PHP change.
- **Tests must pass.** Run affected package tests after changes. Do not delete tests without approval.
- **Do not add/remove composer dependencies without approval.**
- Payment amounts must use the currency of the source total, not a display label. Recognize `TMN`, `IRT`, and `TOMAN` as toman; send explicit rial amounts and `IRR` to Zarinpal, verify the same rial amount, and retain order/accounting amounts in their original currency. Cover normal and split-credit payments with mocked request/verify assertions, including unchanged IRR totals.
- **Do not create documentation files unless explicitly requested.**

## Production Deployment and Cron Commands

- Whenever adding or changing a database migration, write its equivalent MySQL/MariaDB SQL in the project-root file `migration_query` (exact filename, no extension). Preserve unapplied entries and label each block with its migration filename. Include table-prefix assumptions and, for manual application, record a successfully applied migration in Laravel’s `migrations` table so a later `artisan migrate` does not repeat it. Never claim the SQL ran on the server without observing execution.

- Before proposing server commands, read the actual scripts and trace the complete path: fetch, merge, deployment, migrations, cache refresh, and worker restart. Git pull alone does not guarantee deployment. Inspect available local scripts and publish-tag source/destination mappings before asking the user to paste them. For FTP rollback reports, distinguish timestamp restoration from content restoration using a uniquely marked test file and a fresh remote read; do not infer permissions or automatic rollback from an IDE success message alone.
- For migration questions since a named commit, inspect migration changes across the entire requested commit range and report the endpoints. Do not infer a broken site or propose deployment work when the user only asks whether migrations changed.
- Automatic pull scripts must explicitly invoke the deployment script that runs migrations. Do not rely solely on an implicit Git hook. Prevent the hook and explicit call from deploying twice.
- Check failure behavior for unavailable GitHub, no new commits, local changes or diverged branches, and failed deployment or migrations. A failed deployment must remain retryable even when the next fetch has no new commits. Never automatically reset, clean, or overwrite live changes.
- Preserve existing cron jobs, prevent overlapping runs, bound network operations, and record execution output. Do not put a timeout around a deployment that could interrupt a migration.
- For installing or repairing server automation, provide one complete replacement command block rather than requiring the user to assemble fragments, unless they explicitly request a diff.
- State exactly what was verified locally and what actually ran on the server. Never claim server deployment or migration success without observing its result; identify any untested assumptions.
- FTP patches that introduce a named route must include the route definition, controller actions, repository methods, and required migrations together. Check the dependency set against the target baseline and explain route-cache invalidation separately; verify both named-route generation and an actual API response before delivery. A theme-only ZIP must not be presented as a complete first deployment when it depends on new backend routes.
- After an empty-file FTP deployment, freshly download and compare the affected remote Blade files with the intended local content before clearing view caches. Clear compiled views after restoring all source files; an earlier clear can regenerate an empty cached template, especially when FTP preserves older timestamps. Verify a fresh HTTP response contains the expected nonempty HTML; status 200 alone is insufficient.
- Ship Vite manifests and every referenced hashed asset in the same commit. Verify the committed snapshot (including newly generated, untracked files), not just the working tree. Deployment must verify package assets before publishing, publish them before warming caches, and verify public assets afterward. For live CSS checks, require `Content-Type: text/css`; a 200 response containing Laravel HTML is a missing asset, not success.

## Learn from Corrections Without Being Asked

- When the user corrects a substantive mistake, or an omitted check causes a meaningful problem, proactively update this project's existing AGENTS.md during the same task, before the final response. Do not wait for the user to request documentation or repeat the correction.
- Record the reusable cause, a concrete preventive action, and how to verify it. Check existing instructions first and strengthen or consolidate them instead of adding duplicates. Keep entries concise and relevant to this repository; do not store secrets, blame, conversation transcripts, or temporary incident details.
- Apply the new rule to the current repair and briefly report what was recorded. Recording a lesson does not replace fixing and verifying the actual problem, and does not justify claiming that future mistakes are impossible.

## Storefront Text Layout

- Duplicated product carousels must keep category, collection, and count settings independent. Apply product priority and collection ranking before pagination, and use an exact bounded carousel limit instead of listing toolbar presets. Verify two instances, live settings refetch, and actual discount/sales/view data; repeated section wrappers must not duplicate HTML IDs. Keep scrollable carousel arrow buttons directly below “view all”, visible and operable in both standard and featured sections at phone, tablet, and desktop widths. Preserve a visible “view all” link beside the heading at mobile and desktop widths, pointing to that instance’s selected category URL; verify the destination after changing category and duplicating sections.
- A fixed tablet-width storefront does not change viewport media queries. Keep search/category grids at two shrinkable columns in the tablet shell, constrain filter-sidebar width, and size product-gallery slides and swipe offsets from the gallery’s measured width. Verify search, category, product images and full details at equal shell widths inside 1060/1440/1920/2560px windows, including multiple-image swipes and live resizing. Keep checkout columns, saved-address cards, carousel card widths and the active hero track tied to content width; body max-width alone is insufficient. Verify fresh entry and live resizing across 768/1024/1060px and wide desktop, with populated carts and real sliders (including autoplay and image failures). Keep the shared header visible on entry and final checkout actions clear of fixed navigation and support widgets. Checkout item summaries must bind actual unit price, quantity, and line total explicitly; do not rely on translated labels containing price/quantity placeholders. Verify rendered values against CartItemResource for ordinary and packaged items and each tax display mode. Only move product purchase controls into the fixed bar for mobile (up to 980px); retain inline cart and quantity controls on desktop. Use one quantity field moved between the two locations, preserving its value on resize, and match the mobile quantity control’s white rounded styling and height to the purchase button. Verify fresh desktop entry, mobile entry, and live resizing in both directions; default configurable attributes to the first compatible saleable combination, and verify actual FormData plus centered validation feedback when a required selection is absent.
- Homepage title and SEO meta tags must use the current channel’s localized `home_seo` fields from Admin → Settings → Channels; never hardcode brand copy in the theme. Verify rendered title, description, and keywords with custom values, including HTML escaping.
- For product title wrapping, verify computed styles inside the actual mobile carousel as well as the category grid: carousel `white-space: nowrap` can be inherited, and grid tracks can expand to text width. Use normal whitespace, shrinkable tracks, and an overflow-wrap fallback; remove line clamping when the full title is requested. Check long Persian titles and unbroken codes at mobile and desktop widths, then build and publish the theme assets and verify the served CSS.
- In Blade-hosted Vue templates, use `v-on:error` for image error handlers because `@error` is a Blade validation directive. Verify an HTTP 200 render and production Vue compilation before checking layout.
- Size the category directory to the measured top edge of the mobile bottom navigation instead of subtracting fixed padding. Guard optional template refs before observing them; verify the workspace bottom meets the navigation top after header changes and viewport resizing.
- Product listings in search and category pages need bottom clearance for the measured fixed navigation height plus a small gap. Verify the final load-more button is entirely clickable at the bottom of the page; keep this clearance scoped to listings so the full-height category directory stays flush with navigation. Cart, checkout, and account layouts also need clearance based on the measured navigation height; verify their final action buttons remain above the navigation at maximum scroll, including layouts without a footer. A package build alone does not update the running site: publish `shamim-digi-mobile-assets`, verify the served manifest/hash and CSS Content-Type, then inspect the final buttons in the actual browser before reporting a layout fix as complete.
- Image optimization must keep processed output cached with source/config/filter invalidation and a generation lock. Verify warm requests skip transformation, conditional ETags return an empty 304, and broken sources recover. Lazy images must preload near the viewport, support non-lazy and changing sources, disconnect observers, and show a bounded fallback on errors.

## Validation Checklist (Before Marking Complete)

1. `vendor/bin/pint --dirty` — no style violations
2. `php artisan test --compact` — affected tests pass
3. `php artisan bagisto:translations:check` — translation keys exist in all 21 locale files (if changed)
4. No `env()` calls outside `config/` files
5. New models have Contract + Model + Proxy + Repository
6. New packages registered in `bootstrap/providers.php` and `config/concord.php`
