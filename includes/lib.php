<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

const ROOT = __DIR__ . '/..';

/* Carpeta base: '' en un dominio (HostGator) o '/cardinalstudio' en https://localhost/cardinalstudio (se detecta sola) */
(function () {
  $dr = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''; $rt = realpath(__DIR__ . '/..') ?: '';
  $b = ($dr !== '' && stripos($rt, $dr) === 0) ? str_replace('\\', '/', substr($rt, strlen($dr))) : '';
  define('BASE', rtrim($b, '/'));
})();

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function base_url(): string {
  if (SITE_URL !== '') return rtrim(SITE_URL, '/');
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
  if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) $host = 'localhost';
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || isset($_SERVER['HTTP_CF_VISITOR']);
  return ($https ? 'https' : 'http') . '://' . $host;
}
function abs_url(string $path = '/'): string { if (BASE !== '' && str_starts_with($path, BASE . '/')) $path = substr($path, strlen(BASE)); return base_url() . BASE . '/' . ltrim($path, '/'); }

function asset(string $path): string {
  $f = ROOT . '/build/' . $path;
  return BASE . '/build/' . $path . (is_file($f) ? '?v=' . filemtime($f) : '');
}

/* ---------- Imágenes del tema (generadas por gulp: build/img/manifest.json) ---------- */
function manifest(): array {
  static $m = null;
  if ($m === null) { $f = ROOT . '/build/img/manifest.json'; $m = is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : []; }
  return $m;
}
function img(string $name, string $alt, array $o = []): string {
  $m = manifest()[$name] ?? null;
  if (!$m) return '<span class="ph" role="img" aria-label="' . e($alt) . '"></span>';
  $srcset = [];
  foreach ($m['sizes'] as $w) $srcset[] = BASE . '/build/img/' . $name . '-' . $w . '.webp ' . $w . 'w';
  $src = BASE . '/build/img/' . $name . '-' . end($m['sizes']) . '.webp';
  return '<img src="' . $src . '" srcset="' . implode(', ', $srcset) . '" sizes="' . e($o['sizes'] ?? '100vw') . '" width="' . $m['w'] . '" height="' . $m['h'] . '" alt="' . e($alt) . '"'
    . (!empty($o['eager']) ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async"' . (isset($o['class']) ? ' class="' . e($o['class']) . '"' : '') . '>';
}

/* ---------- Imágenes subidas desde el admin: {id, ext, sizes[], w, h} ---------- */
function up_img(?array $r, string $alt, array $o = []): string {
  if (!$r || empty($r['id'])) return '<span class="ph" role="img" aria-label="' . e($alt) . '"></span>';
  $set = [];
  foreach ($r['sizes'] as $w) $set[] = BASE . '/uploads/' . $r['id'] . '-' . $w . '.' . $r['ext'] . ' ' . $w . 'w';
  $src = BASE . '/uploads/' . $r['id'] . '-' . end($r['sizes']) . '.' . $r['ext'];
  return '<img src="' . $src . '" srcset="' . implode(', ', $set) . '" sizes="' . e($o['sizes'] ?? '100vw') . '" width="' . (int)$r['w'] . '" height="' . (int)$r['h'] . '" alt="' . e($alt) . '"'
    . (!empty($o['eager']) ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async">';
}
function up_url(?array $r, int $pref = 960): ?string {
  if (!$r || empty($r['id'])) return null;
  $w = $r['sizes'][0]; foreach ($r['sizes'] as $s) { if ($s >= $pref) { $w = $s; break; } $w = $s; }
  return BASE . '/uploads/' . $r['id'] . '-' . $w . '.' . $r['ext'];
}

/* ---------- Base de datos (MySQL/MariaDB con PDO) ---------- */
function db(): PDO {
  static $pdo = null;
  if ($pdo instanceof PDO) return $pdo;
  try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, db_options());
  } catch (PDOException $ex) {
    http_response_code(500);
    exit('<!doctype html><meta charset="utf-8"><body style="font:16px system-ui;max-width:640px;margin:10vh auto;padding:0 20px"><h1>No hay conexión con la base de datos</h1><p>Revisa que <strong>MySQL esté iniciado</strong> en el panel de XAMPP y que ya hayas abierto <a href="' . BASE . '/install.php">install.php</a> una vez.</p>'
      . (DB_DEBUG ? '<p style="color:#666">Detalle técnico: ' . e($ex->getMessage()) . '</p>' : '') . '</body>');
  }
  return $pdo;
}

