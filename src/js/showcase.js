;(() => {
  /* Modelos 3D (.glb → visor propio en viewer3d.js), vistas 360° y planos. Las librerías pesadas solo se descargan cuando el cliente toca "Explorar". */
  const cards = [...document.querySelectorAll('.show__card')]
  if (!cards.length) return
  const sec = document.querySelector('.show')
  const loaded = {}
  const loadJS = (url, module) => (loaded[url] ??= new Promise((ok, fail) => { const s = document.createElement('script'); if (module) s.type = 'module'; s.src = url; s.onload = ok; s.onerror = fail; document.head.append(s) }))
  const loadCSS = url => (loaded[url] ??= new Promise(ok => { const l = document.createElement('link'); l.rel = 'stylesheet'; l.href = url; l.onload = ok; l.onerror = ok; document.head.append(l) }))
  const ico = d => `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`
  const live = new WeakMap()

  const tools = (card, box, withFs) => {
    const t = document.createElement('div'); t.className = 'show__tools'
    if (withFs && box.requestFullscreen) {
      const fs = document.createElement('button'); fs.type = 'button'; fs.className = 'show__tool'; fs.setAttribute('aria-label', 'Pantalla completa'); fs.innerHTML = ico('<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>')
      fs.onclick = () => (document.fullscreenElement ? document.exitFullscreen() : box.requestFullscreen())
      t.append(fs)
    }
    const x = document.createElement('button'); x.type = 'button'; x.className = 'show__tool'; x.setAttribute('aria-label', 'Cerrar visor'); x.innerHTML = ico('<path d="M6 6l12 12M18 6 6 18"/>')
    x.onclick = () => stop(card); t.append(x); return t
  }
  const hint = txt => { const h = document.createElement('p'); h.className = 'show__hint'; h.textContent = txt; return h }
  const fail = (box, msg) => { box.innerHTML = `<p class="show__msg">${msg}</p>` }

  const start = async card => {
    if (card.classList.contains('is-live')) return
    const kind = card.dataset.show, src = card.dataset.src, box = card.querySelector('[data-live]'), btn = card.querySelector('[data-go]')
    if (kind === 'plan') { window.csZoom?.(src, card.dataset.title, btn); return }
    const label = btn.innerHTML; btn.disabled = true; btn.textContent = 'Cargando…'
    box.hidden = false; box.innerHTML = ''; card.classList.add('is-live')
    try {
      if (kind === 'model') {
        await Promise.all([loadCSS(sec.dataset.v3dcss), loadJS(sec.dataset.v3d)])   // el visor 3D (≈40 KB) solo se descarga al tocar «Explorar»
        card.classList.remove('is-live'); box.hidden = true
        window.CSViewer.open({ src, title: card.dataset.name || card.dataset.title, poster: card.dataset.poster, bytes: +card.dataset.bytes || 0, unit: sec.dataset.unit || 'm', opener: btn })
      } else {
        await Promise.all([loadCSS(sec.dataset.pncss), loadJS(sec.dataset.pn)])
        const div = document.createElement('div'); div.style.cssText = 'width:100%;height:100%'; box.append(div, tools(card, box, false), hint('Arrastra para mirar alrededor'))
        const v = pannellum.viewer(div, { type: 'equirectangular', panorama: src, autoLoad: true, autoRotate: -2, autoRotateInactivityDelay: 4000, showZoomCtrl: true, showFullscreenCtrl: true, mouseZoom: false, hfov: 105, minHfov: 50, maxHfov: 120, compass: false, strings: { loadingLabel: 'Cargando…', loadButtonLabel: 'Cargar', genericWebGLError: 'Tu navegador no admite vista 360°.', webglError: 'Tu navegador no admite vista 360°.', fileAccessError: 'No se pudo cargar el panorama.', malformedURLError: 'No se pudo cargar el panorama.' } })
        v.on('error', m => fail(box, 'No se pudo cargar la vista 360°. ' + (m || '')))
        live.set(card, v)
      }
    } catch (err) { fail(box, 'No se pudo cargar el visor. Revisa tu conexión e inténtalo de nuevo.') }
    btn.disabled = false; btn.innerHTML = label
  }
  const stop = card => {
    const box = card.querySelector('[data-live]'); if (!box) return
    try { live.get(card)?.destroy() } catch (e) {} live.delete(card)
    if (document.fullscreenElement === box) document.exitFullscreen?.()
    box.innerHTML = ''; box.hidden = true; card.classList.remove('is-live')
    card.querySelector('[data-go]')?.focus({ preventScroll: true })
  }

  cards.forEach(c => c.querySelector('[data-go]').addEventListener('click', () => {
    const slide = c.closest('.flow__slide'); if (slide && !slide.classList.contains('is-active')) return   // en el carrusel, primero se centra la tarjeta
    start(c)
  }))
  cards.forEach(c => c.querySelector('.show__media')?.addEventListener('click', () => { const s = c.closest('.flow__slide'); if (!s || s.classList.contains('is-active')) start(c) }))
  document.querySelectorAll('.flow--show').forEach(f => f.addEventListener('flow:change', () => f.querySelectorAll('.show__card.is-live').forEach(c => { if (!c.closest('.flow__slide').classList.contains('is-active')) stop(c) })))
  document.addEventListener('keydown', e => { if (e.key === 'Escape') cards.forEach(c => c.classList.contains('is-live') && !document.fullscreenElement && stop(c)) })
})()
