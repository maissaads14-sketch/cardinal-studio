<?php
require_once __DIR__ . '/includes/lib.php';
require_once __DIR__ . '/includes/partials.php';
$current = 'proyectos';
$projects = projects_active();
$cats = array_values(array_unique(array_map(fn($p) => $p['category'], $projects)));
$meta = ['title' => 'Proyectos de diseño de interiores y arquitectura en ' . CITY . ' | ' . SITE_NAME, 'desc' => 'Explora oficinas, locales y espacios corporativos que diseñamos y construimos en ' . CITY . '. Diseño + ejecución con acabados de calidad.', 'path' => '/proyectos',
  'schema' => [['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Proyectos', 'url' => abs_url('/proyectos')]]];
include __DIR__ . '/includes/header.php';
?>
<section class="phero"><div class="wrap"><p class="eyebrow">Portafolio</p><h1>Proyectos que inspiran</h1><p class="lead">Espacios únicos, funcionales y con identidad propia.</p></div></section>
<section class="sec sec--cream"><div class="wrap">
  <?php if (count($cats) > 1): ?><div class="filters" data-filters role="group" aria-label="Filtrar por categoría"><button class="chip is-on" data-cat="*">Todos</button><?php foreach ($cats as $c): ?><button class="chip" data-cat="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach; ?></div><?php endif; ?>
  <div class="pgrid">
    <?php foreach ($projects as $i => $p): ?>
    <a class="pcard tilt reveal" href="<?= BASE ?>/proyectos/<?= e($p['slug']) ?>" data-cat="<?= e($p['category']) ?>" style="--d:<?= ($i % 3) * 80 ?>ms">
      <div class="pcard__img"><?= project_media($p, $i, '(min-width:900px) 30vw, (min-width:600px) 45vw, 92vw') ?></div>
      <div class="pcard__b"><span class="tag"><?= e($p['category']) ?></span><h2><?= e($p['title']) ?></h2><p><?= e($p['subtitle'] ?? '') ?></p></div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$projects): ?><p class="muted">Pronto publicaremos nuestros proyectos.</p><?php endif; ?>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
