<?php
/** Variables esperadas: $meta = [title, desc, path, image?, type?, schema?[], noindex?] ; $current = slug del menú */
require_once __DIR__ . '/lib.php';
$meta = $meta ?? [];
$title = $meta['title'] ?? 'Diseño de interiores, arquitectura y remodelaciones en ' . CITY . ' | ' . SITE_NAME;
$desc  = $meta['desc'] ?? 'Estudio de diseño de interiores, arquitectura y remodelaciones en ' . CITY . '. Diseñamos y construimos oficinas, locales y espacios comerciales (drywall, madera y material noble). Pide tu propuesta.';
$path  = $meta['path'] ?? '/';
$canon = abs_url($path);
$ogimg = abs_url($meta['image'] ?? '/build/img/og-cover-1200.webp');
$hoursSpec = [['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => HOURS_DAYS, 'opens' => HOURS_OPEN, 'closes' => HOURS_CLOSE]];
$areas = array_map(fn($d) => ['@type' => 'AdministrativeArea', 'name' => $d . ', ' . CITY], DISTRICTS);
$current = $current ?? '';
$org = [
  '@context' => 'https://schema.org', '@type' => ['HomeAndConstructionBusiness', 'ProfessionalService'],
  '@id' => abs_url('/#org'), 'name' => SITE_NAME, 'url' => abs_url('/'), 'image' => abs_url('/build/img/og-cover-1200.webp'),
  'logo' => abs_url('/build/img/logo-h.svg'), 'telephone' => PHONE, 'email' => CONTACT_EMAIL, 'priceRange' => '$$',
  'description' => 'Estudio de diseño de interiores, arquitectura, branding espacial, construcción y remodelación para empresas en Lima.',
  'openingHoursSpecification' => $hoursSpec, 'knowsAbout' => ['Diseño de interiores', 'Arquitectura', 'Remodelación', 'Branding espacial', 'Construcción en drywall', 'Carpintería en madera'],
  'address' => ['@type' => 'PostalAddress', 'addressLocality' => CITY, 'addressRegion' => REGION, 'addressCountry' => COUNTRY],
  'contactPoint' => [['@type' => 'ContactPoint', 'contactType' => 'ventas', 'telephone' => PHONE, 'email' => CONTACT_EMAIL, 'areaServed' => COUNTRY, 'availableLanguage' => 'es']],
  'areaServed' => array_merge([['@type' => 'City', 'name' => CITY]], $areas), 'sameAs' => array_values(array_filter(SOCIAL, fn($u) => $u !== '#')),
  'makesOffer' => array_map(fn($s) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $s['title']]], services_all()),
];
$schemas = array_merge([$org], $meta['schema'] ?? []);
$sub = ['servicios' => [], 'proyectos' => []];
foreach (services_all() as $sv) $sub['servicios'][] = [$sv['title'], '/servicios/' . $sv['slug']];
try { foreach (array_values(array_unique(array_map(fn($pr) => $pr['category'], projects_active()))) as $cat) $sub['proyectos'][] = [$cat, '/proyectos?cat=' . rawurlencode($cat)]; } catch (Throwable $ex) { /* sin BD de proyectos */ }
$nav = ['/' => ['Inicio', 'inicio'], '/servicios' => ['Servicios', 'servicios'], '/proyectos' => ['Proyectos', 'proyectos'], '/nosotros' => ['Nosotros', 'nosotros'], '/contacto' => ['Contacto', 'contacto']];
?><!doctype html>
<html lang="es-PE">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="robots" content="<?= !empty($meta['noindex']) ? 'noindex,follow' : 'index,follow,max-image-preview:large' ?>">
<link rel="canonical" href="<?= e($canon) ?>">
<meta name="theme-color" content="#1a1715">
<meta name="author" content="<?= SITE_NAME ?>">
<link rel="alternate" hreflang="es-PE" href="<?= e($canon) ?>">
<link rel="alternate" hreflang="x-default" href="<?= e($canon) ?>">
<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= SITE_NAME ?>">
<meta property="og:locale" content="es_PE">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canon) ?>">
<meta property="og:image" content="<?= e($ogimg) ?>">
<meta property="og:image:alt" content="<?= e($title) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($title) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($ogimg) ?>">
<link rel="icon" href="<?= BASE ?>/favicon/favicon-32.png" sizes="32x32" type="image/png">
<link rel="apple-touch-icon" href="<?= BASE ?>/favicon/apple-touch-icon.png">
<link rel="manifest" href="<?= BASE ?>/site.webmanifest">
<link rel="preload" href="<?= BASE ?>/build/fonts/bodoni-moda-latin-500-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= BASE ?>/build/fonts/jost-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<script>document.documentElement.className="js";setTimeout(function(){if(!document.documentElement.dataset.ok)document.documentElement.classList.add("rv-off")},3000)</script>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<?php foreach ($schemas as $schema): ?><script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endforeach; ?>
</head>
<body>
<a class="skip" href="#main">Saltar al contenido</a>
<?php
$q_form = function (string $id) { ob_start(); ?>
<form class="srch" role="search" action="<?= BASE ?>/buscar" method="get" autocomplete="off">
  <label class="sr" for="<?= $id ?>">Buscar en el sitio</label>
  <svg class="srch__ic" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.500 4.500"/></svg>
  <input id="<?= $id ?>" class="srch__in" type="search" name="q" placeholder="Buscar…" enterkeyhint="search" data-suggest>
  <button class="srch__go" type="submit" aria-label="Buscar"><i class="arr"></i></button>
  <div class="srch__list" role="listbox" hidden></div>
</form>
<?php return ob_get_clean(); };
?>
<div class="topbar"><div class="wrap topbar__in">
  <div class="topbar__l"><a href="tel:<?= e(preg_replace('/[^+\d]/', '', PHONE)) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.500 1.500a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg><?= e(PHONE) ?></a><a href="mailto:<?= e(CONTACT_EMAIL) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><?= e(CONTACT_EMAIL) ?></a></div>
  <div class="topbar__r"><span><?= e(ADDRESS) ?> · <?= e(HOURS) ?></span></div>
