<?php
/**
 * Chat de WhatsApp (botón flotante + asistente guiado).
 * Se incluye desde includes/footer.php. Textos y opciones: includes/config.php (WA_*) y src/js/whatsapp.js (guion).
 * Variable opcional: $wa_service = nombre del servicio que el visitante está viendo (lo usa servicio.php).
 * Sin JavaScript el botón sigue siendo un enlace normal a WhatsApp.
 */
$wa_service = isset($wa_service) ? (string)$wa_service : '';
$wa_cfg = [
  'phone'    => WHATSAPP,
  'brand'    => SITE_NAME,
  'city'     => CITY,
  'hours'    => HOURS,
  'days'     => HOURS_DAYS,
  'open'     => HOURS_OPEN,
  'close'    => HOURS_CLOSE,
  'tz'       => date_default_timezone_get(),
  'address'  => ADDRESS,
  'tel'      => PHONE,
  'service'  => $wa_service,
  'services' => array_values(array_map(fn($s) => $s['title'], services_all())),
  'spaces'   => WA_SPACES,
  'districts' => DISTRICTS,
<<<<<<< HEAD
  'teaser'   => WA_TEASER,
=======
  'teasers'  => WA_TEASERS,
>>>>>>> 5257fc3 (Chat WhatsApp: tarjeta compacta y mensajes emergentes)
];
$wa_ico = '<path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.2c-.2.6-1.300 1.200-1.800 1.200-.5.100-1 .2-3.300-.7a11 11 0 0 1-4.600-4c-.4-.5-1.200-1.600-1.200-3s.7-2 1-2.300c.2-.3.500-.3.700-.3h.5c.2 0 .4 0 .6.500l.8 2c.1.200.1.300 0 .5l-.4.600c-.1.200-.3.300-.1.600.7 1.100 1.600 2 2.700 2.500.3.200.5.100.6-.1l.8-1c.2-.2.400-.2.600-.1l1.900.9c.3.1.5.200.5.300.1.200.1.700-.1 1.200Z"/>';
?>
<div class="wc<?= WA_CHAT ? '' : ' wc--simple' ?>" id="wa-chat">
<?php if (WA_CHAT): ?>
  <section class="wc__panel" id="wa-panel" role="dialog" aria-modal="false" aria-labelledby="wa-title" tabindex="-1">
    <header class="wc__head">
      <span class="wc__av"><img src="<?= BASE ?>/favicon/icon-192.png" width="44" height="44" alt="" loading="lazy"><i class="wc__dot" data-wc-dot></i></span>
      <div class="wc__who">
        <p class="wc__name" id="wa-title"><?= e(SITE_NAME) ?></p>
        <p class="wc__status" data-wc-status><?= e(HOURS) ?></p>
      </div>
      <button class="wc__ib" type="button" data-wc-reset aria-label="Reiniciar la conversación" title="Reiniciar">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.600-5.900"/><path d="M4 4v4.500h4.500"/></svg>
      </button>
      <button class="wc__ib" type="button" data-wc-close aria-label="Cerrar el chat" title="Cerrar">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
      </button>
    </header>

    <div class="wc__log" data-wc-log role="log" aria-live="polite" aria-relevant="additions" aria-label="Conversación" tabindex="0"></div>
    <div class="wc__ask" data-wc-ask role="group" aria-label="Respuestas"></div>

    <form class="wc__form" data-wc-form action="#" hidden novalidate>
      <label class="sr" for="wa-in" data-wc-label>Tu respuesta</label>
      <input class="wc__in" id="wa-in" name="msg" type="text" autocomplete="off" enterkeyhint="send" maxlength="160" data-wc-input>
      <button class="wc__send" type="submit" aria-label="Enviar"><i class="arr"></i></button>
    </form>
  </section>

<<<<<<< HEAD
  <?php if (WA_TEASER !== ''): ?>
  <div class="wc__tease" data-wc-tease hidden>
    <button class="wc__tease-b" type="button" data-wc-open><?= e(WA_TEASER) ?></button>
=======
  <?php if (WA_TEASERS): ?>
  <div class="wc__tease" data-wc-tease hidden>
    <button class="wc__tease-b" type="button" data-wc-open data-wc-tease-b></button>
>>>>>>> 5257fc3 (Chat WhatsApp: tarjeta compacta y mensajes emergentes)
    <button class="wc__tease-x" type="button" data-wc-tease-x aria-label="Cerrar aviso"><svg viewBox="0 0 12 12" width="10" height="10" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="m2 2 8 8M10 2 2 10"/></svg></button>
  </div>
  <?php endif; ?>
<?php endif; ?>

  <a class="wc__fab" href="<?= e(wa_link($wa_service !== '' ? 'Hola ' . SITE_NAME . ', me interesa: ' . $wa_service : 'Hola ' . SITE_NAME . ', quiero cotizar un proyecto.')) ?>" target="_blank" rel="noopener" data-wc-fab aria-label="<?= WA_CHAT ? 'Abrir el chat de WhatsApp' : 'Escribir por WhatsApp' ?>"<?= WA_CHAT ? ' aria-controls="wa-panel" aria-expanded="false"' : '' ?>>
    <svg class="wc__i-wa" viewBox="0 0 24 24" width="28" height="28" fill="currentColor" aria-hidden="true"><?= $wa_ico ?></svg>
    <svg class="wc__i-x" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    <i class="wc__dot wc__dot--fab" data-wc-dot aria-hidden="true"></i>
  </a>
</div>
<?php if (WA_CHAT): ?><script type="application/json" id="wa-cfg"><?= json_encode($wa_cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><?php endif; ?>