/* ---------- Proyectos (tabla `projects`) ---------- */
/** Convierte una fila de MySQL al mismo formato de array que usaban las páginas con el JSON. */
function project_row(array $r): array {
  return [
    'id' => (int)$r['id'], 'slug' => (string)$r['slug'], 'title' => (string)$r['title'], 'subtitle' => (string)$r['subtitle'],
    'category' => (string)$r['category'], 'description' => (string)$r['description'], 'location' => (string)$r['location'],
    'year' => $r['year'] !== null ? (int)$r['year'] : null,
    'cover' => !empty($r['cover']) ? (json_decode((string)$r['cover'], true) ?: null) : null,
    'gallery' => !empty($r['gallery']) ? (json_decode((string)$r['gallery'], true) ?: []) : [],
    'showcase' => !empty($r['showcase']) ? (json_decode((string)$r['showcase'], true) ?: []) : [],
    'alt' => (string)$r['alt'], 'active' => (bool)$r['active'], 'order' => (int)$r['sort_order'],
    'updated' => !empty($r['updated_at']) ? date('c', (int)strtotime((string)$r['updated_at'])) : null,
  ];
}
function projects_all(): array { return array_map('project_row', db()->query('SELECT * FROM projects ORDER BY sort_order, id')->fetchAll()); }
function projects_active(): array { return array_map('project_row', db()->query('SELECT * FROM projects WHERE active = 1 ORDER BY sort_order, id')->fetchAll()); }
function project_get(int $id): ?array {
  $st = db()->prepare('SELECT * FROM projects WHERE id = ?'); $st->execute([$id]); $r = $st->fetch();
  return $r ? project_row($r) : null;
}
function project_by_slug(string $slug): ?array {
  $st = db()->prepare('SELECT * FROM projects WHERE slug = ? AND active = 1'); $st->execute([$slug]); $r = $st->fetch();
  return $r ? project_row($r) : null;
}
function unique_slug(string $title): string {
  $base = slugify($title); $slug = $base; $n = 2;
  $st = db()->prepare('SELECT 1 FROM projects WHERE slug = ?');
  while (true) { $st->execute([$slug]); if (!$st->fetchColumn()) return $slug; $slug = $base . '-' . $n++; }
}
/** Crea la columna `showcase` (modelos 3D, 360° y planos) si la base de datos es anterior a esta función. */
function ensure_showcase_column(): bool {
  static $ok = null; if ($ok !== null) return $ok;
  try {
    if (!db()->query("SHOW COLUMNS FROM projects LIKE 'showcase'")->fetch()) db()->exec('ALTER TABLE projects ADD COLUMN showcase MEDIUMTEXT NULL AFTER gallery');
    return $ok = true;
  } catch (PDOException $ex) { return $ok = false; }
}
/** Inserta (id vacío/0) o actualiza un proyecto. Devuelve el id. */
function project_save(array $p): int {
  $f = [
    'title' => (string)$p['title'], 'subtitle' => (string)($p['subtitle'] ?? ''), 'category' => (string)$p['category'],
    'description' => (string)($p['description'] ?? ''), 'location' => (string)($p['location'] ?? ''),
    'year' => !empty($p['year']) ? (int)$p['year'] : null,
    'cover' => !empty($p['cover']) ? json_encode($p['cover'], JSON_UNESCAPED_SLASHES) : null,
    'gallery' => json_encode(array_values($p['gallery'] ?? []), JSON_UNESCAPED_SLASHES),
    'alt' => (string)($p['alt'] ?? ''), 'active' => !empty($p['active']) ? 1 : 0,
  ];
  if (ensure_showcase_column()) $f['showcase'] = json_encode(array_values($p['showcase'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  $id = (int)($p['id'] ?? 0);
  if ($id > 0) {
    $set = implode(', ', array_map(fn($k) => "`$k` = :$k", array_keys($f)));
    db()->prepare("UPDATE projects SET $set WHERE id = :id")->execute($f + ['id' => $id]);
    return $id;
  }
  $f['slug'] = unique_slug($f['title']);
  $f['sort_order'] = (int)db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM projects')->fetchColumn();
  $cols = '`' . implode('`, `', array_keys($f)) . '`'; $ph = ':' . implode(', :', array_keys($f));
  db()->prepare("INSERT INTO projects ($cols) VALUES ($ph)")->execute($f);
  return (int)db()->lastInsertId();
}
function project_toggle(int $id): void { db()->prepare('UPDATE projects SET active = 1 - active WHERE id = ?')->execute([$id]); }
function project_move(int $id, string $dir): void {
  $ids = array_map('intval', db()->query('SELECT id FROM projects ORDER BY sort_order, id')->fetchAll(PDO::FETCH_COLUMN));
  $i = array_search($id, $ids, true); if ($i === false) return;
  $j = $dir === 'up' ? $i - 1 : $i + 1; if (!isset($ids[$j])) return;
  [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
  $pdo = db(); $pdo->beginTransaction();
  $st = $pdo->prepare('UPDATE projects SET sort_order = ?, updated_at = updated_at WHERE id = ?');
  foreach ($ids as $pos => $pid) $st->execute([$pos + 1, $pid]);
  $pdo->commit();
}
function project_delete(int $id): void { db()->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]); }

/* ---------- Servicios (tabla `services`; si aún no existe, usa SERVICES de config.php) ---------- */
function service_row(array $r): array {
  return [
    'id' => (int)$r['id'], 'slug' => (string)$r['slug'], 'n' => (string)$r['num'], 'img' => (string)$r['theme_img'],
    'title' => (string)$r['title'], 'short' => (string)$r['summary'], 'text' => (string)$r['body'],
    'items' => !empty($r['items']) ? (json_decode((string)$r['items'], true) ?: []) : [],
    'cover' => !empty($r['cover']) ? (json_decode((string)$r['cover'], true) ?: null) : null,
    'gallery' => !empty($r['gallery']) ? (json_decode((string)$r['gallery'], true) ?: []) : [],
    'updated' => !empty($r['updated_at']) ? date('c', (int)strtotime((string)$r['updated_at'])) : null,
  ];
}
function services_all(): array {
  static $cache = null;
  if ($cache !== null) return $cache;
  try {
    $rows = db()->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll();
    if ($rows) return $cache = array_map('service_row', $rows);
  } catch (PDOException $ex) { /* tabla aún no creada: se usa el respaldo */ }
  return $cache = array_map(fn($s) => $s + ['id' => 0, 'cover' => null, 'gallery' => [], 'updated' => null], SERVICES);
}
function service_by_slug(string $slug): ?array { foreach (services_all() as $s) if ($s['slug'] === $slug) return $s; return null; }
function service_get(int $id): ?array {
  $st = db()->prepare('SELECT * FROM services WHERE id = ?'); $st->execute([$id]); $r = $st->fetch();
  return $r ? service_row($r) : null;
}
function service_save(array $s): void {
  db()->prepare('UPDATE services SET title = ?, summary = ?, body = ?, items = ?, cover = ?, gallery = ? WHERE id = ?')->execute([
    (string)$s['title'], (string)$s['short'], (string)$s['text'],
    json_encode(array_values($s['items'] ?? []), JSON_UNESCAPED_UNICODE),
    !empty($s['cover']) ? json_encode($s['cover'], JSON_UNESCAPED_SLASHES) : null,
    json_encode(array_values($s['gallery'] ?? []), JSON_UNESCAPED_SLASHES),
    (int)$s['id'],
  ]);
}

/** Crea un servicio nuevo (al final de la lista). Devuelve su id. */
function service_create(array $s): int {
  $base = slugify((string)$s['title']); if ($base === 'proyecto') $base = 'servicio';
  $slug = $base; $n = 2; $st = db()->prepare('SELECT 1 FROM services WHERE slug = ?');
  while (true) { $st->execute([$slug]); if (!$st->fetchColumn()) break; $slug = $base . '-' . $n++; }
  $order = (int)db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM services')->fetchColumn();
  db()->prepare('INSERT INTO services (slug, num, theme_img, title, summary, body, items, cover, gallery, sort_order) VALUES (?, ?, \'\', ?, ?, ?, ?, ?, ?, ?)')->execute([
    $slug, str_pad((string)$order, 2, '0', STR_PAD_LEFT), (string)$s['title'], (string)$s['short'], (string)$s['text'],
    json_encode(array_values($s['items'] ?? []), JSON_UNESCAPED_UNICODE),
    !empty($s['cover']) ? json_encode($s['cover'], JSON_UNESCAPED_SLASHES) : null,
    json_encode(array_values($s['gallery'] ?? []), JSON_UNESCAPED_SLASHES), $order,
  ]);
  $id = (int)db()->lastInsertId(); services_renumber(); return $id;
}
function service_delete(int $id): void { db()->prepare('DELETE FROM services WHERE id = ?')->execute([$id]); services_renumber(); }
function service_move(int $id, string $dir): void {
  $ids = array_map('intval', db()->query('SELECT id FROM services ORDER BY sort_order, id')->fetchAll(PDO::FETCH_COLUMN));
  $i = array_search($id, $ids, true); if ($i === false) return;
  $j = $dir === 'up' ? $i - 1 : $i + 1; if (!isset($ids[$j])) return;
  [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
  $st = db()->prepare('UPDATE services SET sort_order = ?, updated_at = updated_at WHERE id = ?');
  foreach ($ids as $pos => $sid) $st->execute([$pos + 1, $sid]);
  services_renumber();
}
/** Deja la numeración 01, 02, 03… según el orden actual. */
function services_renumber(): void {
  $ids = db()->query('SELECT id FROM services ORDER BY sort_order, id')->fetchAll(PDO::FETCH_COLUMN);
  $st = db()->prepare('UPDATE services SET num = ?, sort_order = ?, updated_at = updated_at WHERE id = ?');
  foreach ($ids as $pos => $sid) $st->execute([str_pad((string)($pos + 1), 2, '0', STR_PAD_LEFT), $pos + 1, (int)$sid]);
}

function slugify(string $s): string {
  $s = strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ü'=>'U','Ñ'=>'N']);
  $s = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $s), '-'));
  return $s !== '' ? $s : 'proyecto';
}
function ph_class(int $i): string { return 'ph-' . ($i % 6); }

/* ---------- Sesión / CSRF ---------- */
function start_session(): void {
  if (session_status() === PHP_SESSION_ACTIVE) return;
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || isset($_SERVER['HTTP_CF_VISITOR']);
  session_set_cookie_params(['lifetime' => 0, 'path' => BASE ?: '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
  session_name('cs_sid');
  session_start();
}
function csrf(): string { start_session(); return $_SESSION['csrf'] ??= bin2hex(random_bytes(24)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_ok(): bool { start_session(); return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']); }

/** Título SEO: "Tema | Marca"; si pasa de ~62 caracteres se deja solo el tema para que Google no lo corte. */
function seo_title(string $main, string $suffix = SITE_NAME): string { $t = $main . ' | ' . $suffix; return mb_strlen($t) > 62 ? $main : $t; }

function wa_link(string $msg = 'Hola Cardinal Studio, quiero cotizar un proyecto.'): string { return 'https://wa.me/' . WHATSAPP . '?text=' . rawurlencode($msg); }
