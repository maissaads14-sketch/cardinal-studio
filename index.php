<?php
require_once __DIR__ . '/includes/lib.php';
require_once __DIR__ . '/includes/partials.php';
$current = 'inicio';
$faqSchema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], FAQ)];
$meta = ['path' => '/', 'schema' => [['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => abs_url('/#website'), 'name' => SITE_NAME, 'url' => abs_url('/'), 'inLanguage' => 'es-PE', 'publisher' => ['@id' => abs_url('/#org')]], $faqSchema]];
include __DIR__ . '/includes/header.php';
$projects = projects_active();
?>
<section class="hero">
  <div class="hero__bg" aria-hidden="true"><?php readfile(__DIR__ . '/includes/hero-draw.svg'); ?></div>
  <div class="wrap hero__in">
    <p class="eyebrow"><?= SITE_TAG ?></p>
    <h1><span class="ln"><span>Transformamos</span></span> <span class="ln"><span>tu <em>espacio</em></span></span></h1>
    <p class="lead">El proceso que tu marca necesita.</p>
    <div class="btns"><a class="btn btn--solid" href="<?= BASE ?>/proyectos">Ver proyectos <i class="arr"></i></a><a class="btn btn--ghost" href="<?= BASE ?>/contacto">Contáctanos <i class="arr"></i></a></div>
  </div>
  <div class="hero__rail"><nav class="wrap hero__strip" aria-label="Nuestros servicios"><?php foreach (services_all() as $s): ?><a href="<?= BASE ?>/servicios/<?= e($s['slug']) ?>"><b><?= e($s['n']) ?></b><span><?= e($s['title']) ?></span><i class="arr"></i></a><?php endforeach; ?></nav></div>
</section>

<?php $mq = ['Diseño de interiores', 'Arquitectura', 'Remodelaciones', 'Branding espacial', 'Construcción en drywall, madera y material noble', CITY . ', Perú']; ?>
<div class="marquee" role="presentation"><div class="marquee__track"><?php for ($k = 0; $k < 2; $k++): ?><div class="marquee__set"<?= $k ? ' aria-hidden="true"' : '' ?>><?php foreach ($mq as $w): ?><span><?= e($w) ?></span><i></i><?php endforeach; ?></div><?php endfor; ?></div></div>

<section class="sec sec--cream svc" id="servicios">
  <div class="wrap svc__grid">
    <div class="svc__intro reveal"><p class="eyebrow">Servicios</p><h2>Servicios que transforman tus <em>espacios</em></h2><p class="sec__lead">Diseño, planos, marca y obra en un solo equipo.</p><a class="link" href="<?= BASE ?>/servicios">Ver todos los servicios <i class="arr"></i></a></div>
    <div class="slider" data-slider>
      <div class="slider__track" data-track tabindex="0" aria-label="Servicios">
        <?php foreach (services_all() as $s): ?>
        <a class="card tilt" href="<?= BASE ?>/servicios/<?= e($s['slug']) ?>" data-slide>
          <div class="card__img"><?= service_media($s, '(min-width:900px) 22vw, 70vw') ?></div>
          <div class="card__b"><span class="card__n"><?= $s['n'] ?></span><h3><?= e($s['title']) ?></h3></div>
          <span class="card__go" aria-hidden="true"><i class="arr"></i></span>
        </a>
        <?php endforeach; ?>
      </div>
      <div class="slider__ctl"><button class="ar" data-prev aria-label="Anterior"><i class="arr arr--l"></i></button><div class="dots" data-dots></div><button class="ar" data-next aria-label="Siguiente"><i class="arr"></i></button></div>
    </div>
  </div>
</section>

<section class="sec sec--dark proj" id="proyectos-home">
  <div class="wrap proj__grid">
    <div class="proj__intro reveal"><p class="eyebrow">Portafolio</p><h2>Proyectos que <em>inspiran</em></h2><p>Espacios únicos, funcionales y con identidad propia.</p><a class="link link--l" href="<?= BASE ?>/proyectos">Ver todos los proyectos <i class="arr"></i></a></div>
    <div class="flow" data-flow aria-roledescription="carrusel" aria-label="Proyectos destacados">
      <div class="flow__stage" data-stage>
        <?php foreach ($projects as $i => $p): ?>
        <a class="flow__slide" href="<?= BASE ?>/proyectos/<?= e($p['slug']) ?>" data-fslide>
          <div class="flow__media"><?= project_media($p, $i, '(min-width:900px) 34vw, 80vw') ?></div>
          <div class="flow__cap"><strong><?= e($p['title']) ?></strong><span><?= e($p['subtitle'] ?? $p['category']) ?></span></div>
        </a>
        <?php endforeach; ?>
        <?php if (!$projects): ?><p class="muted">Pronto publicaremos nuestros proyectos.</p><?php endif; ?>
      </div>
      <div class="flow__ctl"><button class="ar ar--l" data-fprev aria-label="Proyecto anterior"><i class="arr arr--l"></i></button><span class="count" data-count aria-live="polite">01 / <?= str_pad((string)max(1, count($projects)), 2, '0', STR_PAD_LEFT) ?></span><button class="ar ar--l" data-fnext aria-label="Proyecto siguiente"><i class="arr"></i></button></div>
    </div>
  </div>
</section>

<section class="sec sec--cream proc">
  <div class="wrap proc__grid">
    <div class="proc__intro reveal"><p class="eyebrow">Metodología</p><h2>Un proceso claro, <em>resultados reales.</em></h2><p>Desde la idea hasta la entrega, te acompañamos en cada etapa.</p></div>
    <ol class="proc__list">
      <?php foreach (PROCESS as $k => [$n, $t, $d, $im]): ?>
      <li class="step reveal" style="--d:<?= $k * 90 ?>ms"><div class="step__img"><?= img($im, $t, ['sizes' => '(min-width:900px) 12vw, 40vw']) ?></div><div><span class="step__n"><?= $n ?></span><h3><?= $t ?></h3><p><?= $d ?></p></div></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="why">
  <div class="why__l"><div class="why__lin"><p class="eyebrow">¿Por qué <?= SITE_NAME ?>?</p><h2>Más que diseño, creamos <em>valor.</em></h2></div></div>
  <ul class="why__r">
    <?php foreach (WHY as $i => [$t, $d]): ?><li class="reveal" style="--d:<?= $i * 80 ?>ms"><?= icon($i) ?><div><h3><?= $t ?></h3><p><?= $d ?></p></div></li><?php endforeach; ?>
  </ul>
</section>

<section class="sec sec--paper zones" aria-labelledby="zonas-t">
  <div class="wrap zones__grid">
    <div class="zones__intro reveal"><p class="eyebrow">Cobertura</p><h2 id="zonas-t">Diseño de interiores y remodelaciones en toda <em><?= CITY ?></em></h2><p>Diseñamos y construimos oficinas, locales comerciales, restaurantes y espacios corporativos. Trabajamos en Lima Metropolitana, en distritos como:</p></div>
    <div class="reveal"><ul class="zones__list"><?php foreach (DISTRICTS as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul><p class="zones__note">¿Tu local está en otro distrito? <a class="link" href="<?= BASE ?>/contacto">Escríbenos</a></p></div>
  </div>
</section>

<section class="sec sec--cream faq" aria-labelledby="faq-t">
  <div class="wrap faq__grid">
    <div class="reveal"><p class="eyebrow">Dudas comunes</p><h2 id="faq-t">Preguntas <em>frecuentes</em></h2><p class="muted">Lo que más nos preguntan antes de empezar un proyecto.</p></div>
    <div class="faq__list reveal"><?php foreach (FAQ as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
