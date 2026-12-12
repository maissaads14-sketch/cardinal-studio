<?php
require_once __DIR__ . '/includes/lib.php';
start_session();
$current = 'contacto';
$errors = [];
$v = ['nombre' => '', 'email' => '', 'telefono' => '', 'servicio' => (string)($_GET['servicio'] ?? ''), 'mensaje' => ''];
if (!empty($_GET['proyecto'])) $v['mensaje'] = 'Me interesa un proyecto como: ' . preg_replace('/[^a-z0-9\- ]/i', '', (string)$_GET['proyecto']) . '.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
  $clean = fn(string $x, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', $x)), 0, $max);
  $v['nombre'] = $clean($v['nombre'], 80); $v['email'] = $clean($v['email'], 120); $v['telefono'] = $clean($v['telefono'], 30);
  $v['servicio'] = preg_replace('/[^a-z0-9\-]/', '', strtolower($v['servicio']));
  $v['mensaje'] = mb_substr(trim(preg_replace("/\r\n?/", "\n", $v['mensaje'])), 0, 800);
  $tooFast = (time() - (int)($_POST['t'] ?? 0)) < 3;
  if (!csrf_ok()) $errors[] = 'La sesión expiró, intenta nuevamente.';
  elseif (!empty($_POST['web']) || $tooFast) $errors[] = 'No pudimos validar el envío. Inténtalo de nuevo.';
  else {
    if (mb_strlen($v['nombre']) < 2) $errors[] = 'Ingresa tu nombre.';
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'El correo no parece válido.';
    if ($v['email'] === '' && $v['telefono'] === '') $errors[] = 'Déjanos un teléfono o un correo para responderte.';
    if (mb_strlen($v['mensaje']) < 10) $errors[] = 'Cuéntanos un poco más de tu proyecto.';
  }
  if (!$errors) {
    $svc = $v['servicio'] !== '' ? (service_by_slug($v['servicio'])['title'] ?? '') : '';
    $lines = ['Un cliente se ha puesto en contacto contigo:', '', 'Nombre: ' . $v['nombre']];
    if ($v['telefono'] !== '') $lines[] = 'Teléfono: ' . $v['telefono'];
    if ($v['email'] !== '') $lines[] = 'Correo: ' . $v['email'];
    if ($svc !== '') $lines[] = 'Servicio de interés: ' . $svc;
    $lines[] = ''; $lines[] = 'Mensaje: ' . $v['mensaje'];
    header('Location: ' . wa_link(implode("\n", $lines)), true, 303); exit;   // abre WhatsApp con el mensaje listo
  }
}
$meta = ['title' => 'Contacto y cotizaciones en ' . CITY . ' | ' . SITE_NAME, 'desc' => 'Solicita una propuesta personalizada de diseño interior, arquitectura o remodelación. Escríbenos por formulario, correo o WhatsApp.', 'path' => '/contacto', 'schema' => [['@context' => 'https://schema.org', '@type' => 'ContactPage', 'name' => 'Contacto', 'url' => abs_url('/contacto'), 'about' => ['@id' => abs_url('/#org')]]]];
include __DIR__ . '/includes/header.php';
?>
<section class="phero"><div class="wrap"><p class="eyebrow">Contacto</p><h1>Hablemos de tu proyecto</h1><p class="lead">Cuéntanos qué necesitas y te enviaremos una propuesta personalizada.</p></div></section>
<section class="sec sec--cream"><div class="wrap cgrid">
  <form class="form reveal" id="form" method="post" action="<?= BASE ?>/contacto#form" novalidate>
    <?php if ($errors): ?><div class="alert alert--err" role="alert"><?php foreach ($errors as $er): ?><p><?= e($er) ?></p><?php endforeach; ?></div><?php endif; ?>
    <?= csrf_field() ?><input type="hidden" name="t" value="<?= time() ?>">
    <div class="hp" aria-hidden="true"><label>No llenar <input name="web" tabindex="-1" autocomplete="off"></label></div>
    <label>Nombre<input name="nombre" required autocomplete="name" value="<?= e($v['nombre']) ?>"></label>
    <div class="row2"><label>Correo<input type="email" name="email" autocomplete="email" value="<?= e($v['email']) ?>"></label><label>Teléfono<input type="tel" name="telefono" autocomplete="tel" value="<?= e($v['telefono']) ?>"></label></div>
    <label>Servicio de interés<select name="servicio"><option value="">Selecciona…</option><?php foreach (services_all() as $s): ?><option value="<?= $s['slug'] ?>" <?= $v['servicio'] === $s['slug'] ? 'selected' : '' ?>><?= e($s['title']) ?></option><?php endforeach; ?></select></label>
    <label>Cuéntanos de tu proyecto<textarea name="mensaje" rows="5" required><?= e($v['mensaje']) ?></textarea></label>
    <button class="btn btn--solid" type="submit">Enviar por WhatsApp <i class="arr"></i></button>
    <p class="form__note">Se abrirá WhatsApp con tu mensaje listo para enviar. Indica un teléfono o un correo.</p>
  </form>
  <aside class="cinfo reveal"><h2>Datos de contacto</h2>
    <ul><li><strong>WhatsApp</strong><a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><?= e(PHONE) ?></a></li><li><strong>Correo</strong><a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a></li><li><strong>Ubicación</strong><?= e(ADDRESS) ?></li><li><strong>Horario</strong><?= e(HOURS) ?></li></ul>
    <a class="btn btn--ghost-d" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener">WhatsApp Online <i class="arr"></i></a></aside>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
