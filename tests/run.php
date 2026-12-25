<?php

declare(strict_types=1);

/*
 * Dependency free test runner: php tests/run.php
 */

use App\Services;
use Micro\Csrf;
use Micro\Database;
use Micro\Request;
use Micro\Response;
use Micro\Router;
use Micro\Validator;
use Micro\View;

$config = require dirname(__DIR__) . '/bootstrap.php';
$_SESSION = [];

$passed = 0;
$failed = [];

function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "  ok   $name\n";
    } catch (Throwable $e) {
        $failed[] = $name;
        echo "  FAIL $name\n       " . $e->getMessage() . "\n";
    }
}

function check(bool $condition, string $message = 'assertion failed'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function req(string $method, string $path, array $body = [], array $headers = []): Request
{
    return new Request($method, $path, [], $body, $headers);
}

echo "Router\n";

test('matches static and parameter routes', function () {
    $r = new Router();
    $r->get('/hello', fn () => 'hi');
    $r->get('/users/{id:\d+}', fn (Request $q) => ['id' => $q->param('id')]);
    check($r->dispatch(req('GET', '/hello'))->body === 'hi');
    $res = $r->dispatch(req('GET', '/users/42'));
    check($res->status === 200 && json_decode($res->body, true)['id'] === '42');
    check($r->dispatch(req('GET', '/users/abc'))->status === 404);
});

test('returns 405 with Allow header', function () {
    $r = new Router();
    $r->post('/items', fn () => 'created');
    $res = $r->dispatch(req('GET', '/items'));
    check($res->status === 405 && $res->headers['Allow'] === 'POST');
});

test('groups add prefixes and middleware in order', function () {
    $r = new Router();
    $log = [];
    $mw = function (string $tag) use (&$log) {
        return function (Request $q, callable $next) use ($tag, &$log) {
            $log[] = $tag;
            return $next($q);
        };
    };
    $r->group('/api', function (Router $g) use ($mw) {
        $g->get('/ping', fn () => ['pong' => true], [$mw('route')]);
    }, [$mw('group')]);
    $res = $r->dispatch(req('GET', '/api/ping'));
    check($res->status === 200 && $log === ['group', 'route'], implode(',', $log));
});

test('middleware can short circuit', function () {
    $r = new Router();
    $r->get('/admin', fn () => 'secret', [fn (Request $q, $next) => Response::html('denied', 403)]);
    check($r->dispatch(req('GET', '/admin'))->status === 403);
});

echo "Validator\n";

test('validates rules', function () {
    $v = Validator::make(['title' => ' a ', 'email' => 'bad', 'phone' => '0803 123 4567', 'p' => 'x'], [
        'title' => 'required|min:2', 'email' => 'email', 'phone' => 'phone_ng', 'p' => 'in:low,high', 'missing' => 'required',
    ]);
    $errors = $v->errors();
    check(isset($errors['title'], $errors['email'], $errors['p'], $errors['missing']));
    check(!isset($errors['phone']));
    check(Validator::make(['n' => '12'], ['n' => 'required|numeric'])->fails() === false);
});

echo "Database\n";

test('insert, select, update, delete with prepared statements', function () {
    $db = new Database('sqlite::memory:');
    $db->pdo()->exec('CREATE TABLE people (id INTEGER PRIMARY KEY, name TEXT, city TEXT)');
    $id = $db->insert('people', ['name' => "O'Brien", 'city' => 'Lagos']);
    check($db->first('SELECT name FROM people WHERE id = ?', [$id])['name'] === "O'Brien");
    check($db->update('people', ['city' => 'Abuja'], 'id = :id', ['id' => $id]) === 1);
    check($db->first('SELECT city FROM people WHERE id = ?', [$id])['city'] === 'Abuja');
    check($db->delete('people', 'id = :id', ['id' => $id]) === 1);
    check($db->all('SELECT * FROM people') === []);
});

test('rejects unsafe identifiers', function () {
    $db = new Database('sqlite::memory:');
    try {
        $db->insert('people; DROP TABLE x', ['a' => 1]);
        check(false, 'should have thrown');
    } catch (InvalidArgumentException) {
        check(true);
    }
});

test('transactions roll back on error', function () {
    $db = new Database('sqlite::memory:');
    $db->pdo()->exec('CREATE TABLE t (v INTEGER)');
    try {
        $db->transaction(function (Database $d) {
            $d->insert('t', ['v' => 1]);
            throw new RuntimeException('fail');
        });
    } catch (RuntimeException) {
    }
    check($db->all('SELECT * FROM t') === []);
});

echo "Views and security\n";

test('views escape output and use layout', function () {
    $dir = sys_get_temp_dir() . '/micro_views_' . uniqid();
    mkdir($dir);
    file_put_contents("$dir/page.php", '<p><?= e($name) ?></p>');
    file_put_contents("$dir/layout.php", '<main><?= $content ?></main>');
    $html = (new View($dir))->render('page', ['name' => '<script>alert(1)</script>']);
    check($html === '<main><p>&lt;script&gt;alert(1)&lt;/script&gt;</p></main>', $html);
});

test('csrf middleware blocks posts without token', function () {
    $_SESSION = [];
    $r = new Router();
    $r->post('/form', fn () => 'saved', [Csrf::middleware()]);
    check($r->dispatch(req('POST', '/form'))->status === 419);
    $token = Csrf::token();
    check($r->dispatch(req('POST', '/form', ['_token' => $token]))->body === 'saved');
    check($r->dispatch(req('POST', '/form', [], ['x-csrf-token' => $token]))->body === 'saved');
});

echo "Sample application\n";

test('task app works end to end', function () {
    $_SESSION = [];
    Services::$config = ['db_dsn' => 'sqlite::memory:', 'db_user' => null, 'db_password' => null];
    Services::setDb(new Database('sqlite::memory:'));
    $router = new Router();
    (require dirname(__DIR__) . '/app/routes.php')($router);

    $created = $router->dispatch(req('POST', '/api/tasks', ['title' => 'Ship v1', 'priority' => 'high']));
    check($created->status === 201, $created->body);
    $bad = $router->dispatch(req('POST', '/api/tasks', ['title' => '']));
    check($bad->status === 422);
    $list = json_decode($router->dispatch(req('GET', '/api/tasks'))->body, true);
    check($list['total'] === 1 && $list['data'][0]['title'] === 'Ship v1');

    $token = Csrf::token();
    $res = $router->dispatch(req('POST', '/tasks', ['_token' => $token, 'title' => 'Write docs', 'priority' => 'low']));
    check($res->status === 302);
    $page = $router->dispatch(req('GET', '/tasks'));
    check(str_contains($page->body, 'Write docs') && str_contains($page->body, 'Ship v1'));
    $id = json_decode($created->body, true)['id'];
    $router->dispatch(req('POST', "/tasks/$id/toggle", ['_token' => $token]));
    check(json_decode($router->dispatch(req('GET', "/api/tasks/$id"))->body, true)['done'] === true);
    check($router->dispatch(req('GET', '/api/tasks/999'))->status === 404);
});

echo "\n$passed passed, " . count($failed) . " failed\n";
exit($failed ? 1 : 0);
