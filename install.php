<?php
declare(strict_types=1);
/**
 * Instalador local: crea la base de datos, las tablas y los datos de ejemplo.
 * Solo funciona desde localhost. Puedes ejecutarlo varias veces sin perder datos.
 * Cuando termines las pruebas, BORRA este archivo.
 */
require_once __DIR__ . '/includes/lib.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('install.php solo se puede ejecutar desde localhost.'); }

$log = []; $fatal = null;
$ok = fn(string $m) => $log[] = ['ok', $m];
$warn = fn(string $m) => $log[] = ['warn', $m];

/* Requisitos del servidor */
if (PHP_VERSION_ID < 80100) $warn('PHP ' . PHP_VERSION . ': el sitio necesita PHP 8.1 o superior.'); else $ok('PHP ' . PHP_VERSION);
foreach (['pdo_mysql' => 'conexión a MySQL', 'gd' => 'procesar imágenes', 'mbstring' => 'textos UTF-8'] as $ext => $why) {
  extension_loaded($ext) ? $ok("Extensión $ext ($why)") : $warn("Falta la extensión $ext ($why). Actívala en php.ini quitando el ; de extension=$ext");
}
if (extension_loaded('gd') && !function_exists('imagewebp')) $warn('Tu PHP no soporta WebP: las fotos se guardarán como JPG (funciona igual).');
if (!extension_loaded('exif')) $warn('Falta la extensión exif: las fotos del celular podrían verse giradas. Actívala con extension=exif en php.ini.');
is_writable(__DIR__ . '/uploads') ? $ok('Carpeta uploads con permiso de escritura') : $warn('La carpeta uploads no se puede escribir.');

if (extension_loaded('pdo_mysql')) {
  try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, db_options());
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . DB_NAME . '`');
    $ok('Base de datos «' . DB_NAME . '» lista');

    $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      slug VARCHAR(160) NOT NULL,
      title VARCHAR(120) NOT NULL,
      subtitle VARCHAR(120) NOT NULL DEFAULT '',
      category VARCHAR(60) NOT NULL DEFAULT '',
      description TEXT NULL,
      location VARCHAR(80) NOT NULL DEFAULT '',
      `year` SMALLINT UNSIGNED NULL,
      cover TEXT NULL,
      gallery TEXT NULL,
      showcase MEDIUMTEXT NULL,
      alt VARCHAR(140) NOT NULL DEFAULT '',
      active TINYINT(1) NOT NULL DEFAULT 1,
      sort_order INT NOT NULL DEFAULT 0,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_slug (slug),
      KEY idx_active_order (active, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      username VARCHAR(60) NOT NULL,
      password_hash VARCHAR(255) NOT NULL,
      must_change TINYINT(1) NOT NULL DEFAULT 1,
      UNIQUE KEY uq_user (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
      ip_key CHAR(40) NOT NULL PRIMARY KEY,
      attempts INT UNSIGNED NOT NULL DEFAULT 0,
      locked_until INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS services (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      slug VARCHAR(80) NOT NULL,
      num VARCHAR(4) NOT NULL DEFAULT '',
      theme_img VARCHAR(40) NOT NULL DEFAULT '',
      title VARCHAR(160) NOT NULL,
      summary VARCHAR(200) NOT NULL DEFAULT '',
      body TEXT NULL,
      items TEXT NULL,
      cover TEXT NULL,
      gallery TEXT NULL,
      sort_order INT NOT NULL DEFAULT 0,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_service_slug (slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ok('Tablas projects, services, admin_users y login_attempts listas');
    if ((int)$pdo->query('SELECT COUNT(*) FROM services')->fetchColumn() === 0) {
      $st = $pdo->prepare("INSERT INTO services (slug, num, theme_img, title, summary, body, items, cover, gallery, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, '[]', ?)");
      foreach (SERVICES as $i => $sv) $st->execute([$sv['slug'], $sv['n'], $sv['img'], $sv['title'], $sv['short'], $sv['text'], json_encode($sv['items'], JSON_UNESCAPED_UNICODE), $i + 1]);
      $ok('4 servicios creados (sube sus fotos desde el panel › Servicios)');
    }

    if ((int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn() === 0) {
      $seed = [
        ['oficinas-corporativas', 'Oficinas corporativas', 'Diseño + Ejecución', 'Oficinas corporativas'],
        ['showroom-aurora', 'Showroom Aurora', 'Diseño + Construcción', 'Retail y showrooms'],
        ['restaurante-brasa', 'Restaurante Brasa', 'Interiorismo + Obra', 'Restaurantes y hoteles'],
        ['sede-nexo', 'Sede Nexo', 'Arquitectura + Ejecución', 'Oficinas corporativas'],
        ['boutique-lumen', 'Boutique Lumen', 'Branding espacial', 'Retail y showrooms'],
        ['clinica-vita', 'Clínica Vita', 'Remodelación integral', 'Remodelación'],
      ];
      $st = $pdo->prepare("INSERT INTO projects (slug, title, subtitle, category, description, location, `year`, cover, gallery, alt, active, sort_order) VALUES (?, ?, ?, ?, ?, 'Lima', 2025, NULL, '[]', '', 1, ?)");
      foreach ($seed as $i => [$slug, $title, $sub, $cat]) $st->execute([$slug, $title, $sub, $cat, 'Proyecto de ejemplo. Edítalo o elimínalo desde el panel de administración (/admin).', $i + 1]);
      $ok('6 proyectos de ejemplo creados');
    } else $ok('Ya hay proyectos guardados: no se tocó nada');

    if ((int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() === 0) {
      $pdo->prepare('INSERT INTO admin_users (username, password_hash, must_change) VALUES (?, ?, 1)')->execute(['admin', password_hash('admin12345', PASSWORD_DEFAULT)]);
      $ok('Usuario creado: admin / admin12345 (te pedirá cambiar la contraseña al entrar)');
    } else $ok('El usuario administrador ya existía');
  } catch (PDOException $ex) {
    $fatal = $ex->getMessage();
  }
}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Instalación · <?= e(SITE_NAME) ?></title>
<style>body{font:16px/1.5 system-ui,sans-serif;max-width:680px;margin:6vh auto;padding:0 20px;color:#211b17}h1{font-size:1.6rem}li{margin:.4rem 0;list-style:none}.ok::before{content:"✔ ";color:#2e7d32}.warn::before{content:"⚠ ";color:#b26a00}.err{background:#fdecea;border:1px solid #f5c2c0;padding:12px 14px;border-radius:8px}a.b{display:inline-block;margin:6px 8px 0 0;padding:10px 16px;background:#211b17;color:#fff;text-decoration:none;border-radius:8px}ul{padding:0}</style></head><body>
<h1>Instalación de <?= e(SITE_NAME) ?></h1>
<ul><?php foreach ($log as [$t, $m]): ?><li class="<?= $t ?>"><?= e($m) ?></li><?php endforeach; ?></ul>
<?php if ($fatal): ?>
<p class="err"><strong>No se pudo completar.</strong> Revisa que MySQL esté iniciado en el panel de XAMPP (botón Start) y que el usuario/contraseña de <code>includes/config.php</code> sean correctos.<br><small><?= e($fatal) ?></small></p>
<?php else: ?>
<p>Todo listo. Ahora puedes:</p>
<a class="b" href="<?= BASE ?>/">Ver el sitio</a><a class="b" href="<?= BASE ?>/admin/login.php">Entrar al panel</a>
<p><small>Cuando termines de probar, borra <code>install.php</code>.</small></p>
<?php endif; ?>
</body></html>
