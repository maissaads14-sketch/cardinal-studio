<?php
require_once __DIR__ . '/includes/lib.php';
require_once __DIR__ . '/includes/partials.php';
$current = 'nosotros';
$meta = ['title' => 'Nosotros: estudio de arquitectura e interiores en ' . CITY . ' | ' . SITE_NAME, 'desc' => SITE_NAME . ' es un estudio integral de arquitectura, diseño interior y construcción para empresas. Conoce nuestro enfoque y equipo.', 'path' => '/nosotros', 'schema' => [['@context' => 'https://schema.org', '@type' => 'AboutPage', 'name' => 'Nosotros', 'url' => abs_url('/nosotros'), 'about' => ['@id' => abs_url('/#org')]]]];
include __DIR__ . '/includes/header.php';
?>
<section class="phero"><div class="wrap"><p class="eyebrow">Nosotros</p><h1>Más que diseño, creamos valor.</h1><p class="lead">Un equipo de arquitectos, diseñadores y técnicos que convierte la identidad de tu marca en espacios que funcionan.</p></div></section>
<section class="sec sec--cream"><div class="wrap srv"><div class="srv__img reveal"><?= img('nosotros', 'Equipo de ' . SITE_NAME, ['sizes' => '(min-width:900px) 45vw, 92vw']) ?></div>
  <div class="srv__t reveal"><h2>Diseño y obra, un solo equipo</h2><p>Nacimos para eliminar la distancia entre lo que se dibuja y lo que se construye. Diseñamos, detallamos y ejecutamos cada proyecto con equipo propio, para que el resultado sea idéntico a lo prometido.</p><p>Trabajamos con empresas que entienden el espacio como una herramienta de marca, productividad y crecimiento.</p><ul class="ticks"><li>Atención directa del arquitecto responsable</li><li>Presupuestos y plazos claros</li><li>Materiales de calidad y proveedores verificados</li><li>Garantía y soporte posterior a la entrega</li></ul></div></div></section>
<section class="why"><div class="why__l"><div class="why__lin"><p class="eyebrow">Nuestro enfoque</p><h2>Cuatro principios en cada obra.</h2></div></div>
<ul class="why__r"><?php foreach (WHY as $i => [$t, $d]): ?><li class="reveal" style="--d:<?= $i * 80 ?>ms"><?= icon($i) ?><div><h3><?= $t ?></h3><p><?= $d ?></p></div></li><?php endforeach; ?></ul></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
