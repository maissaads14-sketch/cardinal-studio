;(() => {
  /* Lightbox: cualquier imagen dentro de <main> se amplía al hacer clic,
     salvo las que están dentro de un enlace (cards que llevan a su tema/proyecto) o botón.
     Las imágenes de un mismo bloque [data-lightbox] (o de la misma <section>) se pueden recorrer. */
  const $ = (s, r = document) => r.querySelector(s)
  const blocked = 'a, button, header, footer, nav, .hero__bg, [data-nolightbox]'
  const eligible = im => im.tagName === 'IMG' && !!im.closest('main') && !im.closest(blocked)
  const imgs = root => [...root.querySelectorAll('img')].filter(eligible)
  const bigSrc = im => {
    const c = (im.getAttribute('srcset') || '').split(',').map(p => p.trim().split(/\s+/)).filter(p => p[0]).map(p => [p[0], parseInt(p[1], 10) || 0]).sort((a, b) => b[1] - a[1])
    return c.length ? c[0][0] : (im.currentSrc || im.src)
  }

  imgs(document).forEach(im => {
    im.classList.add('zoomable'); im.tabIndex = 0; im.setAttribute('role', 'button')
    im.setAttribute('aria-label', 'Ampliar imagen' + (im.alt ? ': ' + im.alt : ''))
  })

  let box, pic, cap, cnt, list = [], idx = 0, opener = null, x0 = null

  const build = () => {
    box = document.createElement('div')
    box.className = 'lb'; box.hidden = true
    box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true'); box.setAttribute('aria-label', 'Visor de imágenes')
    box.innerHTML = '<p class="lb__count" aria-live="polite"></p>'
      + '<button class="lb__btn lb__x" type="button" aria-label="Cerrar">&times;</button>'
      + '<button class="lb__btn lb__prev" type="button" aria-label="Foto anterior">&#8249;</button>'
      + '<figure class="lb__fig"><img class="lb__img" alt=""><figcaption class="lb__cap"></figcaption></figure>'
      + '<button class="lb__btn lb__next" type="button" aria-label="Foto siguiente">&#8250;</button>'
    document.body.append(box)
    pic = $('.lb__img', box); cap = $('.lb__cap', box); cnt = $('.lb__count', box)
    $('.lb__x', box).onclick = close
    $('.lb__prev', box).onclick = () => go(-1)
    $('.lb__next', box).onclick = () => go(1)
    box.addEventListener('click', e => { if (e.target === box || e.target === $('.lb__fig', box)) close() })
    pic.addEventListener('load', () => box.classList.remove('is-loading'))
    pic.addEventListener('error', () => box.classList.remove('is-loading'))
    box.addEventListener('pointerdown', e => { if (!e.target.closest('button')) x0 = e.clientX })
    box.addEventListener('pointerup', e => { if (x0 === null) return; const dx = e.clientX - x0; x0 = null; if (Math.abs(dx) > 50) go(dx < 0 ? 1 : -1) })
    box.addEventListener('pointercancel', () => { x0 = null })
  }

  const show = i => {
    idx = (i + list.length) % list.length
    const im = list[idx], src = bigSrc(im)
    if (pic.getAttribute('src') === src) box.classList.remove('is-loading')
    else { box.classList.add('is-loading'); pic.src = src }
    pic.alt = im.alt || ''; cap.textContent = im.alt || ''
    cnt.textContent = list.length > 1 ? String(idx + 1).padStart(2, '0') + ' / ' + String(list.length).padStart(2, '0') : ''
    ;[1, -1].forEach(d => { const n = list[(idx + d + list.length) % list.length]; if (n && n !== im) new Image().src = bigSrc(n) })
  }
  const go = d => show(idx + d)

  const open = im => {
    if (!box) build()
    list = imgs(im.closest('[data-lightbox]') || im.closest('section') || document.body)
    opener = im
    box.classList.toggle('lb--single', list.length < 2)
    box.hidden = false; document.body.classList.add('lb-open')
    requestAnimationFrame(() => box.classList.add('is-on'))
    show(Math.max(0, list.indexOf(im)))
    $('.lb__x', box).focus()
  }
  const close = () => {
    if (!box || box.hidden) return
    box.classList.remove('is-on'); box.hidden = true; document.body.classList.remove('lb-open')
    pic.removeAttribute('src')
    if (opener) opener.focus({ preventScroll: true })
  }

  window.csZoom = (src, alt, from) => {   // amplía una sola imagen (planos de la sección 3D/360°)
    document.getElementById('cs-zoom')?.remove()
    const w = document.createElement('div'); w.id = 'cs-zoom'; w.hidden = true; w.setAttribute('data-lightbox', '')
    const im = new Image(); im.src = src; im.alt = alt || ''; w.append(im); ($('main') || document.body).append(w)
    open(im); if (from) opener = from
  }
  document.addEventListener('click', e => {
    const im = e.target instanceof Element ? e.target.closest('img') : null
    if (im && eligible(im)) { e.preventDefault(); open(im) }
  })
  document.addEventListener('keydown', e => {
    if (box && !box.hidden) {
      if (e.key === 'Escape') close()
      else if (e.key === 'ArrowRight') go(1)
      else if (e.key === 'ArrowLeft') go(-1)
      else if (e.key === 'Tab') {
        const f = [...box.querySelectorAll('button')].filter(b => b.offsetParent !== null)
        if (!f.length) return
        const a = document.activeElement
        if (!box.contains(a) || (e.shiftKey && a === f[0]) || (!e.shiftKey && a === f.at(-1))) { e.preventDefault(); (e.shiftKey ? f.at(-1) : f[0]).focus() }
      }
      return
    }
    if ((e.key === 'Enter' || e.key === ' ') && e.target instanceof Element && e.target.matches('img.zoomable')) { e.preventDefault(); open(e.target) }
  })
})();
