import fs from 'fs'
import { glob } from 'glob'
import path from 'path'
import sharp from 'sharp'
import { src, dest, watch, series, parallel } from 'gulp'
import * as dartSass from 'sass'
import gulpSass from 'gulp-sass'
import concat from 'gulp-concat'
import terser from 'gulp-terser'

const sass = gulpSass(dartSass)

const BUILD = 'build'                 // aquí queda TODO lo compilado y minificado
const WIDTHS = [480, 960, 1600]       // tamaños responsive que se generan por imagen

const paths = {
    scss: 'src/scss/**/*.scss',
    js: 'src/js/*.js',
    adminJs: 'src/js/admin/*.js',
    viewerJs: 'src/viewer/*.js',
    fonts: 'src/fonts/*.woff2',
    img: 'src/img/*.{jpg,jpeg,png,webp}',
    svg: 'src/img/*.svg'
}

// ==========================
// LIMPIAR build/ (nunca toca uploads/: ahí viven las fotos del admin)
// ==========================
export function limpiar(done) {
    fs.rmSync(BUILD, { recursive: true, force: true })
    done()
}

// ==========================
// CSS  (Sass → CSS minificado)  →  build/css/app.css y admin.css
// ==========================
export function css() {
    return src(['src/scss/app.scss', 'src/scss/admin/admin.scss', 'src/scss/viewer3d.scss'])
        .pipe(sass({ style: 'compressed', quietDeps: true }).on('error', sass.logError))
        .pipe(dest(`${BUILD}/css`))
}

// ==========================
// JS  (une y minifica)  →  build/js/main.min.js y admin.min.js
// ==========================
export function js() {
    return src(paths.js)
        .pipe(concat('main.min.js'))
        .pipe(terser())
        .pipe(dest(`${BUILD}/js`))
}

// Visor 3D (solo se descarga al tocar «Explorar en 3D») →  build/js/viewer3d.min.js
export function viewerJs() {
    return src(paths.viewerJs)
        .pipe(concat('viewer3d.min.js'))
        .pipe(terser())
        .pipe(dest(`${BUILD}/js`))
}

export function adminJs() {
    return src(paths.adminJs)
        .pipe(concat('admin.min.js'))
        .pipe(terser())
        .pipe(dest(`${BUILD}/js`))
}

// ==========================
// FUENTES  →  build/fonts
// ==========================
export function vendor() {
    return src('src/vendor/*', { encoding: false }).pipe(dest(`${BUILD}/vendor`))
}

export function fonts() {
    return src(paths.fonts, { encoding: false }).pipe(dest(`${BUILD}/fonts`))
}

// ==========================
// IMÁGENES DEL DISEÑO  →  build/img
// WebP en varios tamaños + manifest.json (PHP lo usa para armar el srcset).
// Los logos (archivos que empiezan con "logo") NO se procesan: se copian tal cual a build/img.
// ==========================
export async function imagenes() {
    const out = `${BUILD}/img`
    fs.mkdirSync(out, { recursive: true })
    const manifest = {}

    for (const file of (await glob(paths.img)).sort()) {
        const name = path.basename(file, path.extname(file))
        if (name === 'favicon-src') continue                 // lo usa la tarea favicons

        const meta = await sharp(file).metadata()

        // Logo: se copia idéntico (sin convertir, sin recomprimir, sin versiones nuevas)
        if (name.startsWith('logo')) {
            fs.copyFileSync(file, `${out}/${path.basename(file)}`)
            manifest[name] = { w: meta.width, h: meta.height, sizes: [] }
            continue
        }

        const sizes = [...new Set([...WIDTHS.filter(w => w < meta.width), Math.min(meta.width, WIDTHS.at(-1))])]
        for (const w of sizes) {
            await sharp(file).rotate().resize({ width: w }).webp({ quality: 78, effort: 5 }).toFile(`${out}/${name}-${w}.webp`)
        }
        const last = sizes.at(-1)
        manifest[name] = { w: last, h: Math.round(meta.height * last / meta.width), sizes }
    }

    // SVG (logos): se copian tal cual
    for (const f of await glob(paths.svg)) fs.copyFileSync(f, `${out}/${path.basename(f)}`)

    fs.writeFileSync(`${out}/manifest.json`, JSON.stringify(manifest))
}

// ==========================
// FAVICONS  →  favicon/  (desde src/img/favicon-src.png)
// ==========================
export async function favicons() {
    const origen = 'src/img/favicon-src.png'
    if (!fs.existsSync(origen)) return
    fs.mkdirSync('favicon', { recursive: true })

    for (const [nombre, size] of [['favicon-32.png', 32], ['apple-touch-icon.png', 180], ['icon-192.png', 192], ['icon-512.png', 512]]) {
        const apple = nombre.startsWith('apple')
        let img = sharp(origen).resize(size, size, { fit: 'contain', background: apple ? '#f3ede4' : { r: 0, g: 0, b: 0, alpha: 0 } })
        if (apple) img = img.flatten({ background: '#f3ede4' })
        await img.png().toFile(`favicon/${nombre}`)
    }
}

// ==========================
// BUILD (todo de una vez)  y  DEV (build + vigilar cambios)
// ==========================
export const build = series(limpiar, parallel(css, js, viewerJs, adminJs, fonts, vendor, imagenes, favicons))

function vigilar() {
    watch(paths.scss, css)
    watch([paths.js, paths.adminJs, paths.viewerJs], parallel(js, adminJs, viewerJs))
    watch(paths.fonts, fonts)
    watch([paths.img, paths.svg], series(imagenes, favicons))
}

export const dev = series(build, vigilar)
export default dev
