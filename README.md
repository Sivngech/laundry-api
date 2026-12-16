# Khmer Laundry API

Laravel 12 + Sanctum backend for the Khmer Laundry mobile app.

## Database

- The team schema (`Dump20261215.sql`) owns the 9 business tables: `addresses`, `migrations`,
  `notifications`, `order_items`, `order_status_histories`, `orders`, `payments`, `services`, `users`.
  Laravel migrations must never create, alter or drop them.
- Laravel migrations only add support tables: `password_reset_tokens`, `sessions`, `cache`,
  `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens`.
- Local development database: `khmer_laundry_local` (never the shared TiDB Cloud database).
- **Never run** against a team database: `migrate:fresh`, `migrate:refresh`, `migrate:reset`,
  `migrate:rollback`, `db:wipe`, `db:seed`.

## Authentication security

| Route | Limit |
|---|---|
| `POST /api/auth/login` | 5/min per email+IP, 30/min per IP |
| `POST /api/auth/register` | 5/min per IP |
| `POST /api/auth/forgot-password` | 3 per 10 min per email+IP, 20/hour per IP |
| `POST /api/auth/verify-code`, `POST /api/auth/reset-password` | 10/min per IP |

Password reset codes (4 digits, valid 10 minutes, stored only as a bcrypt hash):

- 5 incorrect codes lock password recovery for that email for 10 minutes and delete the code.
- Requesting a new code does not reset the counter or the lock; no code is sent while locked.
- A new code is not issued within 60 seconds of the previous one.
- Responses are identical whether or not the email is registered.
- Codes are never logged, and the email is sent synchronously (never queued).

Passwords: at least 8 characters with letters and numbers, at most 72 bytes
(bcrypt limit; about 24 Khmer characters). Tokens expire after 30 days.

## Password reset email (mail configuration)

- **Local development only:** `MAIL_MAILER=log` writes the whole email, *including the reset
  code*, to `storage/logs/laravel.log`. This is acceptable only on a developer machine.
- **Production must use a real mail provider** (for example SMTP, Amazon SES, Postmark or
  Mailgun), with a `MAIL_FROM_ADDRESS` on a domain you control (SPF/DKIM configured).
  If `APP_ENV=production` and `MAIL_MAILER` is `log` or `array`, the API refuses to issue
  reset codes (the response stays generic and an error is reported without the code).
- Production also requires `APP_ENV=production` and `APP_DEBUG=false`, and trusted proxies
  if the API runs behind a load balancer or reverse proxy (otherwise rate limits see one IP).

## Scheduler

Expired Sanctum tokens are pruned daily (`sanctum:prune-expired --hours=24`). Run
`php artisan schedule:work` locally, or a cron / Windows Task Scheduler entry running
`php artisan schedule:run` every minute in production.

---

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

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
