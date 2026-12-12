<?php
declare(strict_types=1);
/**
 * Procesa imágenes subidas: valida, corrige orientación EXIF, quita metadatos (GD recodifica),
 * y genera versiones responsive en WebP (480/960/1600 px). Una foto de 8 MB termina en ~60-250 KB.
 */
const UPLOAD_DIR = __DIR__ . '/../uploads';
const UP_WIDTHS = [480, 960, 1600];
const UP_MAX_W = 1600;
const UP_MAX_BYTES = 25 * 1024 * 1024;

function process_image(string $tmp, int $quality = 78): array {
  @ini_set('memory_limit', '512M');
  if (!extension_loaded('gd')) throw new RuntimeException('Falta la extensión GD de PHP. En XAMPP: Apache › Config › PHP (php.ini), cambia ";extension=gd" por "extension=gd" y reinicia Apache. En el hosting: cPanel › Select PHP Version › Extensions › gd.');
  $info = @getimagesize($tmp);
  if (!$info) throw new RuntimeException('El archivo no es una imagen válida.');
  [$w, $h, $type] = $info;
  if ($w * $h > 40_000_000) throw new RuntimeException('La imagen es demasiado grande (máx. 40 megapíxeles).');
  $src = match ($type) {
    IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
    IMAGETYPE_PNG  => @imagecreatefrompng($tmp),
    IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
    default => throw new RuntimeException('Formato no permitido. Usa JPG, PNG o WebP.'),
  };
  if (!$src) throw new RuntimeException('No se pudo leer la imagen.');
  if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
    $o = (int)(@exif_read_data($tmp)['Orientation'] ?? 1);
    $deg = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($deg && ($r = imagerotate($src, $deg, 0))) { $src = $r; [$w, $h] = [imagesx($src), imagesy($src)]; }
  }
  imagepalettetotruecolor($src); imagealphablending($src, false); imagesavealpha($src, true);

  $webp = function_exists('imagewebp'); $ext = $webp ? 'webp' : 'jpg';
  $targets = array_values(array_unique([...array_values(array_filter(UP_WIDTHS, fn($t) => $t < $w)), min($w, UP_MAX_W)]));
  $id = bin2hex(random_bytes(6));
  if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
  foreach ($targets as $tw) {
    $dst = $tw === $w ? $src : imagescale($src, $tw, -1, IMG_BICUBIC);
    if (!$dst) throw new RuntimeException('Error al redimensionar.');
    $file = UPLOAD_DIR . "/$id-$tw.$ext";
    if ($webp) { imagealphablending($dst, false); imagesavealpha($dst, true); $ok = imagewebp($dst, $file, $quality); }
    else { $bg = imagecreatetruecolor(imagesx($dst), imagesy($dst)); imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255)); imagecopy($bg, $dst, 0, 0, 0, 0, imagesx($dst), imagesy($dst)); $ok = imagejpeg($bg, $file, 82); }
    if (!$ok) throw new RuntimeException('No se pudo guardar la imagen (revisa permisos de /uploads).');
    @chmod($file, 0644);
  }
  return ['id' => $id, 'ext' => $ext, 'sizes' => $targets, 'w' => end($targets), 'h' => (int)round($h * end($targets) / $w)];
}

/** Peso (bytes) de la versión más grande generada: la que ve un escritorio. */
function image_bytes(array $r): int {
  $f = UPLOAD_DIR . '/' . $r['id'] . '-' . end($r['sizes']) . '.' . $r['ext'];
  return is_file($f) ? (int)filesize($f) : 0;
}
function fmt_bytes(int $b): string { return $b >= 1048576 ? number_format($b / 1048576, 1) . ' MB' : max(1, (int)round($b / 1024)) . ' KB'; }

function delete_image(?array $r): void {
  if (!$r || empty($r['id']) || !preg_match('/^[a-f0-9]{12}$/', $r['id'])) return;
  foreach (glob(UPLOAD_DIR . '/' . $r['id'] . '-*') ?: [] as $f) @unlink($f);
}

/** Normaliza $_FILES['x'] (simple o múltiple) a una lista de archivos válidos. */
function uploaded_files(string $key): array {
  if (empty($_FILES[$key])) return [];
  $f = $_FILES[$key]; $out = [];
  $names = (array)$f['name'];
  foreach ($names as $i => $n) {
    $err = is_array($f['error']) ? $f['error'][$i] : $f['error'];
    if ($err === UPLOAD_ERR_NO_FILE) continue;
    $out[] = ['name' => $n, 'tmp' => is_array($f['tmp_name']) ? $f['tmp_name'][$i] : $f['tmp_name'], 'error' => $err, 'size' => is_array($f['size']) ? $f['size'][$i] : $f['size']];
  }
  return $out;
}

function upload_error(int $code): string {
  return match ($code) {
    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'el archivo supera el límite de subida del servidor (upload_max_filesize). Súbelo más liviano o aumenta el límite en cPanel › Select PHP Version › Options.',
    UPLOAD_ERR_PARTIAL => 'la subida se interrumpió, inténtalo de nuevo.',
    UPLOAD_ERR_OK => 'el archivo pesa más de 25 MB.',
    default => 'no se pudo subir el archivo (código ' . $code . ').',
  };
}

