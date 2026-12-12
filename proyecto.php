<?php
require_once __DIR__ . '/includes/lib.php';
require_once __DIR__ . '/includes/partials.php';
require_once __DIR__ . '/includes/images.php';   // SHOW_KINDS
$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['slug'] ?? '')));
$p = $slug ? project_by_slug($slug) : null;
if (!$p) { http_response_code(404); include __DIR__ . '/404.php'; exit; }
$all = projects_active(); $idx = array_search($p['slug'], array_column($all, 'slug'), true);
$prev = $all[($idx - 1 + count($all)) % count($all)]; $next = $all[($idx + 1) % count($all)];
$current = 'proyectos';
$photos = project_photos($p); $n = count($photos);
$cover = up_url($p['cover'] ?? null, 1200);
$meta = ['title' => seo_title($p['title'] . ' – ' . $p['category']), 'desc' => mb_substr(trim(preg_replace('/\s+/', ' ', $p['description'] ?: ($p['title'] . ', proyecto de ' . $p['category'] . ' por ' . SITE_NAME))), 0, 158), 'path' => '/proyectos/' . $p['slug'], 'type' => 'article', 'image' => $cover,
  'schema' => [
    array_filter(['@context' => 'https://schema.org', '@type' => 'CreativeWork', 'name' => $p['title'], 'description' => $p['description'], 'genre' => $p['category'], 'image' => $cover ? abs_url($cover) : null, 'creator' => ['@id' => abs_url('/#org')], 'dateCreated' => !empty($p['year']) ? (string)$p['year'] : null, 'locationCreated' => !empty($p['location']) ? ['@type' => 'Place', 'name' => $p['location']] : null], fn($v) => $v !== null && $v !== ''),
    ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => abs_url('/')], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Proyectos', 'item' => abs_url('/proyectos')], ['@type' => 'ListItem', 'position' => 3, 'name' => $p['title'], 'item' => abs_url('/proyectos/' . $p['slug'])]]],
  ]];
include __DIR__ . '/includes/header.php';
?>
<section class="phero phero--p"><div class="wrap"><p class="eyebrow"><a href="<?= BASE ?>/proyectos">Proyectos</a> · <?= e($p['category']) ?></p><h1><?= e($p['title']) ?></h1><?php if (!empty($p['subtitle'])): ?><p class="lead"><?= e($p['subtitle']) ?></p><?php endif; ?></div></section>
<section class="sec sec--cream"><div class="wrap pdet">
  <div class="pdet__main">
    <?php if ($n > 1): ?>
    <div class="slider spas" data-slider data-label="a la foto" data-lightbox>
      <div class="slider__track" data-track tabindex="0" aria-label="Fotos de <?= e($p['title']) ?>">
        <?php foreach ($photos as $k => $ph): ?><figure class="gslide" data-slide><?= up_img($ph, ($k === 0 && !empty($p['alt']) ? $p['alt'] : $p['title'] . ' – foto ' . ($k + 1)), ['sizes' => '(min-width:900px) 560px, 88vw']) ?></figure><?php endforeach; ?>
      </div>
      <div class="slider__ctl"><button class="ar" data-prev aria-label="Foto anterior"><i class="arr arr--l"></i></button><div class="dots" data-dots></div><button class="ar" data-next aria-label="Foto siguiente"><i class="arr"></i></button></div>
    </div>
    <?php elseif ($n === 1): ?>
    <figure class="pdet__cover" data-lightbox><?= up_img($photos[0], ($p['alt'] ?? '') ?: $p['title'], ['sizes' => '(min-width:900px) 60vw, 92vw', 'eager' => true]) ?></figure>
    <?php else: ?>
    <div class="pdet__cover"><?= project_media($p, $idx, '(min-width:900px) 60vw, 92vw') ?></div>
    <p class="muted">Pronto agregaremos fotos de este proyecto.</p>
    <?php endif; ?>

    <?php if ($n >= 3): ?>
    <div class="shead"><h2>Galería</h2><p><?= $n ?> fotos · toca una para verla en grande</p></div>
    <div class="mosaic" data-lightbox>
      <?php foreach ($photos as $k => $ph): ?><figure><?= up_img($ph, $p['title'] . ' – foto ' . ($k + 1), ['sizes' => '(min-width:700px) 20vw, 50vw']) ?></figure><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <aside class="pdet__side">
    <h2>Sobre el proyecto</h2>
    <p><?= nl2br(e($p['description'] ?: 'Diseño y ejecución integral a cargo de ' . SITE_NAME . '.')) ?></p>
    <dl><dt>Categoría</dt><dd><?= e($p['category']) ?></dd><?php if (!empty($p['location'])): ?><dt>Ubicación</dt><dd><?= e($p['location']) ?></dd><?php endif; ?><?php if (!empty($p['year'])): ?><dt>Año</dt><dd><?= e((string)$p['year']) ?></dd><?php endif; ?></dl>
    <a class="btn btn--solid" href="<?= BASE ?>/contacto?proyecto=<?= e($p['slug']) ?>">Quiero algo así <i class="arr"></i></a>
  </aside>
</div>
</section>
<?= show_section($p) ?>
<section class="sec sec--cream sec--tight">
<?php if (count($all) > 1): ?><div class="wrap pnav"><a href="<?= BASE ?>/proyectos/<?= e($prev['slug']) ?>"><i class="arr arr--l"></i> <?= e($prev['title']) ?></a><a href="<?= BASE ?>/proyectos/<?= e($next['slug']) ?>"><?= e($next['title']) ?> <i class="arr"></i></a></div><?php else: ?><div class="wrap pnav"><a href="<?= BASE ?>/proyectos"><i class="arr arr--l"></i> Todos los proyectos</a></div><?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
