<?php
function project_media(array $p, int $i, string $sizes = '(min-width:900px) 40vw, 90vw'): string {
  return !empty($p['cover']) ? up_img($p['cover'], ($p['alt'] ?? '') ?: $p['title'], ['sizes' => $sizes]) : '<span class="ph ' . ph_class($i) . '" role="img" aria-label="' . e($p['title']) . '"></span>';
}
function icon(int $i): string {
  $p = [
    '<path d="M4 20V9l8-5 8 5v11M9 20v-6h6v6"/>',
    '<path d="M12 3 3 8l9 5 9-5-9-5ZM3 13l9 5 9-5"/>',
    '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    '<path d="m12 3 2.600 5.400 5.900.8-4.300 4.100 1 5.800L12 16.300 6.800 19.100l1-5.800L3.500 9.200l5.900-.8L12 3Z"/>',
  ][$i % 4];
  return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Portada del servicio: la subida desde el admin o, si no hay, la imagen del diseño. */
function service_media(array $s, string $sizes = '(min-width:900px) 45vw, 92vw'): string {
  return !empty($s['cover']) ? up_img($s['cover'], $s['title'], ['sizes' => $sizes]) : img($s['img'], $s['title'], ['sizes' => $sizes]);
}
/** Todas las fotos del servicio: portada primero y luego la galería. */
function service_photos(array $s): array {
  $out = [!empty($s['cover']) ? ['up', $s['cover']] : ['theme', $s['img']]];
  foreach ($s['gallery'] ?? [] as $g) $out[] = ['up', $g];
  return $out;
}
function photo_img(array $ph, string $alt, array $o = []): string { return $ph[0] === 'up' ? up_img($ph[1], $alt, $o) : img($ph[1], $alt, $o); }

/** Todas las fotos subidas de un proyecto: portada primero y luego la galería (sin placeholders). */
function project_photos(array $p): array {
  $out = [];
  if (!empty($p['cover'])) $out[] = $p['cover'];
  foreach ($p['gallery'] ?? [] as $g) $out[] = $g;
  return $out;
}

/* ---------- Modelos 3D, vistas 360° y planos de un proyecto ---------- */
function show_card(array $it, string $ptitle, int $i, bool $inFlow): string {
  $kind = $it['kind'] ?? 'plan'; $label = SHOW_KINDS[$kind] ?? 'Vista'; $title = trim((string)($it['title'] ?? '')) ?: $label;
  $alt = $title . ' – ' . strtolower($label) . ' del proyecto ' . $ptitle;
  if ($kind === 'model' && !empty($it['file'])) { $f = UPLOAD_DIR . '/' . $it['file']; $d = ['src' => BASE . '/uploads/' . $it['file'], 'poster' => up_url($it['img'] ?? null, 960), 'bytes' => is_file($f) ? (int)filesize($f) : 0]; $btn = 'Explorar en 3D'; }
  elseif ($kind === 'pano' && !empty($it['img']['pano'])) { $d = ['src' => BASE . '/uploads/' . $it['img']['pano']]; $btn = 'Ver en 360°'; }
  elseif (!empty($it['img'])) { $d = ['src' => up_url($it['img'], 1600)]; $btn = 'Ampliar'; $kind = 'plan'; }
  else return '';
  $media = !empty($it['img']) ? up_img($it['img'], $alt, ['sizes' => '(min-width:900px) 720px, 90vw']) : '<span class="ph show__ph ' . ph_class($i) . '" role="img" aria-label="' . e($alt) . '"></span>';
  $icon = ['model' => '<path d="m12 3 8 4.500v9L12 21l-8-4.500v-9L12 3Zm0 9 8-4.500M12 12v9m0-9L4 7.500"/>', 'pano' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>', 'plan' => '<path d="M4 20V4h16v16H4Zm0-8h8V4m0 8h8"/>'][$kind];
  return '<div class="show__card" data-show="' . e($kind) . '" data-src="' . e($d['src']) . '"' . (!empty($d['poster']) ? ' data-poster="' . e($d['poster']) . '"' : '') . ' data-title="' . e($alt) . '"' . ($kind === 'model' ? ' data-name="' . e($title) . '" data-bytes="' . (int)($d['bytes'] ?? 0) . '"' : '') . '>'
    . '<div class="show__media" data-nolightbox>' . $media . '</div>'
    . '<span class="show__badge"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icon . '</svg>' . e($label) . '</span>'
    . '<button class="btn btn--light show__go" type="button" data-go>' . e($btn) . ' <i class="arr"></i></button>'
    . '<div class="show__live" data-live hidden></div>'
    . '<div class="flow__cap"><strong>' . e($title) . '</strong><span>' . e($label) . '</span></div>'
    . '</div>';
}
/** Sección "Explora el proyecto": 1 elemento = fijo; 2 o más = carrusel (el mismo coverflow de la portada). */
function show_section(array $p): string {
  $items = array_values(array_filter($p['showcase'] ?? [], fn($it) => show_card($it, '', 0, false) !== ''));
  if (!$items) return '';
  $n = count($items); $kinds = array_unique(array_column($items, 'kind'));
  $names = array_map(fn($k) => ['model' => 'modelos 3D', 'pano' => 'vistas 360°', 'plan' => 'planos y renders'][$k] ?? '', $kinds);
  $what = ucfirst(implode(', ', array_slice($names, 0, -1)) . (count($names) > 1 ? ' y ' : '') . end($names));
  $hint = in_array('model', $kinds, true) || in_array('pano', $kinds, true) ? 'Arrastra para girar y mira el espacio desde cualquier ángulo.' : 'Toca para ver los detalles en grande.';
  $o = '<section class="sec sec--dark show" id="explora" aria-labelledby="explora-t" data-v3d="' . e(asset('js/viewer3d.min.js')) . '" data-v3dcss="' . e(asset('css/viewer3d.css')) . '" data-unit="' . e(defined('MODEL_UNIT') ? MODEL_UNIT : 'm') . '" data-pn="' . e(asset('vendor/pannellum.js')) . '" data-pncss="' . e(asset('vendor/pannellum.css')) . '">'
    . '<div class="wrap proj__grid"><div class="proj__intro"><h2 id="explora-t">Explora el proyecto</h2><p>' . e($what) . '. ' . e($hint) . '</p></div>';
  if ($n === 1) return $o . '<div class="show__one">' . show_card($items[0], $p['title'], 0, false) . '</div></div></section>';
  $o .= '<div class="flow flow--show" data-flow data-noplay aria-roledescription="carrusel" aria-label="Modelos 3D, vistas 360° y planos de ' . e($p['title']) . '"><div class="flow__stage" data-stage>';
  foreach ($items as $i => $it) $o .= '<div class="flow__slide show__slide" data-fslide>' . show_card($it, $p['title'], $i, true) . '</div>';
  return $o . '</div><div class="flow__ctl"><button class="ar ar--l" data-fprev aria-label="Anterior"><i class="arr arr--l"></i></button><span class="count" data-count aria-live="polite">01 / ' . str_pad((string)$n, 2, '0', STR_PAD_LEFT) . '</span><button class="ar ar--l" data-fnext aria-label="Siguiente"><i class="arr"></i></button></div></div></div></section>';
}
