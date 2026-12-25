<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'App') ?></title>
    <style>
        :root { --bg:#f8fafc; --card:#fff; --text:#0f172a; --muted:#64748b; --accent:#2563eb; --line:#e2e8f0; }
        @media (prefers-color-scheme: dark) { :root { --bg:#0b1220; --card:#111a2e; --text:#e2e8f0; --muted:#94a3b8; --line:#1e293b; } }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background:var(--bg); color:var(--text); }
        main { max-width: 640px; margin: 48px auto; padding: 0 16px; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:20px; }
        input, select, button { font: inherit; padding:10px 12px; border-radius:8px; border:1px solid var(--line); background:var(--card); color:var(--text); }
        button { background:var(--accent); color:#fff; border:none; cursor:pointer; }
        button.link { background:none; color:var(--muted); padding:4px 8px; }
        .row { display:flex; gap:8px; align-items:center; }
        ul { list-style:none; padding:0; margin:16px 0 0; }
        li { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-top:1px solid var(--line); }
        .done span { text-decoration: line-through; color: var(--muted); }
        .badge { font-size:12px; padding:2px 8px; border-radius:999px; background:var(--line); margin-left:8px; }
        .high { background:#fee2e2; color:#991b1b; } .low { background:#dcfce7; color:#166534; }
        .flash { background:#dbeafe; color:#1e3a8a; padding:10px 14px; border-radius:8px; margin-bottom:12px; }
        .error { color:#dc2626; font-size:14px; margin-top:6px; }
        nav a { color:var(--muted); margin-right:12px; text-decoration:none; } nav a.active { color:var(--accent); font-weight:600; }
        footer { text-align:center; color:var(--muted); font-size:13px; margin-top:24px; }
    </style>
</head>
<body>
<main>
    <?php if ($msg = flash()): ?><div class="flash"><?= e($msg) ?></div><?php endif; ?>
    <?= $content ?>
    <footer>Built with php-micro-framework</footer>
</main>
</body>
</html>
