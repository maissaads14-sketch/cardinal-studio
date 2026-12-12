<?php
require_once __DIR__ . '/includes/lib.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nAllow: /\nDisallow: " . BASE . "/admin/\nDisallow: " . BASE . "/includes/\nDisallow: " . BASE . "/install.php\n\nSitemap: " . abs_url('/sitemap.xml') . "\n";
