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

## Plan pricing cache

Plan pricing lookups use Laravel's cache-aside `Cache::remember()` with a 10-minute TTL. The cache key includes both merchant and plan IDs (`merchant:{merchantId}:plan:{planId}:pricing`) so a plan's cached details are tenant-scoped. Set `PLAN_PRICING_CACHE_STORE=failover` to use Redis first and Laravel's process-local array store when Redis is unavailable. Configure `REDIS_HOST`, `REDIS_PORT`, and `REDIS_PASSWORD` for Redis; local development can use `PLAN_PRICING_CACHE_STORE=array` when Redis is not running.

The plan show endpoint fills this cache. Successful plan updates and deletions forget that merchant-specific key after the database write succeeds; rejected or failed writes leave the existing value untouched. New subscriptions deliberately read pricing directly from the database rather than this cache, then save the selected plan's name, price, billing cycle, included units, and overage rate in `subscriptions.pricing_snapshot`. Existing subscriptions therefore retain their original terms after a plan changes. Existing invoices and invoice items keep their recorded amounts and unit prices; plan cache invalidation does not rewrite invoice history.

## Billing and merchant isolation

### Daily usage aggregation

Usage events are recorded in `usage_events`, including the event's `usage_date` and a nullable `aggregated_at` marker. The scheduled `usage:aggregate` command runs daily at 00:10 for the previous calendar day. It dispatches `AggregateDailyUsageJob`; it does not aggregate records in the scheduler process itself.

Run aggregation manually:

```sh
# Aggregate yesterday
php artisan usage:aggregate

# Aggregate a specific calendar day
php artisan usage:aggregate 2026-12-25
```

The date argument must use `YYYY-MM-DD`. The job processes unaggregated events for that day in ID-ordered chunks. `USAGE_AGGREGATION_CHUNK_SIZE` controls the chunk size and defaults to 5,000. For each chunk, it groups quantities by merchant, customer, subscription, and usage date, then upserts the totals into `daily_usages`. If a daily row already exists, the new quantity is added to its total. The raw events are marked with `aggregated_at` in the same database transaction as the upsert, so a committed chunk is not counted again on retry. Row locks protect selected events from concurrent aggregation jobs.

### Invoice generation

The scheduled `invoices:generate` command runs daily at 00:20. It selects active or cancelled subscriptions whose `billing_end` is before today and queues a `GenerateSubscriptionInvoice` job for each eligible cycle.

Run the dispatcher manually:

```sh
php artisan invoices:generate
```

For each subscription, the job:

1. Locks and reloads the subscription, and skips it if it is missing, ineligible, or its billing cycle has not ended.
2. Determines service dates within the cycle: service starts on the later of `billing_start` and `start_date`, and ends on the earlier of `billing_end` and `end_date` (if set). If there are no service days, no invoice is created.
3. Reads pricing from `subscriptions.pricing_snapshot` (falling back to the related plan only when the snapshot is absent).
4. Sums `daily_usages.total_units` and any still-unaggregated `usage_events.quantity` within the service dates. This lets billing include usage even if the aggregation job has not finished.
5. Calculates charges and creates the invoice and its line items in one transaction:

   ```text
   base amount     = base price × billable days ÷ cycle days
   overage units   = max(0, total usage − included units)
   overage amount  = overage units × overage rate
   total amount    = base amount + overage amount
   ```

   Day counts include both the first and last service dates. Monetary amounts are rounded to two decimal places. The invoice is inserted as `pending`, then marked `generated` in the same transaction.
6. Advances `billing_start` and `billing_end` to the next cycle after a successful invoice for an active subscription without an end date. Cancelled or ended subscriptions are not advanced.

The job uses database row locking and invoices have a unique subscription/billing-period constraint, making duplicate dispatches and retries safe. The invoice job retries up to three times, with 10- and 30-second backoffs. Active and cancelled subscriptions are billable; other statuses are not.

**Plan changes during a cycle:** A plan change updates the subscription's pricing snapshot immediately and records history, but invoice generation does not split a cycle by that history. The current snapshot is used for the entire completed cycle.

For local operation, run `php artisan schedule:work` and `php artisan queue:work` (the default queue connection is database). In production, run Laravel's scheduler every minute and keep queue workers running.

Authenticated API and dashboard users are assigned to a single merchant through `users.merchant_id`. The migration links existing users to merchants with matching email addresses; a new unlinked user can create their merchant through `POST /api/merchants`. Tenant middleware hides other merchants' records, and list/store operations are constrained to the authenticated merchant. Invoice reads are available at `GET /api/invoices` and `GET /api/invoices/{invoice}`.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
