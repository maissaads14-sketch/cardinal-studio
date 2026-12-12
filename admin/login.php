<?php
require __DIR__ . '/_boot.php';
if (!empty($_SESSION['admin'])) go(BASE . '/admin/');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) $err = 'Sesión expirada. Intenta de nuevo.';
  elseif ($w = locked()) $err = 'Demasiados intentos. Espera ' . ceil($w / 60) . ' min.';
  else {
    $st = db()->prepare('SELECT * FROM admin_users WHERE username = ?'); $st->execute([(string)($_POST['user'] ?? '')]); $u = $st->fetch();
    $ok = password_verify((string)($_POST['pass'] ?? ''), (string)($u['password_hash'] ?? '$2y$10$invalidinvalidinvalidinvalidinvalidinvalidinvalidinvalid')) && $u;
    if ($ok) { clear_attempts(); session_regenerate_id(true); $_SESSION['admin'] = (int)$u['id']; $_SESSION['last'] = time(); go(BASE . '/admin/'); }
    fail_attempt(); usleep(400000); $err = 'Usuario o contraseña incorrectos.';
  }
}
a_head('Ingresar', false); ?>
<form class="login" method="post"><img class="login__logo" src="<?= BASE ?>/build/img/logo-h.svg" width="210" height="52" alt="<?= SITE_NAME ?>"><h1 class="sr">Ingresar a <?= SITE_NAME ?></h1><p>Panel de administración</p>
<?php if ($err): ?><p class="alert alert--err" role="alert"><?= e($err) ?></p><?php endif; ?>
<?= csrf_field() ?><label>Usuario<input name="user" autocomplete="username" required autofocus></label><label>Contraseña<input type="password" name="pass" autocomplete="current-password" required></label><button class="btn">Ingresar</button></form>
<?php a_foot();