</div></div>
<header class="hdr" id="hdr">
  <div class="wrap hdr__in">
    <a class="logo" href="<?= BASE ?>/" aria-label="<?= SITE_NAME ?> – Inicio"><img src="<?= BASE ?>/build/img/logo-h.svg" width="290" height="73" alt="<?= SITE_NAME ?>"></a>
    <nav class="nav" aria-label="Principal">
      <?php foreach ($nav as $href => [$label, $key]): $cur = $current === $key ? ' aria-current="page"' : ''; if (!empty($sub[$key])): ?>
      <div class="nav__i has-sub">
        <a href="<?= BASE . $href ?>"<?= $cur ?> aria-haspopup="true"><?= $label ?><svg class="chev" viewBox="0 0 12 12" width="10" height="10" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m2.500 4.500 3.500 3.500 3.500-3.500"/></svg></a>
        <div class="nav__sub"><div class="nav__sub-in">
          <?php foreach ($sub[$key] as [$sl, $su]): ?><a href="<?= BASE . $su ?>"><?= e($sl) ?></a><?php endforeach; ?>
          <a class="nav__all" href="<?= BASE . $href ?>">Ver todo <i class="arr"></i></a>
        </div></div>
      </div>
      <?php else: ?><a href="<?= BASE . $href ?>"<?= $cur ?>><?= $label ?></a>
      <?php endif; endforeach; ?>
    </nav>
    <div class="hdr__tools">
      <div class="hdr__search"><?= $q_form('q-d') ?></div>
      <a class="btn btn--solid hdr__cta" href="<?= BASE ?>/contacto">Solicitar propuesta <i class="arr"></i></a>
      <a class="hdr__ico hdr__ico--s" href="<?= BASE ?>/buscar" id="searchBtn" aria-label="Buscar"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.500 4.500"/></svg></a>
      <button class="burger" id="burger" aria-expanded="false" aria-controls="drawer" aria-label="Abrir menú"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>
<div class="drawer" id="drawer" aria-hidden="true">
  <div class="drawer__bg" data-close></div>
  <aside class="drawer__p" role="dialog" aria-modal="true" aria-label="Menú">
    <?= $q_form('q-m') ?>
    <nav class="drawer__nav" aria-label="Menú móvil">
      <?php $navN = 0; foreach ($nav as $href => [$label, $key]): $navN++; $cur = $current === $key ? ' aria-current="page"' : ''; $has = !empty($sub[$key]); ?>
      <div class="dn<?= $has ? ' has-sub' : '' ?>">
        <div class="dn__row">
          <a href="<?= BASE . $href ?>"<?= $cur ?>><span class="drawer__l"><?= $label ?></span><?php if (!$has): ?><i class="arr"></i><?php endif; ?></a>
          <?php if ($has): ?><button class="dn__t" type="button" aria-expanded="false" aria-controls="sub-<?= $key ?>" aria-label="Mostrar <?= $label ?>"><svg viewBox="0 0 12 12" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m2.500 4.500 3.500 3.500 3.500-3.500"/></svg></button><?php endif; ?>
        </div>
        <?php if ($has): ?><div class="dn__sub" id="sub-<?= $key ?>"><ul>
          <?php foreach ($sub[$key] as [$sl, $su]): ?><li><a href="<?= BASE . $su ?>"><?= e($sl) ?></a></li><?php endforeach; ?>
          <li><a class="dn__all" href="<?= BASE . $href ?>">Ver todo <i class="arr"></i></a></li>
        </ul></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </nav>
    <a class="btn btn--solid drawer__cta" href="<?= BASE ?>/contacto">Solicitar propuesta <i class="arr"></i></a>
    <div class="drawer__info">
      <a href="tel:<?= e(preg_replace('/[^+\d]/', '', PHONE)) ?>"><?= e(PHONE) ?></a>
      <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a>
      <span><?= e(ADDRESS) ?> · <?= e(HOURS) ?></span>
    </div>
  </aside>
</div>
<main id="main">
