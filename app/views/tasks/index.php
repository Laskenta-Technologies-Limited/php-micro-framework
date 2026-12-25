<?php use Micro\Csrf; ?>
<div class="card">
    <h1 style="margin-top:0">Tasks</h1>
    <p style="color:var(--muted)"><?= (int) $counts['done'] ?> of <?= (int) $counts['total'] ?> completed</p>

    <form method="post" action="tasks" class="row">
        <?= Csrf::field() ?>
        <input name="title" placeholder="What needs doing?" value="<?= e($old['title'] ?? '') ?>" style="flex:1" autofocus>
        <select name="priority">
            <?php foreach (['low', 'normal', 'high'] as $p): ?>
                <option value="<?= $p ?>" <?= ($old['priority'] ?? 'normal') === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Add</button>
    </form>
    <?php foreach ($errors as $fieldErrors): ?>
        <?php foreach ($fieldErrors as $error): ?><div class="error"><?= e($error) ?></div><?php endforeach; ?>
    <?php endforeach; ?>

    <nav style="margin-top:16px">
        <?php foreach (['all' => 'All', 'open' => 'Open', 'done' => 'Done'] as $key => $label): ?>
            <a href="?filter=<?= $key ?>" class="<?= $filter === $key ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>

    <ul>
        <?php foreach ($tasks as $task): ?>
            <li class="<?= $task['done'] ? 'done' : '' ?>">
                <div>
                    <span><?= e($task['title']) ?></span>
                    <span class="badge <?= e($task['priority']) ?>"><?= e($task['priority']) ?></span>
                </div>
                <div class="row">
                    <form method="post" action="tasks/<?= (int) $task['id'] ?>/toggle"><?= Csrf::field() ?>
                        <button class="link" title="Toggle"><?= $task['done'] ? 'Undo' : 'Done' ?></button></form>
                    <form method="post" action="tasks/<?= (int) $task['id'] ?>/delete" onsubmit="return confirm('Delete this task?')"><?= Csrf::field() ?>
                        <button class="link" title="Delete">Delete</button></form>
                </div>
            </li>
        <?php endforeach; ?>
        <?php if (!$tasks): ?><li><span style="color:var(--muted)">Nothing here yet.</span></li><?php endif; ?>
    </ul>
</div>
