<?php
/**
 * Configuración central de Cardinal Studio.
 * Edita SOLO este archivo para cambiar datos de contacto, textos y servicios.
 */
date_default_timezone_set('America/Lima');

/* ---------- Base de datos MySQL (XAMPP por defecto: root sin contraseña) ---------- */
/* Valores por defecto = XAMPP local. En Render se sobreescriben con variables de entorno. */
function _env(string $k, $d) { $v = getenv($k); return ($v === false || $v === '') ? $d : $v; }
define('DB_HOST',  _env('DB_HOST', '127.0.0.1'));
define('DB_PORT',  (int) _env('DB_PORT', 3307));
define('DB_NAME',  _env('DB_NAME', 'cardinalstudio'));
define('DB_USER',  _env('DB_USER', 'root'));
define('DB_PASS',  _env('DB_PASS', ''));
define('DB_SSL',   filter_var(_env('DB_SSL', '0'), FILTER_VALIDATE_BOOLEAN));   // true en TiDB / Aiven
define('DB_DEBUG', filter_var(_env('DB_DEBUG', '1'), FILTER_VALIDATE_BOOLEAN)); // pon DB_DEBUG=0 al publicar

/** Opciones PDO (incluye SSL cuando DB_SSL=1). */
function db_options(): array {
  $o = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
  if (DB_SSL) $o[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
  return $o;
}

const SITE_NAME   = 'Cardinal Studio';
const SITE_TAG    = 'Arquitectura · Diseño interior · Ejecución';
const SITE_URL    = ''; // vacío = se detecta solo. Ej: 'https://www.cardinalstudio.com'
const CONTACT_EMAIL = 'contacto@tudominio.com';   // ← donde llegan los formularios
const PHONE       = '+51 970 503 691';
const WHATSAPP    = '51970503691';                // solo números, con código de país
const CITY        = 'Lima';

/* ---------- Chat de WhatsApp (botón flotante) ---------- */
const WA_CHAT     = true;                        // false = vuelve a un botón simple que abre WhatsApp, sin chat
<<<<<<< HEAD
const WA_TEASER   = '¿Hablamos de tu proyecto?'; // globo que aparece una vez por visita (pon '' para quitarlo)
=======
const WA_TEASERS  = ['Chat en línea', 'Asesoría gratis', 'Cotiza tu proyecto', '¿Remodelamos tu espacio?', 'Escríbenos por WhatsApp']; // mensajes que aparecen y desaparecen junto al botón (array vacío [] = sin mensajes)
>>>>>>> 5257fc3 (Chat WhatsApp: tarjeta compacta y mensajes emergentes)
const WA_SPACES   = ['Oficina', 'Local comercial', 'Restaurante u hotel', 'Vivienda', 'Otro']; // opciones de "tipo de espacio"

const MODEL_UNIT  = 'm';                         // unidad de los .glb para el visor 3D y la herramienta Medir: 'm' (estándar glTF), 'cm' o 'mm'
const REGION      = 'Lima';
const COUNTRY     = 'PE';
const ADDRESS     = 'Lima, Perú';
const SOCIAL      = ['instagram' => '#', 'linkedin' => '#', 'facebook' => '#'];
const HOURS       = 'Lun–Vie 9:00–18:00';
const HOURS_OPEN  = '09:00';   // para Google (datos estructurados): mantenlo igual que HOURS
const HOURS_CLOSE = '18:00';
const HOURS_DAYS  = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

const SERVICES = [
  ['slug' => 'diseno-interiores', 'n' => '01', 'img' => 'servicio-1', 'title' => 'Diseño de interiores comerciales y corporativos',
   'short' => 'Oficinas, showrooms y locales con identidad.',
   'text' => 'Diseñamos ambientes funcionales y estéticos pensados para el día a día de tu empresa: distribución, mobiliario, iluminación, acabados y decoración.',
   'items' => ['Oficinas y coworkings', 'Retail y showrooms', 'Restaurantes y hoteles', 'Mobiliario y decoración']],
  ['slug' => 'planos-arquitectura', 'n' => '02', 'img' => 'servicio-2', 'title' => 'Planos y arquitectura',
   'short' => 'Proyectos técnicos listos para construir.',
   'text' => 'Levantamientos, planos de distribución, detalles constructivos y expedientes técnicos para que tu obra avance con precisión y sin sorpresas.',
   'items' => ['Levantamiento y planos', 'Propuestas 3D', 'Expediente técnico', 'Licencias y permisos']],
  ['slug' => 'branding-espacial', 'n' => '03', 'img' => 'servicio-3', 'title' => 'Branding espacial e identidad de marca',
   'short' => 'Tu marca, hecha espacio.',
   'text' => 'Trasladamos la línea gráfica de tu marca al espacio físico: colores, materiales, señalética y experiencias que tus clientes recuerdan.',
   'items' => ['Línea de marca', 'Señalética', 'Fachadas y recepciones', 'Experiencia de cliente']],
  ['slug' => 'construccion-remodelacion', 'n' => '04', 'img' => 'servicio-4', 'title' => 'Construcción y remodelación',
   'short' => 'Drywall, madera y material noble.',
   'text' => 'Ejecutamos la obra con equipo propio: tabiquería y cielos en drywall, carpintería en madera y construcción en material noble, con supervisión permanente.',
   'items' => ['Drywall y cielos rasos', 'Carpintería en madera', 'Material noble', 'Supervisión de obra']],
];

const PROCESS = [
  ['01', 'Diagnóstico y concepto', 'Escuchamos tu necesidad, medimos el espacio y definimos el concepto.', 'proceso-1'],
  ['02', 'Diseño y planificación', 'Planos, 3D, materiales y presupuesto claros antes de empezar.', 'proceso-2'],
  ['03', 'Ejecución y supervisión', 'Obra con equipo especializado y control de calidad semanal.', 'proceso-3'],
  ['04', 'Entrega y acabados', 'Revisión final detalle a detalle y entrega lista para operar.', 'proceso-4'],
];

const WHY = [
  ['Enfoque integral', 'Diseño + arquitectura + ejecución en un solo equipo.'],
  ['Materiales de calidad', 'Durabilidad y estética en cada acabado.'],
  ['Equipo especializado', 'Arquitectos, diseñadores y técnicos.'],
  ['Compromiso en cada detalle', 'Acabados que marcan la diferencia.'],
];

const CATEGORIES = ['Oficinas corporativas', 'Retail y showrooms', 'Restaurantes y hoteles', 'Remodelación', 'Branding espacial', 'Residencial'];

/* Distritos donde trabajan (SEO local). Edítalos libremente: se muestran en la portada y se envían a Google como zona de servicio. */
const DISTRICTS = ['Miraflores', 'San Isidro', 'Santiago de Surco', 'San Borja', 'La Molina', 'Barranco', 'Surquillo', 'Magdalena del Mar', 'Jesús María', 'Lince', 'San Miguel', 'Pueblo Libre', 'Chorrillos', 'Cercado de Lima'];

/* Preguntas frecuentes de la portada (también se envían a Google como FAQPage). Solo texto, sin HTML. */
const FAQ = [
  ['¿Qué incluye el diseño de interiores para empresas?', 'Distribución de los ambientes, mobiliario, iluminación, acabados y decoración, pensados para el día a día de tu oficina, local comercial, restaurante u hotel.'],
  ['¿Hacen solo el diseño o también la obra?', 'Ambas cosas. Diseñamos y ejecutamos con equipo propio: tabiquería y cielos en drywall, carpintería en madera y construcción en material noble, con supervisión permanente.'],
  ['¿En qué zonas de Lima trabajan?', 'Atendemos proyectos en toda Lima Metropolitana, entre ellos Miraflores, San Isidro, Santiago de Surco, San Borja, La Molina, Barranco y Surquillo. Si tu local está en otro distrito, escríbenos.'],
  ['¿Cómo pido una propuesta o cotización?', 'Desde el formulario de contacto o por WhatsApp. Te preparamos una propuesta personalizada y, antes de empezar, planos, 3D, materiales y presupuesto claros.'],
  ['¿Gestionan licencias y permisos de obra?', 'Sí. Dentro del servicio de planos y arquitectura incluimos levantamiento, expediente técnico, licencias y permisos.'],
  ['¿Puedo ver proyectos que ya hicieron?', 'Sí, en la sección Proyectos encontrarás oficinas, locales y espacios comerciales con su categoría, ubicación y fotos.'],
];
