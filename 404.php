<?php
require_once __DIR__ . '/includes/lib.php';
http_response_code(404);
$meta = ['title' => 'Página no encontrada | ' . SITE_NAME, 'path' => '/404', 'noindex' => true];
include __DIR__ . '/includes/header.php';
?>
<section class="phero"><div class="wrap"><p class="eyebrow">Error 404</p><h1>Esta página no existe</h1><p class="lead">Quizá el enlace cambió. Vuelve al inicio o revisa nuestros proyectos.</p><div class="btns"><a class="btn btn--solid" href="<?= BASE ?>/">Ir al inicio <i class="arr"></i></a><a class="btn btn--ghost" href="<?= BASE ?>/proyectos">Ver proyectos</a></div></div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
