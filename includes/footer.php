</main>
<section class="cta">
  <div class="wrap cta__in">
    <div><p class="eyebrow">Tu próximo proyecto</p><h2>Tu proyecto, <em>en buenas manos.</em></h2><p>Cuéntanos qué necesitas y te enviaremos una propuesta personalizada.</p></div>
    <div class="btns"><a class="btn btn--solid" href="<?= BASE ?>/contacto">Solicitar propuesta <i class="arr"></i></a><a class="btn btn--ghost" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener">Escribir por WhatsApp</a></div>
  </div>
</section>
<?php
$soc_icons = [
  'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.500" cy="6.500" r=".6" fill="currentColor"/>',
  'linkedin' => '<path d="M6.500 9.500v8M6.500 6.200v.1M11 17.500v-8m0 3c0-2 1.300-3 3-3s3 1 3 3v5"/><rect x="3" y="3" width="18" height="18" rx="3"/>',
  'facebook' => '<path d="M14 8h2.500V4.500H14a3.500 3.500 0 0 0-3.500 3.500v2H8v3.500h2.500V21H14v-7.500h2.500L17 10h-3V8.500c0-.3.200-.5.500-.5Z"/>',
];
$socials = array_filter(SOCIAL, fn($u) => $u !== '#' && $u !== '');
?>
<footer class="ftr">
  <div class="ftr__mark" aria-hidden="true">Cardinal</div>
  <div class="wrap ftr__top">
    <div>
      <a class="logo" href="<?= BASE ?>/" aria-label="<?= SITE_NAME ?>"><img src="<?= BASE ?>/build/img/logo-h.svg" width="290" height="73" alt="<?= SITE_NAME ?>" loading="lazy"></a>
      <p class="ftr__about">Diseño de interiores, arquitectura y remodelaciones para empresas en <?= CITY ?>. Del plano a la obra terminada, en un solo equipo.</p>
      <?php if ($socials): ?><div class="ftr__soc"><?php foreach ($socials as $k => $u): ?><a href="<?= e($u) ?>" rel="noopener" target="_blank" aria-label="<?= ucfirst($k) ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $soc_icons[$k] ?? '<circle cx="12" cy="12" r="8"/>' ?></svg></a><?php endforeach; ?></div><?php endif; ?>
    </div>
    <nav aria-label="Pie de página"><h3>Navegación</h3><div class="ftr__list"><a href="<?= BASE ?>/">Inicio</a><a href="<?= BASE ?>/servicios">Servicios</a><a href="<?= BASE ?>/proyectos">Proyectos</a><a href="<?= BASE ?>/nosotros">Nosotros</a><a href="<?= BASE ?>/contacto">Contacto</a></div></nav>
    <nav aria-label="Servicios"><h3>Servicios</h3><div class="ftr__list"><?php foreach (services_all() as $sv): ?><a href="<?= BASE ?>/servicios/<?= e($sv['slug']) ?>"><?= e($sv['title']) ?></a><?php endforeach; ?></div></nav>
    <div><h3>Contacto</h3><div class="ftr__list"><a href="tel:<?= e(preg_replace('/[^+\d]/', '', PHONE)) ?>"><?= e(PHONE) ?></a><a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a><span><?= e(ADDRESS) ?></span><span><?= e(HOURS) ?></span></div></div>
  </div>
  <div class="wrap ftr__copy"><p>© <?= date('Y') ?> <?= SITE_NAME ?>. Todos los derechos reservados.</p><p>Diseño de interiores y arquitectura en <?= CITY ?>, <?= e(COUNTRY === 'PE' ? 'Perú' : COUNTRY) ?></p></div>
</footer>
<a class="wa" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" aria-label="Escribir por WhatsApp"><svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.2c-.2.6-1.300 1.200-1.800 1.200-.5.100-1 .2-3.300-.7a11 11 0 0 1-4.600-4c-.4-.5-1.200-1.600-1.200-3s.7-2 1-2.300c.2-.3.500-.3.700-.3h.5c.2 0 .4 0 .6.500l.8 2c.1.200.1.300 0 .5l-.4.600c-.1.200-.3.300-.1.600.7 1.100 1.600 2 2.700 2.500.3.200.5.100.6-.1l.8-1c.2-.2.400-.2.600-.1l1.900.9c.3.1.5.200.5.300.1.200.1.700-.1 1.200Z"/></svg></a>
<script src="<?= asset('js/main.min.js') ?>" defer></script>
</body>
</html>
