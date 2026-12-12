# Cardinal Studio (PHP + MySQL + Gulp)

## Estructura
```
cardinalstudio/
├─ *.php, admin/, includes/, favicon/, uploads/   ← el sitio (PHP)
├─ src/                                           ← fuentes (aquí se edita)
│  ├─ scss/   → build/css
│  ├─ js/     → build/js
│  ├─ img/    → build/img (WebP responsive + manifest.json)
│  └─ fonts/  → build/fonts
├─ build/                                         ← generado por Gulp (no se edita a mano)
├─ gulpfile.js, package.json
└─ install.php                                    ← crea la base de datos (borrar al terminar)
```

## Primera vez (XAMPP)
1. Carpeta en `C:\xampp\htdocs\cardinalstudio`. Inicia Apache y MySQL en XAMPP.
2. Abre `http://localhost/cardinalstudio/install.php` (crea la BD y el usuario `admin` / `admin12345`).
3. Panel: `http://localhost/cardinalstudio/admin/login.php`.

## Gulp (solo si vas a cambiar CSS, JS o imágenes del diseño)
Requiere Node.js 18+. En la carpeta del proyecto:
```
npm install      # una sola vez
npm run dev      # compila todo a build/ y se queda vigilando cambios
npm run build    # compila todo a build/ una vez y termina
```
`build/` ya viene compilado: el sitio funciona aunque no ejecutes Gulp.

## Logo
Está en `src/img/`: `logo-h.svg` (horizontal; se usa en header, login, pie de página —en el pie se aclara por CSS— y datos estructurados) y `favicon-src.png` (solo la marca; de ahí salen los favicons).
Los logos (todo archivo `logo*` de `src/img`) se copian a `build/img` tal cual, sin convertir ni recomprimir. Ejecuta `npm run build` para actualizar `build/` y `favicon/`.

## Servicios, lightbox y WhatsApp
- Cada servicio tiene su página (`/servicios/<nombre>`) con pasarela de fotos y galería en mosaico.
  Panel › **Servicios**: editas textos y subes las fotos. (Si el panel avisa que falta la tabla, abre `install.php` una vez.)
- Lightbox en todo el sitio: cualquier imagen dentro de `<main>` se amplía al hacer clic, menos las que están
  dentro de un enlace (cards giratorias de proyectos, tarjetas de servicios). Código en `src/js/lightbox.js`.
- El formulario de contacto abre WhatsApp (número en `WHATSAPP` de `includes/config.php`) con el mensaje
  "Un cliente se ha puesto en contacto contigo:" y los datos del cliente.

## Visor 3D (modelos .glb)
Visor propio estilo SketchUp (WebGL2, sin librerías): `src/viewer/viewer3d.js` + `src/scss/viewer3d.scss` → `build/js/viewer3d.min.js` y `build/css/viewer3d.css`.
Solo se descarga cuando el cliente toca «Explorar en 3D». La unidad del modelo se define en `MODEL_UNIT` (`includes/config.php`; glTF estándar = `'m'`).
Atajos: O orbitar · P desplazar · Z zoom · W zoom ventana · M medir · S corte · F encuadrar · 0–5 vistas · Supr borrar medidas · Esc salir.

## Fotos de los proyectos (admin)
Se optimizan en el servidor, en el momento de subirlas (PHP/GD): corrige la rotación,
quita metadatos y genera WebP de 480/960/1600 px. Al guardar, el panel muestra el ahorro
(por ejemplo: "Fotos optimizadas: 6.2 MB → 180 KB"). Gulp no interviene aquí porque en
el hosting no hay Node.

## Respaldo
Base de datos (phpMyAdmin › Exportar) + carpeta `uploads/`.
