<?php
require __DIR__ . '/_boot.php';
require_auth();
const GAL_MAX = 24;
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
try { $orig = $id > 0 ? service_get($id) : null; } catch (PDOException $ex) { $orig = null; }
if ($id > 0 && !$orig) go(BASE . '/admin/servicios.php');
$isNew = $orig === null;
$orig ??= ['id' => 0, 'slug' => '', 'n' => '', 'img' => '', 'title' => '', 'short' => '', 'text' => '', 'items' => [], 'cover' => null, 'gallery' => [], 'updated' => null];
$p = $orig; $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  post_guard();
  $t = fn($k, $max = 200) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
  $new = $p;
  $new['title'] = $t('title', 160); $new['short'] = $t('short', 200); $new['text'] = $t('text', 2000);
  $new['items'] = array_slice(array_values(array_filter(array_map(fn($l) => mb_substr(trim($l), 0, 80), preg_split('/\R/u', (string)($_POST['items'] ?? ''))))), 0, 8);
  if ($new['title'] === '') $errors[] = 'El título es obligatorio.';

  $created = []; $toDelete = []; $antes = 0; $despues = 0;
  try {
    $cov = uploaded_files('cover')[0] ?? null;
    if ($cov) {
      if ($cov['error'] !== UPLOAD_ERR_OK || $cov['size'] > UP_MAX_BYTES) throw new RuntimeException('Portada: ' . upload_error($cov['error']));
      $r = process_image($cov['tmp']); $created[] = $r; $antes += $cov['size']; $despues += image_bytes($r);
      if ($new['cover']) $toDelete[] = $new['cover']; $new['cover'] = $r;
    } elseif (!empty($_POST['remove_cover']) && $new['cover']) { $toDelete[] = $new['cover']; $new['cover'] = null; }
    $rm = (array)($_POST['remove_gallery'] ?? []);
    $new['gallery'] = array_values(array_filter($new['gallery'] ?? [], function ($g) use ($rm, &$toDelete) { if (in_array($g['id'], $rm, true)) { $toDelete[] = $g; return false; } return true; }));
    foreach (uploaded_files('gallery') as $f) {
      if (count($new['gallery']) >= GAL_MAX) { $errors[] = 'Máximo ' . GAL_MAX . ' fotos en la galería; se ignoraron las demás.'; break; }
      if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > UP_MAX_BYTES) throw new RuntimeException('Galería «' . $f['name'] . '»: ' . upload_error($f['error']));
      $r = process_image($f['tmp']); $created[] = $r; $new['gallery'][] = $r; $antes += $f['size']; $despues += image_bytes($r);
    }
  } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }

  if (!array_filter($errors, fn($e) => !str_starts_with($e, 'Máximo'))) {
    try {
      if ($isNew) service_create($new); else service_save($new);
      foreach ($toDelete as $d) delete_image($d);
      flash(($isNew ? 'Servicio creado.' : 'Servicio guardado.') . ($antes > 0 ? ' Fotos optimizadas: ' . fmt_bytes($antes) . ' → ' . fmt_bytes($despues) . '.' : '')); go(BASE . '/admin/servicios.php');
    } catch (PDOException $ex) { $errors[] = 'No se pudo guardar en la base de datos: ' . $ex->getMessage(); }
  }
  foreach ($created as $c) delete_image($c);
  $p = $new; $p['cover'] = $orig['cover']; $p['gallery'] = $orig['gallery'];
}
a_head($isNew ? 'Nuevo servicio' : 'Editar servicio'); ?>
<div class="bar"><h1><?= $isNew ? 'Nuevo servicio' : 'Editar servicio ' . e($p['n']) ?></h1><a class="btn btn--o" href="<?= BASE ?>/admin/servicios.php">← Volver</a></div>
<?php foreach ($errors as $er): ?><p class="alert alert--err" role="alert"><?= e($er) ?></p><?php endforeach; ?>
<form class="aform" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
  <label>Título *<input name="title" required maxlength="160" value="<?= e($p['title']) ?>"></label>
  <label>Resumen (se ve bajo el título de la página)<input name="short" maxlength="200" value="<?= e($p['short']) ?>"></label>
  <label>Descripción<textarea name="text" rows="5" maxlength="2000"><?= e($p['text']) ?></textarea></label>
  <label>Qué incluye (un punto por línea, máx. 8)<textarea name="items" rows="5"><?= e(implode("\n", $p['items'])) ?></textarea></label>
  <fieldset><legend>Imagen de portada</legend>
    <?php $cur = !empty($p['cover']) ? up_url($p['cover'], 480) : ($p['img'] !== '' ? BASE . '/build/img/' . $p['img'] . '-480.webp' : null); ?>
    <div class="cur"><?php if ($cur): ?><img src="<?= e($cur) ?>" alt="" width="160" height="107"><?php endif; ?>
      <?php if (!empty($p['cover'])): ?><label class="chk"><input type="checkbox" name="remove_cover" value="1"> Quitar portada<?= $p['img'] !== '' ? ' (vuelve a la imagen del diseño)' : '' ?></label><?php elseif ($p['img'] !== ''): ?><span class="hint">Imagen del diseño. Sube otra para reemplazarla.</span><?php else: ?><span class="hint">Aún sin portada. Sube una foto abajo.</span><?php endif; ?></div>
    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-preview="pv-cover"><div class="pv" id="pv-cover"></div></fieldset>
  <fieldset><legend>Galería del servicio (máx. <?= GAL_MAX ?>)</legend>
    <?php if (!empty($p['gallery'])): ?><div class="gset"><?php foreach ($p['gallery'] as $g): ?><label class="gitem"><img src="<?= e(up_url($g, 480)) ?>" alt="" width="110" height="74"><span><input type="checkbox" name="remove_gallery[]" value="<?= e($g['id']) ?>"> Quitar</span></label><?php endforeach; ?></div><?php endif; ?>
    <input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple data-preview="pv-gal"><div class="pv" id="pv-gal"></div>
    <p class="hint">JPG, PNG o WebP. Se optimizan solas (WebP en 3 tamaños). Sube hasta 20 fotos por vez; si son muy pesadas, súbelas en tandas.</p></fieldset>
  <div class="bar"><button class="btn"><?= $isNew ? 'Crear servicio' : 'Guardar servicio' ?></button></div>
</form>
<?php a_foot();
