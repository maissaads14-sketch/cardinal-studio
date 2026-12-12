<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/lib.php';
require_once __DIR__ . '/../includes/images.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
start_session();

function admin_user(): ?array {
  $id = (int)($_SESSION['admin'] ?? 0); if ($id < 1) return null;
  $st = db()->prepare('SELECT * FROM admin_users WHERE id = ?'); $st->execute([$id]);
  return $st->fetch() ?: null;
}
function go(string $to): never { header('Location: ' . $to); exit; }
function flash(?string $msg = null, string $type = 'ok'): ?array {
  if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
  $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function require_auth(bool $allowForced = false): void {
  if (empty($_SESSION['admin']) || (time() - ($_SESSION['last'] ?? 0)) > 7200) { $_SESSION = []; go(BASE . '/admin/login.php'); }
  $_SESSION['last'] = time();
  $u = admin_user();
  if (!$u) { $_SESSION = []; go(BASE . '/admin/login.php'); }
  if (!$allowForced && !empty($u['must_change'])) go(BASE . '/admin/password.php');
}
function post_guard(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { http_response_code(400); exit('Solicitud no válida. Recarga la página.'); } }

/* Antifuerza bruta: 5 fallos seguidos = 15 min bloqueado (tabla login_attempts) */
function ip_key(): string { return sha1(($_SERVER['REMOTE_ADDR'] ?? '') . ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '')); }
function locked(): int {
  $st = db()->prepare('SELECT locked_until FROM login_attempts WHERE ip_key = ?'); $st->execute([ip_key()]);
  $until = (int)$st->fetchColumn(); return $until > time() ? $until - time() : 0;
}
function fail_attempt(): void {
  db()->prepare('INSERT INTO login_attempts (ip_key, attempts, locked_until) VALUES (?, 1, 0) ON DUPLICATE KEY UPDATE attempts = attempts + 1, locked_until = IF(attempts >= 5, ?, 0)')
    ->execute([ip_key(), time() + 900]);
}
function clear_attempts(): void { db()->prepare('DELETE FROM login_attempts WHERE ip_key = ?')->execute([ip_key()]); }

function a_head(string $title, bool $nav = true): void { $f = flash(); ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> · Admin <?= SITE_NAME ?></title><link rel="stylesheet" href="<?= asset('css/admin.css') ?>"></head><body class="adm">
<?php if ($nav): ?><header class="atop"><strong><?= SITE_NAME ?> <small>Admin</small></strong><nav><a href="<?= BASE ?>/admin/">Proyectos</a><a href="<?= BASE ?>/admin/servicios.php">Servicios</a><a href="<?= BASE ?>/admin/edit.php">+ Nuevo</a><a href="<?= BASE ?>/admin/password.php">Contraseña</a><a href="<?= BASE ?>/" target="_blank" rel="noopener">Ver sitio ↗</a>
<form method="post" action="<?= BASE ?>/admin/logout.php"><?= csrf_field() ?><button class="lnk">Salir</button></form></nav></header><?php endif; ?>
<main class="amain"><?php if ($f): ?><p class="alert alert--<?= $f[1] ?>" role="status"><?= e($f[0]) ?></p><?php endif; ?>
<?php }
function a_foot(): void { ?></main><script src="<?= asset('js/admin.min.js') ?>" defer></script></body></html><?php }
