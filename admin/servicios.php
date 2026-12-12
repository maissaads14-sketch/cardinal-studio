<?php
require __DIR__ . '/_boot.php';
require_auth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  post_guard();
  $id = (int)($_POST['id'] ?? 0); $act = (string)($_POST['action'] ?? '');
  $s = $id > 0 ? service_get($id) : null;
  if ($s) {
    if ($act === 'up' || $act === 'down') service_move($id, $act);
    elseif ($act === 'delete') {
      delete_image($s['cover'] ?? null); foreach ($s['gallery'] ?? [] as $g) delete_image($g);
      service_delete($id); flash('Servicio eliminado.');
    }
  }
  go(BASE . '/admin/servicios.php');
}
$list = services_all();
$ready = !empty($list) && $list[0]['id'] > 0;
a_head('Servicios'); ?>
<div class="bar"><h1>Servicios <small>(<?= count($list) ?>)</small></h1><?php if ($ready): ?><a class="btn" href="<?= BASE ?>/admin/servicio-edit.php">+ Agregar servicio</a><?php endif; ?></div>
<p class="hint">Cada servicio tiene su propia página con pasarela de fotos y galería. Aquí agregas servicios nuevos, cambias sus textos, subes sus fotos y defines el orden en el sitio.</p>
<?php if (!$ready): ?><p class="alert alert--err">Para editar los servicios abre una vez <a href="<?= BASE ?>/install.php">install.php</a> (crea la tabla). Mientras tanto el sitio usa los textos de config.php.</p><?php endif; ?>
<div class="tbl">
<?php foreach ($list as $s):
  $thumb = !empty($s['cover']) ? up_url($s['cover'], 480) : ($s['img'] !== '' ? BASE . '/build/img/' . $s['img'] . '-480.webp' : null); ?>
  <div class="trow">
    <div class="thumb"><?php if ($thumb): ?><img src="<?= e($thumb) ?>" alt="" width="96" height="64"><?php else: ?><span class="ph ph-<?= (int)$s['id'] % 6 ?>"></span><?php endif; ?></div>
    <div class="tinfo"><strong><?= e($s['n']) ?> · <?= e($s['title']) ?></strong><span><?= count($s['gallery']) ?> fotos en la galería</span></div>
    <div class="acts">
      <a class="sm" href="<?= BASE ?>/servicios/<?= e($s['slug']) ?>" target="_blank" rel="noopener">Ver página ↗</a>
      <?php if ($ready): ?>
      <?php foreach ([['up', '↑', 'Subir'], ['down', '↓', 'Bajar']] as [$a, $tx, $l]): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="<?= $a ?>"><button class="sm" title="<?= $l ?>" aria-label="<?= $l ?>"><?= $tx ?></button></form>
      <?php endforeach; ?>
      <a class="sm" href="<?= BASE ?>/admin/servicio-edit.php?id=<?= (int)$s['id'] ?>">Editar</a>
      <form method="post" data-confirm="¿Eliminar «<?= e($s['title']) ?>» y sus fotos? No se puede deshacer."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="action" value="delete"><button class="sm danger">Eliminar</button></form>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php a_foot();
