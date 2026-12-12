(() => {
  document.documentElement.dataset.ok = '1'   // avisa que el JS cargó (si no, la cabecera muestra todo a los 3 s)
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)]
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches

  /* Menú móvil (panel lateral) + sombra del header */
  const burger = $('#burger'), drawer = $('#drawer'), hdr = $('#hdr')
  const toggle = open => { if (!drawer) return; const was = drawer.classList.contains('is-open'); drawer.classList.toggle('is-open', open); if (was && !open) burger.focus({ preventScroll: true }); drawer.setAttribute('aria-hidden', !open); burger.setAttribute('aria-expanded', open); burger.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú'); document.body.classList.toggle('no-scroll', open) }
  burger?.addEventListener('click', () => toggle(!drawer.classList.contains('is-open')))
  drawer?.addEventListener('click', e => (e.target.closest('a') || e.target.closest('[data-close]')) && toggle(false))
  addEventListener('keydown', e => {
    if (e.key === 'Escape') toggle(false)
    if (e.key === 'Tab' && drawer?.classList.contains('is-open')) {   // el foco no se escapa del panel abierto
      const f = [...$$('a[href],button,input', drawer), burger].filter(x => x.offsetParent !== null || x === burger)
      const first = f[0], last = f.at(-1)
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus() }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus() }
    }
  })
  matchMedia('(min-width: 1024px)').addEventListener('change', () => toggle(false))
  const onScroll = () => { hdr.classList.toggle('is-stuck', scrollY > 8); const m = document.documentElement.scrollHeight - innerHeight; hdr.style.setProperty('--prog', m > 0 ? Math.min(1, scrollY / m).toFixed(3) : 0) }
  addEventListener('scroll', onScroll, { passive: true }); addEventListener('resize', onScroll, { passive: true }); onScroll()

  /* Submenús desplegables del panel móvil */
  $$('.dn__t').forEach(b => b.addEventListener('click', () => {
    const sub = document.getElementById(b.getAttribute('aria-controls')), open = b.getAttribute('aria-expanded') !== 'true'
    b.setAttribute('aria-expanded', open); sub.classList.toggle('is-open', open)
  }))

  /* Icono de búsqueda en móvil: abre el panel y enfoca el buscador */
  $('#searchBtn')?.addEventListener('click', e => { e.preventDefault(); toggle(true); setTimeout(() => $('#q-m')?.focus(), 350) })

  /* Sugerencias de búsqueda en vivo */
  $$('[data-suggest]').forEach(inp => {
    const form = inp.closest('form'), box = $('.srch__list', form), url = form.action.replace(/\/?$/, '')
    let t, ctl, sel = -1
    const close = () => { box.hidden = true; sel = -1 }
    const esc = s => s.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
    const items = () => $$('a', box)
    inp.addEventListener('input', () => {
      clearTimeout(t); const q = inp.value.trim()
      if (q.length < 2) return close()
      t = setTimeout(async () => {
        ctl?.abort(); ctl = new AbortController()
        try {
          const r = await fetch(url + '?json=1&q=' + encodeURIComponent(q), { signal: ctl.signal }); const d = await r.json()
          box.innerHTML = d.length ? d.map(x => `<a role="option" href="${esc(x.url)}"><em>${esc(x.type)}</em><b>${esc(x.title)}</b><small>${esc(x.sub || '')}</small></a>`).join('') + `<a class="srch__all" href="${url}?q=${encodeURIComponent(q)}">Ver todos los resultados <i class="arr"></i></a>` : `<p>Sin resultados para “${esc(q)}”.</p>`
          box.hidden = false; sel = -1
        } catch (_) { /* cancelado o sin red */ }
      }, 200)
    })
    inp.addEventListener('keydown', e => {
      const l = items(); if (box.hidden || !l.length) return
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); sel = (sel + (e.key === 'ArrowDown' ? 1 : -1) + l.length) % l.length; l.forEach((a, i) => a.classList.toggle('is-sel', i === sel)) }
      else if (e.key === 'Enter' && sel > -1) { e.preventDefault(); location.href = l[sel].href }
      else if (e.key === 'Escape') close()
    })
    document.addEventListener('click', e => !form.contains(e.target) && close())
  })
  const ct = document.querySelector('#q-p'); if (ct && !ct.value) ct.focus()

  /* Reveal al hacer scroll */
  const rv = $$('.reveal')
  if ('IntersectionObserver' in window && !reduce) {
    const io = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target) } }), { threshold: .12, rootMargin: '0px 0px -40px' })
    rv.forEach(el => io.observe(el))
  } else rv.forEach(el => el.classList.add('in'))

  /* Slider de servicios (scroll-snap + flechas + puntos) */
  $$('[data-slider]').forEach(s => {
    const tr = $('[data-track]', s), slides = $$('[data-slide]', s), dots = $('[data-dots]', s), prev = $('[data-prev]', s), next = $('[data-next]', s)
    const step = () => (slides[1] ? slides[1].offsetLeft - slides[0].offsetLeft : tr.clientWidth)
    slides.forEach((_, i) => { const b = document.createElement('button'); b.setAttribute('aria-label', 'Ir ' + (s.dataset.label || 'al servicio') + ' ' + (i + 1)); b.onclick = () => tr.scrollTo({ left: i * step(), behavior: reduce ? 'auto' : 'smooth' }); dots.append(b) })
    const upd = () => {
      const i = Math.round(tr.scrollLeft / step()), max = tr.scrollWidth - tr.clientWidth - 2
      $$('button', dots).forEach((b, k) => b.classList.toggle('on', k === Math.min(i, slides.length - 1)))
      prev.disabled = tr.scrollLeft <= 2; next.disabled = tr.scrollLeft >= max
    }
    prev.onclick = () => tr.scrollBy({ left: -step(), behavior: reduce ? 'auto' : 'smooth' })
    next.onclick = () => tr.scrollBy({ left: step(), behavior: reduce ? 'auto' : 'smooth' })
    let t; tr.addEventListener('scroll', () => { cancelAnimationFrame(t); t = requestAnimationFrame(upd) }, { passive: true }); addEventListener('resize', upd); upd()
  })

  /* Si una foto no carga (archivo borrado o ruta mala) se muestra un fondo en vez del texto alternativo */
  const broken = im => { im.parentElement?.classList.add('img-fail') }
  document.addEventListener('error', e => { if (e.target instanceof HTMLImageElement) broken(e.target) }, true)
  $$('img').forEach(im => { if (im.complete && im.naturalWidth === 0 && im.currentSrc) broken(im) })

  /* Carrusel "coverflow" de proyectos */
  $$('[data-flow]').forEach(f => {
    const stage = $('[data-stage]', f), sl = $$('[data-fslide]', f), n = sl.length, count = $('[data-count]', f)
    if (!n) return
    let idx = 0, timer, drag = null, moved = false
    const pad = v => String(v).padStart(2, '0')
    const off = i => { let d = (i - idx) % n; if (d > n / 2) d -= n; if (d < -n / 2) d += n; return d }
    const render = () => {
      sl.forEach((s, i) => { const o = off(i), a = Math.abs(o); s.style.setProperty('--o', o); s.style.setProperty('--a', Math.min(a, 3)); s.style.zIndex = 10 - a; s.classList.toggle('is-active', o === 0); s.classList.toggle('is-off', a > 2); s.tabIndex = o === 0 ? 0 : -1; s.setAttribute('aria-hidden', a > 0 ? 'true' : 'false') })
      count.textContent = pad(idx + 1) + ' / ' + pad(n)
      f.dispatchEvent(new Event('flow:change'))
    }
    const go = d => { idx = (idx + d + n) % n; render() }
    const play = () => { if (reduce || n < 2 || f.hasAttribute('data-noplay')) return; stop(); timer = setInterval(() => go(1), 5200) }
    const stop = () => clearInterval(timer)
    $('[data-fprev]', f).onclick = () => { go(-1); play() }; $('[data-fnext]', f).onclick = () => { go(1); play() }
    sl.forEach((s, i) => s.addEventListener('click', e => { if (moved) { e.preventDefault(); return } if (i !== idx) { e.preventDefault(); idx = i; render(); play() } }))
    stage.addEventListener('pointerdown', e => { if (e.target.closest('[data-live]')) return; drag = e.clientX; moved = false })   // dentro de un visor 3D/360° arrastrar gira el modelo, no cambia de tarjeta
    addEventListener('pointerup', e => { if (drag === null) return; const dx = e.clientX - drag; drag = null; if (Math.abs(dx) > 40) { moved = true; go(dx < 0 ? 1 : -1); play(); setTimeout(() => (moved = false), 60) } })
    f.addEventListener('keydown', e => { if (e.key === 'ArrowRight') { go(1); play() } if (e.key === 'ArrowLeft') { go(-1); play() } })
    f.addEventListener('mouseenter', stop); f.addEventListener('mouseleave', play); f.addEventListener('focusin', stop); f.addEventListener('focusout', play)
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : play()))
    new IntersectionObserver(es => es[0].isIntersecting ? play() : stop()).observe(f)
    render()
  })

  /* Filtro de proyectos (también desde ?cat= del menú) */
  const fl = $('[data-filters]')
  fl?.addEventListener('click', e => {
    const b = e.target.closest('[data-cat]'); if (!b) return
    $$('.chip', fl).forEach(c => c.classList.toggle('is-on', c === b))
    $$('.pgrid .pcard').forEach(c => { c.hidden = b.dataset.cat !== '*' && c.dataset.cat !== b.dataset.cat; if (!c.hidden) c.classList.add('in') })
  })
  const cat = new URLSearchParams(location.search).get('cat')
  if (fl && cat) $$('[data-cat]', fl).find(b => b.dataset.cat === cat)?.click()
})()
