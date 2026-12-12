<?php
require_once __DIR__ . '/includes/lib.php';
require_once __DIR__ . '/includes/partials.php';
$current = 'servicios';
$meta = ['title' => 'Servicios de diseño de interiores y remodelación en ' . CITY . ' | ' . SITE_NAME, 'desc' => 'Diseño de interiores corporativos, planos y arquitectura, branding espacial, construcción y remodelación en drywall, madera y material noble en ' . CITY . '. Pide tu propuesta.', 'path' => '/servicios',
  'schema' => [['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => abs_url('/')], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Servicios', 'item' => abs_url('/servicios')]]]]];
include __DIR__ . '/includes/header.php';
?>
<section class="phero"><div class="wrap"><p class="eyebrow">Servicios</p><h1>El cambio inicia aquí</h1><p class="lead">Diseño, planos, marca y obra en un solo equipo.</p></div></section>
<section class="sec sec--cream"><div class="wrap">
  <?php foreach (services_all() as $i => $s): $href = BASE . '/servicios/' . e($s['slug']); ?>
  <article class="srv reveal <?= $i % 2 ? 'srv--r' : '' ?>" id="<?= e($s['slug']) ?>">
    <div class="srv__img"><a href="<?= $href ?>" aria-label="Ver <?= e($s['title']) ?>"><?= service_media($s) ?><span class="srv__more">Ver galería <i class="arr"></i></span></a></div>
    <div class="srv__t"><span class="card__n"><?= e($s['n']) ?></span><h2><a href="<?= $href ?>"><?= e($s['title']) ?></a></h2><p><?= e($s['text']) ?></p>
      <ul class="ticks"><?php foreach ($s['items'] as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
      <div class="btns"><a class="btn btn--solid" href="<?= $href ?>">Ver galería y detalles <i class="arr"></i></a><a class="btn btn--ghost-d" href="<?= BASE ?>/contacto?servicio=<?= e($s['slug']) ?>">Cotizar</a></div></div>
  </article>
  <?php endforeach; ?>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
