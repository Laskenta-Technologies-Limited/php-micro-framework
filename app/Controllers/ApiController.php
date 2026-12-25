<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services;
use Micro\Request;
use Micro\Response;
use Micro\Validator;

final class ApiController
{
    public function list(Request $req): Response
    {
        $limit = max(1, min(100, (int) $req->input('limit', 20)));
        $page = max(1, (int) $req->input('page', 1));
        $rows = Services::db()->all('SELECT * FROM tasks ORDER BY id DESC LIMIT :limit OFFSET :offset', [
            'limit' => $limit,
            'offset' => ($page - 1) * $limit,
        ]);
        $total = (int) Services::db()->first('SELECT COUNT(*) AS c FROM tasks')['c'];
        return Response::json(['data' => array_map([$this, 'present'], $rows), 'total' => $total, 'page' => $page]);
    }

    public function show(Request $req): Response
    {
        $task = Services::db()->first('SELECT * FROM tasks WHERE id = :id', ['id' => (int) $req->param('id')]);
        return $task ? Response::json($this->present($task)) : Response::json(['error' => 'Task not found'], 404);
    }

    public function create(Request $req): Response
    {
        $v = Validator::make($req->body, ['title' => 'required|min:2|max:120', 'priority' => 'in:low,normal,high']);
        if ($v->fails()) {
            return Response::json(['errors' => $v->errors()], 422);
        }
        $data = $v->validated() + ['priority' => 'normal', 'created_at' => date('c')];
        $id = Services::db()->insert('tasks', $data);
        return Response::json($this->present(Services::db()->first('SELECT * FROM tasks WHERE id = :id', ['id' => $id])), 201);
    }

    private function present(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'priority' => $row['priority'],
            'done' => (bool) $row['done'],
            'created_at' => $row['created_at'],
        ];
    }
}
