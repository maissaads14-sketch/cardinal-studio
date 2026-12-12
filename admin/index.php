<?php
require __DIR__ . '/_boot.php';
require_auth();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  post_guard();
  $id = (int)($_POST['id'] ?? 0); $act = (string)($_POST['action'] ?? '');
  $p = $id > 0 ? project_get($id) : null;
  if ($p) {
    if ($act === 'toggle') { project_toggle($id); flash(!$p['active'] ? 'Proyecto publicado.' : 'Proyecto oculto.'); }
    elseif ($act === 'up' || $act === 'down') { project_move($id, $act); }
    elseif ($act === 'delete') {
      delete_image($p['cover'] ?? null); foreach ($p['gallery'] ?? [] as $g) delete_image($g);
      project_delete($id); flash('Proyecto eliminado.');
    }
  }
  go(BASE . '/admin/');
}
$list = projects_all();
a_head('Proyectos'); ?>
<div class="bar"><h1>Proyectos <small>(<?= count($list) ?>)</small></h1><a class="btn" href="<?= BASE ?>/admin/edit.php">+ Agregar proyecto</a></div>
<p class="hint">Estos proyectos alimentan el carrusel “Proyectos que inspiran” y la página /proyectos. El orden de esta lista es el orden en el sitio.</p>
<div class="tbl">
<?php foreach ($list as $n => $p): ?>
  <div class="trow">
    <div class="thumb"><?php if (!empty($p['cover'])): ?><img src="<?= e(up_url($p['cover'], 480)) ?>" alt="" width="96" height="64"><?php else: ?><span class="ph <?= ph_class($n) ?>"></span><?php endif; ?></div>
    <div class="tinfo"><strong><?= e($p['title']) ?></strong><span><?= e($p['category']) ?> · <?= count($p['gallery'] ?? []) ?> fotos extra</span></div>
    <span class="pill <?= !empty($p['active']) ? 'on' : '' ?>"><?= !empty($p['active']) ? 'Publicado' : 'Oculto' ?></span>
    <div class="acts">
      <?php foreach ([['up', '↑', 'Subir'], ['down', '↓', 'Bajar'], ['toggle', !empty($p['active']) ? 'Ocultar' : 'Publicar', 'Cambiar estado']] as [$a, $t, $l]): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="<?= $a ?>"><button class="sm" title="<?= $l ?>" aria-label="<?= $l ?>"><?= $t ?></button></form>
      <?php endforeach; ?>
      <a class="sm" href="<?= BASE ?>/admin/edit.php?id=<?= (int)$p['id'] ?>">Editar</a>
      <form method="post" data-confirm="¿Eliminar «<?= e($p['title']) ?>» y sus fotos? No se puede deshacer."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="delete"><button class="sm danger">Eliminar</button></form>
    </div>
  </div>
<?php endforeach; if (!$list): ?><p class="hint">Aún no hay proyectos. Agrega el primero.</p><?php endif; ?>
</div>
<?php a_foot();
