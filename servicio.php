<?php
require_once __DIR__ . '/includes/lib.php';
require_once __DIR__ . '/includes/partials.php';
$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['slug'] ?? '')));
$s = $slug ? service_by_slug($slug) : null;
if (!$s) { http_response_code(404); include __DIR__ . '/404.php'; exit; }
$all = services_all(); $idx = (int)array_search($s['slug'], array_column($all, 'slug'), true);
$prev = $all[($idx - 1 + count($all)) % count($all)]; $next = $all[($idx + 1) % count($all)];
$photos = service_photos($s); $n = count($photos);
$current = 'servicios';
$m = manifest()[$s['img']] ?? null;
$ogimg = !empty($s['cover']) ? up_url($s['cover'], 1200) : ($m && $m['sizes'] ? '/build/img/' . $s['img'] . '-' . end($m['sizes']) . '.webp' : null);
$meta = ['title' => seo_title($s['title'] . ' en ' . CITY), 'desc' => mb_substr(trim(preg_replace('/\s+/', ' ', $s['text'] ?: $s['short'])), 0, 158), 'path' => '/servicios/' . $s['slug'], 'image' => $ogimg,
  'schema' => [
    ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $s['title'], 'description' => $s['text'], 'areaServed' => ['@type' => 'City', 'name' => CITY], 'serviceType' => $s['title'], 'provider' => ['@id' => abs_url('/#org')]],
    ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => abs_url('/')], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Servicios', 'item' => abs_url('/servicios')], ['@type' => 'ListItem', 'position' => 3, 'name' => $s['title'], 'item' => abs_url('/servicios/' . $s['slug'])]]],
  ]];
include __DIR__ . '/includes/header.php';
?>
<section class="phero phero--p"><div class="wrap"><p class="eyebrow"><a href="<?= BASE ?>/servicios">Servicios</a> · <?= e($s['n']) ?></p><h1><?= e($s['title']) ?></h1><?php if ($s['short'] !== ''): ?><p class="lead"><?= e($s['short']) ?></p><?php endif; ?></div></section>
<section class="sec sec--cream"><div class="wrap">
  <div class="sdet">
    <div class="sdet__t reveal"><h2>Sobre este servicio</h2><p><?= nl2br(e($s['text'])) ?></p>
      <div class="btns"><a class="btn btn--solid" href="<?= BASE ?>/contacto?servicio=<?= e($s['slug']) ?>">Cotizar este servicio <i class="arr"></i></a><a class="btn btn--ghost-d" href="<?= e(wa_link('Hola ' . SITE_NAME . ', me interesa: ' . $s['title'])) ?>" target="_blank" rel="noopener">Consultar por WhatsApp <i class="arr"></i></a></div></div>
    <?php if ($s['items']): ?><div class="sdet__box reveal"><h2>Qué incluye</h2><ul class="ticks"><?php foreach ($s['items'] as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  </div>

  <div class="shead"><h2>Nuestro trabajo</h2><p>Desliza o usa las flechas · toca una foto para verla en grande</p></div>
  <?php if ($n > 1): ?>
  <div class="slider spas" data-slider data-label="a la foto" data-lightbox>
    <div class="slider__track" data-track tabindex="0" aria-label="Fotos de <?= e($s['title']) ?>">
      <?php foreach ($photos as $k => $ph): ?><figure class="gslide" data-slide><?= photo_img($ph, $s['title'] . ' – foto ' . ($k + 1), ['sizes' => '(min-width:900px) 560px, 88vw']) ?></figure><?php endforeach; ?>
    </div>
    <div class="slider__ctl"><button class="ar" data-prev aria-label="Foto anterior"><i class="arr arr--l"></i></button><div class="dots" data-dots></div><button class="ar" data-next aria-label="Foto siguiente"><i class="arr"></i></button></div>
  </div>
  <?php else: ?>
  <figure class="gslide gslide--one" data-lightbox><?= photo_img($photos[0], $s['title'], ['sizes' => '(min-width:900px) 760px, 92vw']) ?></figure>
  <?php endif; ?>
  <?php if (empty($s['gallery'])): ?><p class="muted">Pronto agregaremos más fotos de este servicio.</p><?php endif; ?>

  <?php if ($n >= 3): ?>
  <div class="shead"><h2>Galería</h2><p><?= $n ?> fotos</p></div>
  <div class="mosaic" data-lightbox>
    <?php foreach ($photos as $k => $ph): ?><figure><?= photo_img($ph, $s['title'] . ' – foto ' . ($k + 1), ['sizes' => '(min-width:700px) 28vw, 50vw']) ?></figure><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="pnav"><a href="<?= BASE ?>/servicios/<?= e($prev['slug']) ?>"><i class="arr arr--l"></i> <?= e($prev['title']) ?></a><a href="<?= BASE ?>/servicios/<?= e($next['slug']) ?>"><?= e($next['title']) ?> <i class="arr"></i></a></div>
</div></section>
<?php $wa_service = $s['title']; include __DIR__ . '/includes/footer.php'; ?>
