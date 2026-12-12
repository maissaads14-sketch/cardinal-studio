<?php
require_once __DIR__ . '/includes/lib.php';
require_once __DIR__ . '/includes/partials.php';

/** Minúsculas sin tildes para comparar. */
function norm(string $s): string {
  $s = mb_strtolower($s, 'UTF-8');
  return strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']);
}
/** Busca en proyectos activos y servicios. Devuelve [ ['type','title','sub','url','item'], ... ] ordenado por relevancia. */
function site_search(string $q, int $limit = 30): array {
  $terms = array_values(array_filter(preg_split('/\s+/', norm(trim($q)))));
  if (!$terms) return [];
  $out = [];
  $score = function (string $title, string $rest) use ($terms): int {
    $t = norm($title); $r = norm($rest); $sc = 0;
    foreach ($terms as $w) {
      if (str_contains($t, $w)) $sc += str_starts_with($t, $w) ? 6 : 4;
      elseif (str_contains($r, $w)) $sc += 1;
      else return 0; // todas las palabras deben aparecer
    }
    return $sc;
  };
  foreach (services_all() as $s) {
    $sc = $score($s['title'], $s['short'] . ' ' . $s['text'] . ' ' . implode(' ', $s['items']));
    if ($sc) $out[] = ['type' => 'Servicio', 'title' => $s['title'], 'sub' => $s['short'], 'url' => '/servicios/' . $s['slug'], 'sc' => $sc + 1, 'item' => ['s', $s]];
  }
  try { $projects = projects_active(); } catch (Throwable $ex) { $projects = []; }
  foreach ($projects as $i => $p) {
    $sc = $score($p['title'] . ' ' . $p['category'], ($p['subtitle'] ?? '') . ' ' . $p['description'] . ' ' . $p['location']);
    if ($sc) $out[] = ['type' => 'Proyecto', 'title' => $p['title'], 'sub' => $p['category'] . ($p['location'] ? ' · ' . $p['location'] : ''), 'url' => '/proyectos/' . $p['slug'], 'sc' => $sc, 'item' => ['p', $p, $i]];
  }
  usort($out, fn($a, $b) => $b['sc'] <=> $a['sc']);
  return array_slice($out, 0, $limit);
}

$q = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 80));

// Sugerencias en vivo (JSON) para el buscador del menú
if (isset($_GET['json'])) {
  header('Content-Type: application/json; charset=UTF-8');
  $res = mb_strlen($q) >= 2 ? array_slice(site_search($q), 0, 6) : [];
  echo json_encode(array_map(fn($r) => ['type' => $r['type'], 'title' => $r['title'], 'sub' => $r['sub'], 'url' => BASE . $r['url']], $res), JSON_UNESCAPED_UNICODE);
  exit;
}

$current = '';
$results = $q !== '' ? site_search($q) : [];
$meta = ['title' => ($q !== '' ? 'Resultados para “' . $q . '” | ' : 'Buscar | ') . SITE_NAME, 'desc' => 'Busca proyectos y servicios de ' . SITE_NAME . '.', 'path' => '/buscar', 'noindex' => true];
include __DIR__ . '/includes/header.php';
?>
<section class="phero"><div class="wrap"><p class="eyebrow">Buscador</p><h1><?= $q !== '' ? 'Resultados para “' . e($q) . '”' : '¿Qué estás buscando?' ?></h1>
  <form class="srch srch--big" role="search" action="<?= BASE ?>/buscar" method="get"><label class="sr" for="q-p">Buscar</label>
    <svg class="srch__ic" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.500 4.500"/></svg>
    <input id="q-p" class="srch__in" type="search" name="q" value="<?= e($q) ?>" placeholder="Oficinas, remodelación, branding…" <?= $q === '' ? 'autofocus' : '' ?>>
    <button class="btn btn--solid srch__btn" type="submit">Buscar</button></form>
</div></section>
<section class="sec sec--cream"><div class="wrap">
  <?php if ($q === ''): ?>
    <p class="muted">Escribe una palabra para buscar entre nuestros proyectos y servicios. Algunas ideas:</p>
    <div class="filters"><?php foreach (array_slice(array_column(services_all(), 'title'), 0, 5) as $t): ?><a class="chip" href="<?= BASE ?>/buscar?q=<?= urlencode($t) ?>"><?= e($t) ?></a><?php endforeach; ?><?php foreach (array_slice(CATEGORIES, 0, 3) as $t): ?><a class="chip" href="<?= BASE ?>/buscar?q=<?= urlencode($t) ?>"><?= e($t) ?></a><?php endforeach; ?></div>
  <?php elseif (!$results): ?>
    <p class="srch__empty">No encontramos resultados para “<strong><?= e($q) ?></strong>”. Prueba con otra palabra o explora nuestras secciones.</p>
    <div class="btns"><a class="btn btn--solid" href="<?= BASE ?>/proyectos">Ver proyectos <i class="arr"></i></a><a class="btn btn--ghost-d" href="<?= BASE ?>/servicios">Ver servicios</a></div>
  <?php else: ?>
    <p class="muted srch__count"><?= count($results) ?> resultado<?= count($results) === 1 ? '' : 's' ?></p>
    <div class="pgrid">
      <?php foreach ($results as $i => $r): $it = $r['item']; ?>
      <a class="pcard tilt" href="<?= BASE . e($r['url']) ?>">
        <div class="pcard__img"><?= $it[0] === 'p' ? project_media($it[1], $it[2], '(min-width:900px) 30vw, (min-width:600px) 45vw, 92vw') : service_media($it[1], '(min-width:900px) 30vw, (min-width:600px) 45vw, 92vw') ?></div>
        <div class="pcard__b"><span class="tag"><?= $r['type'] ?><?= $it[0] === 'p' ? ' · ' . e($it[1]['category']) : '' ?></span><h2><?= e($r['title']) ?></h2><p><?= e($it[0] === 'p' ? ($it[1]['subtitle'] ?? '') : $it[1]['short']) ?></p></div>
      </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
