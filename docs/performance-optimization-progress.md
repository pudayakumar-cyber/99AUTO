# Staging performance optimization progress

This branch ports the reviewed remote-database query optimizations to the separate staging repository. It is based on staging commit `60619bb` and does not merge production history or configuration.

## Included changes

- Opt-in, privacy-safe SQL request profiling. It is disabled by default.
- One bulk lookup for custom menu page slugs per request.
- Nested eager loading of product attributes and option prices for catalog, search suggestions, the initial homepage payload, campaign products, and related products.
- Regression checks for menu ID collection, profiler redaction, missing-page behavior, and relationship-loading declarations.

## Preserved staging differences

- No `.env` files are included.
- `core/config/database.php` is not changed by this branch.
- No database migrations are included.
- No production repository history or configuration is merged.
- No queue, tunnel, worker, payment, checkout, tax, stock, or order logic is changed.

## Verification required before production work

- [ ] Merge the staging PR only after review.
- [ ] Back up the current staging commit and modified `core/config/database.php`.
- [ ] Pull the staging branch without overwriting uncommitted server files.
- [ ] Run PHP syntax and focused PHPUnit checks.
- [ ] Clear view/application caches without running `config:cache` or `artisan optimize`.
- [ ] Verify homepage, menu URLs, catalog grid/list, search suggestions, product prices, option prices, currency, product detail, cart and login.
- [ ] Profile cold and warm homepage/catalog requests.
- [ ] Inspect Laravel and PHP-FPM logs for new exceptions.

## Profiling commands after staging deployment

```bash
cd /var/www/staging.99autoparts.ca/core
runuser -u apache -- php tools/profile-request.php /
runuser -u apache -- php tools/profile-request.php '/catalog?category=&search='
```

Reports are written under `storage/logs/performance/` and omit SQL bindings and raw request paths.

## Rollback

Record the pre-deployment staging commit. If verification fails, restore that commit while retaining the staging `.env`, `core/config/database.php`, tunnel configuration, and untracked server files. Clear only the same caches cleared during deployment.
