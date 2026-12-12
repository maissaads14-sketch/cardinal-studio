<?php
require_once __DIR__ . '/includes/lib.php';
header('Content-Type: application/xml; charset=utf-8');
$urls = [['/', 1.0], ['/servicios', .9], ['/proyectos', .9], ['/nosotros', .6], ['/contacto', .7]];
foreach (services_all() as $s) $urls[] = ['/servicios/' . $s['slug'], .7, $s['updated'] ?? null];
foreach (projects_active() as $p) $urls[] = ['/proyectos/' . $p['slug'], .8, $p['updated'] ?? null];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) echo '<url><loc>' . e(abs_url($u[0])) . '</loc>' . (!empty($u[2]) ? '<lastmod>' . e(substr($u[2], 0, 10)) . '</lastmod>' : '') . '<changefreq>' . ($u[1] >= .9 ? 'weekly' : 'monthly') . '</changefreq><priority>' . $u[1] . "</priority></url>\n";
echo '</urlset>';
