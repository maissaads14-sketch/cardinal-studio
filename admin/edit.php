<?php
require __DIR__ . '/_boot.php';
require_auth();
const GAL_MAX = 24;
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$orig = $id > 0 ? project_get($id) : null;
if ($id > 0 && !$orig) go(BASE . '/admin/');
$isNew = $orig === null;
$p = $orig ?? ['id' => 0, 'title' => '', 'subtitle' => '', 'category' => CATEGORIES[0], 'description' => '', 'location' => '', 'year' => (int)date('Y'), 'cover' => null, 'gallery' => [], 'showcase' => [], 'alt' => '', 'active' => true];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  post_guard();
  $t = fn($k, $max = 200) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
  $new = $p;
  $new['title'] = $t('title', 120); $new['subtitle'] = $t('subtitle', 120); $new['category'] = $t('category', 60) ?: CATEGORIES[0];
  $new['description'] = $t('description', 2000); $new['location'] = $t('location', 80); $new['year'] = (int)$t('year', 4) ?: null;
  $new['alt'] = $t('alt', 140); $new['active'] = !empty($_POST['active']);
  if ($new['title'] === '') $errors[] = 'El título es obligatorio.';

  $created = []; $toDelete = []; $antes = 0; $despues = 0; $createdShow = []; $showDel = [];
  try {
    // Portada
    $cov = uploaded_files('cover')[0] ?? null;
    if ($cov) {
      if ($cov['error'] !== UPLOAD_ERR_OK || $cov['size'] > UP_MAX_BYTES) throw new RuntimeException('Portada: ' . upload_error($cov['error']));
      $r = process_image($cov['tmp']); $created[] = $r; $antes += $cov['size']; $despues += image_bytes($r); if ($new['cover']) $toDelete[] = $new['cover']; $new['cover'] = $r;
    } elseif (!empty($_POST['remove_cover']) && $new['cover']) { $toDelete[] = $new['cover']; $new['cover'] = null; }
    // Galería: quitar marcadas
    $rm = (array)($_POST['remove_gallery'] ?? []);
    $new['gallery'] = array_values(array_filter($new['gallery'] ?? [], function ($g) use ($rm, &$toDelete) { if (in_array($g['id'], $rm, true)) { $toDelete[] = $g; return false; } return true; }));
    // Galería: agregar (máx. 24 en total)
    foreach (uploaded_files('gallery') as $f) {
      if (count($new['gallery']) >= GAL_MAX) { $errors[] = 'Máximo ' . GAL_MAX . ' fotos en la galería; se ignoraron las demás.'; break; }
      if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > UP_MAX_BYTES) throw new RuntimeException('Galería «' . $f['name'] . '»: ' . upload_error($f['error']));
      $r = process_image($f['tmp']); $created[] = $r; $new['gallery'][] = $r; $antes += $f['size']; $despues += image_bytes($r);
    }

    // ----- Modelos 3D / vistas 360° / planos (exportados de SketchUp) -----
    $show = array_values($new['showcase'] ?? []);
    $titles = (array)($_POST['show_title'] ?? []); $orders = (array)($_POST['show_order'] ?? []); $rmShow = (array)($_POST['remove_show'] ?? []);
    $show = array_values(array_filter($show, function ($it) use ($rmShow, &$showDel) { if (in_array($it['id'], $rmShow, true)) { $showDel[] = $it; return false; } return true; }));
    foreach ($show as &$it) {
      if (isset($titles[$it['id']])) $it['title'] = mb_substr(trim((string)$titles[$it['id']]), 0, 80);
      if ($it['kind'] === 'model' && !empty($_FILES['poster']['tmp_name'][$it['id']]) && ($_FILES['poster']['error'][$it['id']] ?? 4) === UPLOAD_ERR_OK) {
        $r = process_image($_FILES['poster']['tmp_name'][$it['id']]); $createdShow[] = ['img' => $r];
        if (!empty($it['img'])) $showDel[] = ['img' => $it['img']];
        $it['img'] = $r;
      } elseif ($it['kind'] === 'model' && is_array($_POST['poster_auto_item'] ?? null) && is_string($_POST['poster_auto_item'][$it['id']] ?? null) && ($r = poster_from_dataurl($_POST['poster_auto_item'][$it['id']]))) {
        $createdShow[] = ['img' => $r];
        if (!empty($it['img'])) $showDel[] = ['img' => $it['img']];
        $it['img'] = $r;
      }
    }
    unset($it);
    $nice = fn(string $n) => mb_substr(ucfirst(trim(preg_replace('/[-_\s]+/', ' ', pathinfo($n, PATHINFO_FILENAME)))), 0, 80) ?: 'Sin título';
    $autoNew = is_array($_POST['poster_auto'] ?? null) ? $_POST['poster_auto'] : [];   // vistas previas generadas en el navegador, por posición del archivo
    $addShow = function (string $kind, string $key) use (&$show, &$createdShow, &$errors, $nice, &$antes, &$despues, $autoNew) {
      foreach (uploaded_files($key) as $k => $f) {
        if (count($show) >= SHOW_MAX) { $errors[] = 'Máximo ' . SHOW_MAX . ' elementos 3D/360°/planos; se ignoraron los demás.'; return; }
        if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('«' . $f['name'] . '»: ' . upload_error($f['error']));
        $it = ['id' => bin2hex(random_bytes(6)), 'kind' => $kind, 'title' => $nice($f['name']), 'img' => null];
        if ($kind === 'model') {
          $it['file'] = save_model($f['tmp'], $f['name'], $f['size']); $createdShow[] = ['file' => $it['file']];
          $pf = uploaded_files('poster_new')[0] ?? null;   // la vista previa opcional se aplica al primer modelo nuevo
          if ($pf && $pf['error'] === UPLOAD_ERR_OK && empty($GLOBALS['__poster_used'])) { $GLOBALS['__poster_used'] = 1; $it['img'] = process_image($pf['tmp']); $createdShow[] = ['img' => $it['img']]; }
          if (empty($it['img']) && is_string($autoNew[$k] ?? null) && ($r = poster_from_dataurl($autoNew[$k]))) { $it['img'] = $r; $createdShow[] = ['img' => $r]; }   // vista previa automática
        } else {
          if ($f['size'] > UP_MAX_BYTES) throw new RuntimeException('«' . $f['name'] . '»: ' . upload_error(UPLOAD_ERR_OK));
          $it['img'] = $kind === 'pano' ? process_pano($f['tmp']) : process_image($f['tmp']); $createdShow[] = ['img' => $it['img']];
          $antes += $f['size']; $despues += image_bytes($it['img']);
        }
        $show[] = $it;
      }
    };
    $GLOBALS['__poster_used'] = 0;
    $addShow('model', 'models'); $addShow('pano', 'panos'); $addShow('plan', 'plans');
    usort($show, fn($a, $b) => ((int)($orders[$a['id']] ?? 999)) <=> ((int)($orders[$b['id']] ?? 999)));
    $new['showcase'] = $show;
  } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }

  if (!array_filter($errors, fn($e) => !str_starts_with($e, 'Máximo'))) {
    try {
      project_save($new);
      foreach ($toDelete as $d) delete_image($d); foreach ($showDel as $d) delete_show_item($d);
      flash(($isNew ? 'Proyecto creado.' : 'Proyecto guardado.') . ($antes > 0 ? ' Fotos optimizadas: ' . fmt_bytes($antes) . ' → ' . fmt_bytes($despues) . '.' : '')); go(BASE . '/admin/');
    } catch (PDOException $ex) { $errors[] = 'No se pudo guardar en la base de datos: ' . $ex->getMessage(); }
  }
  foreach ($created as $c) delete_image($c); // revertir imágenes nuevas si algo falló
  foreach ($createdShow as $c) delete_show_item($c);
  $p = $new; $p['cover'] = $orig['cover'] ?? null; $p['gallery'] = $orig['gallery'] ?? []; $p['showcase'] = $orig['showcase'] ?? [];
}
a_head($isNew ? 'Nuevo proyecto' : 'Editar proyecto'); ?>
<div class="bar"><h1><?= $isNew ? 'Nuevo proyecto' : 'Editar proyecto' ?></h1><a class="btn btn--o" href="<?= BASE ?>/admin/">← Volver</a></div>
<?php foreach ($errors as $er): ?><p class="alert alert--err" role="alert"><?= e($er) ?></p><?php endforeach; ?>
<form class="aform" method="post" enctype="multipart/form-data" data-v3d="<?= e(asset('js/viewer3d.min.js')) ?>" data-v3dcss="<?= e(asset('css/viewer3d.css')) ?>" data-unit="<?= e(defined('MODEL_UNIT') ? MODEL_UNIT : 'm') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
  <label>Título *<input name="title" required maxlength="120" value="<?= e($p['title']) ?>"></label>
  <div class="row2"><label>Subtítulo (se ve en la tarjeta)<input name="subtitle" maxlength="120" placeholder="Diseño + Ejecución" value="<?= e($p['subtitle']) ?>"></label>
  <label>Categoría<input name="category" list="cats" maxlength="60" value="<?= e($p['category']) ?>"><datalist id="cats"><?php foreach (CATEGORIES as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></label></div>
  <div class="row2"><label>Ubicación<input name="location" maxlength="80" value="<?= e($p['location']) ?>"></label><label>Año<input type="number" name="year" min="1990" max="2100" value="<?= e((string)$p['year']) ?>"></label></div>
  <label>Descripción (también ayuda al SEO)<textarea name="description" rows="5" maxlength="2000"><?= e($p['description']) ?></textarea></label>
  <fieldset><legend>Imagen de portada</legend>
    <?php if (!empty($p['cover'])): ?><div class="cur"><img src="<?= e(up_url($p['cover'], 480)) ?>" alt="" width="160" height="107"><label class="chk"><input type="checkbox" name="remove_cover" value="1"> Quitar portada</label></div><?php endif; ?>
    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" data-preview="pv-cover"><div class="pv" id="pv-cover"></div>
    <label>Texto alternativo (descripción de la imagen)<input name="alt" maxlength="140" value="<?= e($p['alt'] ?? '') ?>"></label>
    <p class="hint">JPG, PNG o WebP hasta 25 MB. Se convierte automáticamente a WebP en 3 tamaños (480/960/1600 px).</p></fieldset>
  <fieldset><legend>Galería (opcional, máx. <?= GAL_MAX ?>)</legend>
    <?php if (!empty($p['gallery'])): ?><div class="gset"><?php foreach ($p['gallery'] as $g): ?><label class="gitem"><img src="<?= e(up_url($g, 480)) ?>" alt="" width="110" height="74"><span><input type="checkbox" name="remove_gallery[]" value="<?= e($g['id']) ?>"> Quitar</span></label><?php endforeach; ?></div><?php endif; ?>
    <input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple data-preview="pv-gal"><div class="pv" id="pv-gal"></div></fieldset>
  <fieldset class="showfs"><legend>Modelos 3D, vistas 360° y planos (SketchUp)</legend>
    <p class="hint">Se muestran en una sección aparte de la página del proyecto: con 1 solo elemento se ve fijo; con 2 o más, en carrusel. Máx. <?= SHOW_MAX ?> elementos.</p>
    <?php if (!empty($p['showcase'])): ?><div class="sitems"><?php foreach ($p['showcase'] as $n => $it): ?>
      <div class="sitem">
        <div class="sitem__th"><?php if (!empty($it['img'])): ?><img src="<?= e(up_url($it['img'], 480)) ?>" alt="" width="110" height="74"><?php else: ?><span class="sitem__ph"><?= $it['kind'] === 'model' ? '3D' : '360°' ?></span><?php endif; ?></div>
        <div class="sitem__b"><span class="pill"><?= e(SHOW_KINDS[$it['kind']] ?? $it['kind']) ?></span>
          <label>Título<input name="show_title[<?= e($it['id']) ?>]" maxlength="80" value="<?= e($it['title']) ?>"></label>
          <?php if ($it['kind'] === 'model'): ?><label>Vista previa (imagen) <?= !empty($it['img']) ? '— reemplazar' : '— opcional' ?><input type="file" name="poster[<?= e($it['id']) ?>]" accept="image/jpeg,image/png,image/webp"></label>
          <?php if (!empty($it['file'])): ?><button type="button" class="btn btn--o" data-genprev="<?= e(BASE . '/uploads/' . $it['file']) ?>" data-item="<?= e($it['id']) ?>"><?= !empty($it['img']) ? 'Regenerar vista previa automática' : 'Generar vista previa automática' ?></button><span class="hint" data-genst></span><?php endif; ?><?php endif; ?></div>
        <div class="sitem__c"><label>Orden<input type="number" name="show_order[<?= e($it['id']) ?>]" min="1" max="99" value="<?= $n + 1 ?>"></label><label class="chk"><input type="checkbox" name="remove_show[]" value="<?= e($it['id']) ?>"> Quitar</label></div>
      </div><?php endforeach; ?></div><?php endif; ?>
    <label>Modelos 3D — archivos .glb (máx. <?= (int)(MODEL_MAX_BYTES / 1048576) ?> MB c/u)<input type="file" name="models[]" accept=".glb,model/gltf-binary" multiple data-list="pv-models"></label><div class="flist" id="pv-models"></div>
    <div class="flist" id="pv-models-auto"></div>
    <label>Vista previa del primer modelo nuevo (opcional: si no la subes, se genera sola al elegir el .glb)<input type="file" name="poster_new" accept="image/jpeg,image/png,image/webp"></label>
    <label>Vistas 360° — imagen panorámica 2:1 (ej. 6000×3000 px)<input type="file" name="panos[]" accept="image/jpeg,image/png,image/webp" multiple data-list="pv-panos"></label><div class="flist" id="pv-panos"></div>
    <label>Planos y renders 2D — imágenes JPG, PNG o WebP<input type="file" name="plans[]" accept="image/jpeg,image/png,image/webp" multiple data-preview="pv-plans"></label><div class="pv" id="pv-plans"></div>
    <details class="hint"><summary>¿Cómo exporto desde SketchUp?</summary>
      <p><b>3D:</b> Archivo › Exportar › Modelo 3D › tipo «glTF binario (.glb)» (SketchUp Pro 2021 o superior). Si pesa más de <?= (int)(MODEL_MAX_BYTES / 1048576) ?> MB, comprímelo gratis en <i>gltf.report</i> o baja el tamaño de las texturas.</p>
      <p><b>360°:</b> con Enscape, V-Ray, Twinmotion o Lumion, exporta un «panorama» o «imagen 360°» equirectangular (proporción 2:1).</p>
      <p><b>Planos 2D:</b> desde SketchUp o LayOut, exporta como imagen (JPG/PNG). El archivo .skp no se puede mostrar en la web directamente.</p></details>
  </fieldset>
  <label class="chk"><input type="checkbox" name="active" value="1" <?= !empty($p['active']) ? 'checked' : '' ?>> Publicado (visible en el sitio)</label>
  <div class="bar"><button class="btn">Guardar proyecto</button></div>
</form>
<?php a_foot();
