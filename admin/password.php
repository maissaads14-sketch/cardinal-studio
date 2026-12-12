<?php
require __DIR__ . '/_boot.php';
require_auth(true);
$u = admin_user(); $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  post_guard();
  $new = (string)($_POST['new'] ?? '');
  if (!password_verify((string)($_POST['old'] ?? ''), (string)$u['password_hash'])) $err = 'La contraseña actual no es correcta.';
  elseif (strlen($new) < 10) $err = 'La nueva contraseña debe tener al menos 10 caracteres.';
  elseif ($new !== ($_POST['new2'] ?? '')) $err = 'Las contraseñas nuevas no coinciden.';
  else {
    db()->prepare('UPDATE admin_users SET password_hash = ?, must_change = 0 WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), (int)$u['id']]);
    session_regenerate_id(true);
    flash('Contraseña actualizada.'); go(BASE . '/admin/');
  }
}
a_head('Contraseña', empty($u['must_change'])); ?>
<form class="aform narrow" method="post"><h1>Cambiar contraseña</h1>
<?php if (!empty($u['must_change'])): ?><p class="alert alert--err">Por seguridad, cambia la contraseña inicial para continuar.</p><?php endif; ?>
<?php if ($err): ?><p class="alert alert--err" role="alert"><?= e($err) ?></p><?php endif; ?>
<?= csrf_field() ?><label>Contraseña actual<input type="password" name="old" required autocomplete="current-password"></label>
<label>Nueva contraseña (mín. 10)<input type="password" name="new" required minlength="10" autocomplete="new-password"></label>
<label>Repite la nueva<input type="password" name="new2" required minlength="10" autocomplete="new-password"></label><button class="btn">Guardar</button></form>
<?php a_foot();
