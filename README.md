# php-micro-framework

![tests](https://github.com/Laskenta-Technologies-Limited/php-micro-framework/actions/workflows/ci.yml/badge.svg)
![php](https://img.shields.io/badge/php-8.1%2B-777BB4)
![dependencies](https://img.shields.io/badge/dependencies-none-brightgreen)
![shared hosting](https://img.shields.io/badge/shared%20hosting-friendly-success)

A tiny, secure PHP 8 micro framework for people who want structure without a 50 MB vendor folder. Router, middleware, PDO database layer, views, CSRF protection and validation in about 600 readable lines.

It runs on any cheap shared hosting plan (cPanel, Hostinger, Namecheap) with **no Composer and no command line**. Upload the files and go.

Built by [Laskenta Technologies Limited](https://laskentatech.pro). We use this structure for small business sites and internal tools.

## Features

* **Router** with parameters and regex constraints (`/users/{id:\d+}`), route groups, 404 and 405 handling
* **Middleware pipeline** for auth, CSRF, logging or anything else
* **Database** wrapper on PDO: prepared statements everywhere, insert, update, delete helpers, identifier checks, transactions. SQLite or MySQL
* **Views** as plain PHP templates with layouts and an `e()` escape helper
* **CSRF protection** for forms and AJAX (`X-CSRF-Token` header)
* **Validator** with `required`, `min`, `max`, `email`, `numeric`, `in` and `phone_ng` (Nigerian mobile numbers)
* **JSON API helpers** and automatic JSON for arrays returned from handlers
* **Security headers** and secure session cookies by default
* **Sample app:** a task manager with HTML pages and a REST API, including dark mode
* **11 tests** with a zero dependency runner, plus CI on PHP 8.1, 8.2 and 8.3

## Quick start

```bash
git clone https://github.com/Laskenta-Technologies-Limited/php-micro-framework.git
cd php-micro-framework
php -S localhost:8000 -t public public/index.php
```

Open http://localhost:8000. A SQLite database is created automatically in `storage/`.

## Deploy to shared hosting

1. Upload everything to your hosting account.
2. Point your domain (or subdomain) document root at the `public` folder. If you cannot change it, move the contents of `public` into `public_html` and change the `dirname(__DIR__)` paths in `index.php` so they point to the folder holding `bootstrap.php`.
3. Make sure `storage/` is writable.
4. For MySQL, set `DB_DSN`, `DB_USER` and `DB_PASSWORD` in `config.php` or as environment variables.

## A route in 3 lines

```php
$router->get('/hello/{name}', function (Request $req) {
    return ['message' => 'Hello ' . $req->param('name')];   // arrays become JSON
});
```

Controller and middleware:

```php
$auth = function (Request $req, callable $next): Response {
    return empty($_SESSION['user_id']) ? Response::redirect('/login') : $next($req);
};

$router->group('/dashboard', function (Router $r) {
    $r->get('/', [DashboardController::class, 'index']);
}, [$auth, Csrf::middleware()]);
```

Database:

```php
$id = $db->insert('customers', ['name' => $name, 'phone' => $phone]);
$customer = $db->first('SELECT * FROM customers WHERE id = ?', [$id]);
$db->update('customers', ['city' => 'Port Harcourt'], 'id = :id', ['id' => $id]);
```

Validation:

```php
$v = Validator::make($req->body, ['name' => 'required|max:80', 'phone' => 'required|phone_ng']);
if ($v->fails()) {
    return Response::json(['errors' => $v->errors()], 422);
}
```

## Structure

```
public/index.php        front controller
src/                    the framework (namespace Micro)
app/routes.php          your routes
app/Controllers/        your controllers
app/views/              your templates
config.php              settings
tests/run.php           test suite
```

## Tests

```bash
php tests/run.php
```

## Hire us

Need a website, web app or mobile app? Laskenta Technologies builds for startups and businesses. support@laskentatech.pro

## License

MIT, Copyright 2026 Laskenta Technologies Limited. Star the repo if PHP still pays your bills.
