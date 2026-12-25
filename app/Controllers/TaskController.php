<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services;
use Micro\Request;
use Micro\Response;
use Micro\Validator;

final class TaskController
{
    public function index(Request $req): Response
    {
        $filter = $req->input('filter', 'all');
        $sql = 'SELECT * FROM tasks';
        if ($filter === 'open') {
            $sql .= ' WHERE done = 0';
        } elseif ($filter === 'done') {
            $sql .= ' WHERE done = 1';
        }
        $tasks = Services::db()->all($sql . ' ORDER BY done ASC, id DESC');
        $counts = Services::db()->first('SELECT COUNT(*) AS total, COALESCE(SUM(done), 0) AS done FROM tasks');
        return Response::html(Services::view()->render('tasks/index', [
            'title' => 'Tasks',
            'tasks' => $tasks,
            'counts' => $counts,
            'filter' => $filter,
            'errors' => $_SESSION['_errors'] ?? [],
            'old' => $_SESSION['_old'] ?? [],
        ]));
    }

    public function store(Request $req): Response
    {
        unset($_SESSION['_errors'], $_SESSION['_old']);
        $v = Validator::make($req->body, ['title' => 'required|min:2|max:120', 'priority' => 'required|in:low,normal,high']);
        if ($v->fails()) {
            $_SESSION['_errors'] = $v->errors();
            $_SESSION['_old'] = $req->body;
            return Response::redirect('../tasks');
        }
        Services::db()->insert('tasks', $v->validated() + ['created_at' => date('c')]);
        flash('Task added.');
        return Response::redirect('../tasks');
    }

    public function toggle(Request $req): Response
    {
        Services::db()->query('UPDATE tasks SET done = 1 - done WHERE id = :id', ['id' => (int) $req->param('id')]);
        return Response::redirect('../../tasks');
    }

    public function destroy(Request $req): Response
    {
        Services::db()->delete('tasks', 'id = :id', ['id' => (int) $req->param('id')]);
        flash('Task deleted.');
        return Response::redirect('../../tasks');
    }
}
