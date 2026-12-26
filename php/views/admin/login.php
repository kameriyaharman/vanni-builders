<!doctype html><html lang="hi-Latn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin login</title><link rel="icon" href="/img/icon.png"><link rel="stylesheet" href="/css/admin.css?v=<?= e($v) ?>"></head>
<body class="login"><form class="box" method="post" action="/admin/login">
<img src="/img/logo.webp" width="362" height="290" alt="Vaani Builders"><h1>Admin login</h1>
<?php if ($error) { ?><p class="err" role="alert"><?= e($error) ?></p><?php } ?>
<label>Username<input name="username" value="<?= e($username) ?>" required autocomplete="username" autocapitalize="none"></label>
<label>Password<input name="password" type="password" required autocomplete="current-password"></label>
<button class="btn">Login</button></form></body></html>