/* ---------- Modelos 3D (.glb), panoramas 360° y planos exportados desde SketchUp ---------- */
const MODEL_MAX_BYTES = 80 * 1024 * 1024;
const PANO_MAX_W = 6000;
const SHOW_MAX = 12;
const SHOW_KINDS = ['model' => 'Modelo 3D', 'pano' => 'Vista 360°', 'plan' => 'Plano / render'];

/** Guarda un .glb (valida extensión y cabecera "glTF"). Devuelve el nombre de archivo guardado dentro de /uploads. */
function save_model(string $tmp, string $origName, int $size): string {
  if (strtolower(pathinfo($origName, PATHINFO_EXTENSION)) !== 'glb') throw new RuntimeException('«' . $origName . '»: solo se aceptan archivos .glb. En SketchUp: Archivo › Exportar › Modelo 3D › glTF (.glb).');
  if ($size > MODEL_MAX_BYTES) throw new RuntimeException('«' . $origName . '»: pesa ' . fmt_bytes($size) . ' y el máximo es ' . fmt_bytes(MODEL_MAX_BYTES) . '. Reduce texturas o comprímelo en gltf.report.');
  $fh = @fopen($tmp, 'rb'); $magic = $fh ? fread($fh, 4) : ''; if ($fh) fclose($fh);
  if ($magic !== 'glTF') throw new RuntimeException('«' . $origName . '» no es un archivo GLB válido (exporta en formato glTF binario .glb, no .gltf ni .skp).');
  if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
  $name = bin2hex(random_bytes(6)) . '-model.glb';
  if (!@move_uploaded_file($tmp, UPLOAD_DIR . '/' . $name) && !@copy($tmp, UPLOAD_DIR . '/' . $name)) throw new RuntimeException('No se pudo guardar el modelo (revisa permisos de /uploads).');
  @chmod(UPLOAD_DIR . '/' . $name, 0644);
  return $name;
}

/** Vista previa del modelo 3D generada en el navegador (data URL JPG/PNG/WebP) → miniaturas WebP 480/960/1600. Devuelve null si el dato no es válido. */
function poster_from_dataurl(string $data): ?array {
  $pos = strpos($data, ',');
  if ($pos === false || strlen($data) > 8 * 1024 * 1024) return null;
  if (!in_array(substr($data, 0, $pos), ['data:image/jpeg;base64', 'data:image/png;base64', 'data:image/webp;base64'], true)) return null;
  $bin = base64_decode(substr($data, $pos + 1), true);
  if ($bin === false || $bin === '') return null;
  $tmp = tempnam(sys_get_temp_dir(), 'pv');
  if ($tmp === false) return null;
  try {
    file_put_contents($tmp, $bin);
    $info = @getimagesize($tmp);
    if (!$info || $info[0] < 200 || $info[1] < 120) return null;
    return process_image($tmp);
  } catch (Throwable $e) { return null; }
  finally { @unlink($tmp); }
}

/** Panorama equirectangular (2:1): miniaturas normales + una versión grande (hasta 6000 px) para el visor 360°. */
function process_pano(string $tmp): array {
  $info = @getimagesize($tmp);
  if (!$info) throw new RuntimeException('El archivo no es una imagen válida.');
  [$w, $h, $type] = $info;
  if ($w < 2 * $h * 0.9 || $w > 2 * $h * 1.1) throw new RuntimeException('Un panorama 360° debe ser equirectangular (proporción 2:1, por ejemplo 6000×3000 px). Esa imagen mide ' . $w . '×' . $h . '.');
  $r = process_image($tmp);   // genera miniaturas 480/960/1600
  try {
    @ini_set('memory_limit', '768M');
    $src = match ($type) { IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp), IMAGETYPE_PNG => @imagecreatefrompng($tmp), IMAGETYPE_WEBP => @imagecreatefromwebp($tmp), default => false };
    if (!$src) throw new RuntimeException('No se pudo leer el panorama.');
    $big = $w > PANO_MAX_W ? imagescale($src, PANO_MAX_W, -1, IMG_BICUBIC) : $src;
    $ext = function_exists('imagewebp') ? 'webp' : 'jpg'; $file = UPLOAD_DIR . '/' . $r['id'] . '-pano.' . $ext;
    $ok = $ext === 'webp' ? imagewebp($big, $file, 82) : imagejpeg($big, $file, 84);
    if (!$ok) throw new RuntimeException('No se pudo guardar el panorama.');
    @chmod($file, 0644);
  } catch (Throwable $ex) { delete_image($r); throw $ex instanceof RuntimeException ? $ex : new RuntimeException($ex->getMessage()); }
  $r['pano'] = $r['id'] . '-pano.' . $ext;
  return $r;
}

/** Borra todos los archivos de un elemento (modelo, miniaturas, panorama). */
function delete_show_item(?array $it): void {
  if (!$it) return;
  if (!empty($it['file']) && preg_match('/^[a-f0-9]{12}-model\.glb$/', $it['file'])) @unlink(UPLOAD_DIR . '/' . $it['file']);
  if (!empty($it['img'])) delete_image($it['img']);
}
