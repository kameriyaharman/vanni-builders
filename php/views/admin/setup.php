<!doctype html><html lang="hi-Latn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin setup</title><link rel="icon" href="/img/icon.png"><link rel="stylesheet" href="/css/admin.css?v=<?= e($v) ?>"></head>
<body class="login"><form class="box" method="post" action="/admin/setup">
<img src="/img/logo.webp" width="362" height="290" alt="Vaani Builders"><h1>Admin login banayein</h1>
<?php if ($error) { ?><p class="err" role="alert"><?= e($error) ?></p><?php } ?>
<input type="hidden" name="code" value="<?= e($code) ?>">
<label>Username<input name="username" value="<?= e($username) ?>" required maxlength="60" autocomplete="username" autocapitalize="none"></label>
<label>Password (kam se kam 8 akshar)<input name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<label>Password dobara<input name="confirm" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<button class="btn">Save</button></form></body></html>
