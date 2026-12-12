;(() => {
  /* ===========================================================================
     Chat de WhatsApp (asistente guiado)
     - No envía nada a ningún servidor: arma el mensaje y abre wa.me con tus datos.
     - Todo el guion está en el objeto STEPS (más abajo). Cada paso = qué dice el bot + qué se responde.
     - La conversación se guarda en sessionStorage: sigue igual al cambiar de página y se borra al cerrar la pestaña.
     =========================================================================== */
  const root = document.getElementById('wa-chat'), cfgEl = document.getElementById('wa-cfg')
  const fab = root && root.querySelector('[data-wc-fab]')
  if (!root || !fab || !cfgEl) return                       // WA_CHAT = false → queda el enlace simple a WhatsApp
  let cfg; try { cfg = JSON.parse(cfgEl.textContent) } catch (_) { return }

  const $ = (s, r = root) => r.querySelector(s)
  const panel = $('#wa-panel'), log = $('[data-wc-log]'), ask = $('[data-wc-ask]'), form = $('[data-wc-form]')
<<<<<<< HEAD
  const input = $('[data-wc-input]'), label = $('[data-wc-label]'), tease = $('[data-wc-tease]'), status = $('[data-wc-status]')
  const dots = [...root.querySelectorAll('[data-wc-dot]')]
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches
  const modalMQ = matchMedia('(max-width: 599px)')          // en pantallas chicas el chat ocupa toda la pantalla
=======
  const input = $('[data-wc-input]'), label = $('[data-wc-label]'), tease = $('[data-wc-tease]'), teaseB = $('[data-wc-tease-b]'), status = $('[data-wc-status]')
  const dots = [...root.querySelectorAll('[data-wc-dot]')]
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches
>>>>>>> 5257fc3 (Chat WhatsApp: tarjeta compacta y mensajes emergentes)
  const KEY = 'cs_wa_v1', TEASE_KEY = 'cs_wa_tease'

  /* ---------- Estado (sobrevive a la navegación entre páginas) ---------- */
  const blank = () => ({ open: false, step: 'menu', greeted: false, data: {}, log: [] })
  const load = () => { try { const r = JSON.parse(sessionStorage.getItem(KEY)); if (r && r.v === 1 && Array.isArray(r.s.log)) return r.s } catch (_) {} return blank() }
  const save = () => { try { sessionStorage.setItem(KEY, JSON.stringify({ v: 1, s: S })) } catch (_) {} }
  let S = load(), run = 0, curInput = null, started = false, wantFocus = false   // wantFocus: el visitante acaba de responder → el foco pasa a la siguiente pregunta

  /* ---------- Utilidades ---------- */
  const el = (tag, cls, txt) => { const n = document.createElement(tag); if (cls) n.className = cls; if (txt != null) n.textContent = txt; return n }
  const sleep = ms => new Promise(r => setTimeout(r, ms))
  const clock = ts => new Date(ts).toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', hour12: false })
  const clean = v => v.replace(/[\u0000-\u001f\u007f]/g, ' ').replace(/\s+/g, ' ').trim()
  const toMin = h => { const [a, b] = h.split(':'); return +a * 60 + +b }
  const D = () => S.data

  /* ¿Estamos en horario? (hora de Lima, no la del visitante). null = no se pudo calcular */
  const isOpen = () => {
    try {
      const p = new Intl.DateTimeFormat('en-US', { timeZone: cfg.tz, weekday: 'long', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date())
      const g = t => p.find(x => x.type === t).value
      const m = +g('hour') * 60 + +g('minute')
      return cfg.days.includes(g('weekday')) && m >= toMin(cfg.open) && m < toMin(cfg.close)
    } catch (_) { return null }
  }
  const paintStatus = () => {
    const o = isOpen()
    dots.forEach(d => d.classList.toggle('is-on', o === true))
    const nb = t => el('span', 'wc__nb', t)                  // una línea para el estado y otra para el horario
    status.replaceChildren(...(o === null ? [nb(cfg.hours)] : [nb(o ? 'En línea' : 'Fuera de horario'), nb(cfg.hours)]))
  }

  const waHref = msg => 'https://wa.me/' + cfg.phone + '?text=' + encodeURIComponent(msg)
  const requestMsg = () => {
    const d = D(), l = ['Hola ' + cfg.brand + ', soy ' + (d.name || 'un cliente') + '.', 'Quiero cotizar un proyecto:']
    if (d.service) l.push('- Servicio: ' + d.service)
    if (d.space) l.push('- Espacio: ' + d.space)
    if (d.district) l.push('- Distrito: ' + d.district)
    if (d.note) l.push('- Detalle: ' + d.note)
    return l.join('\n')
  }

  /* ---------- Pintado de mensajes ---------- */
  const scrollEnd = () => log.scrollTo({ top: log.scrollHeight, behavior: reduce ? 'auto' : 'smooth' })
  const bubble = m => {
    if (m.r === 'card') {
      const c = el('div', 'wc__card'), dl = el('dl')
      c.append(el('p', 'wc__card-t', 'Tu solicitud'))
      m.rows.forEach(([k, v]) => { const r = el('div'); r.append(el('dt', null, k), el('dd', null, v)); dl.append(r) })
      c.append(dl); return c
    }
    const b = el('div', 'wc__m wc__m--' + m.r)
    b.append(el('p', null, m.t), el('time', 'wc__t', clock(m.ts)))
    return b
  }
  const push = m => { m.ts = Date.now(); S.log.push(m); save(); log.append(bubble(m)); scrollEnd() }
  const typing = () => { const t = el('div', 'wc__m wc__m--b wc__typing'); t.setAttribute('aria-hidden', 'true'); t.append(el('i'), el('i'), el('i')); log.append(t); scrollEnd(); return t }
  const paintAll = () => {
    log.replaceChildren(el('p', 'wc__day', 'Hoy'))
    S.log.forEach(m => log.append(bubble(m)))
    log.scrollTop = log.scrollHeight
  }

  /* Dice varias líneas seguidas con el indicador "escribiendo…". Si el visitante reinicia, se corta. */
  async function say(lines, token) {
    for (const ln of lines) {
      if (!ln) continue
      if (token !== run) return false
      const t = typing(), len = typeof ln === 'string' ? ln.length : 60
      await sleep(reduce ? 80 : Math.min(950, 380 + len * 10))
      t.remove()
      if (token !== run) return false
      push(typeof ln === 'string' ? { r: 'b', t: ln } : ln)
    }
    return token === run
  }

  /* ---------- Zona de respuestas (botones, enlace a WhatsApp, campo de texto) ---------- */
  const C = (l, fn) => ({ l, fn })                          // botón de respuesta rápida
  const clearAsk = () => { ask.replaceChildren(); form.hidden = true; curInput = null }
  function paintAsk(a, focus) {
    clearAsk()
    if (!a) return
    if (a.cta) {
      const x = el('a', 'wc__cta'); x.href = a.cta.href; x.target = '_blank'; x.rel = 'noopener'
      x.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.2 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7a11 11 0 0 1-4.6-4c-.4-.5-1.2-1.6-1.2-3s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.4.6c-.1.2-.3.3-.1.6.7 1.1 1.6 2 2.7 2.5.3.2.5.1.6-.1l.8-1c.2-.2.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.2Z"/></svg>'
      x.append(el('span', null, a.cta.label))
      if (a.cta.fn) x.addEventListener('click', a.cta.fn)
      ask.append(x)
    }
    if (a.chips) a.chips.forEach(c => {
      const b = el('button', 'wc__chip', c.l); b.type = 'button'
      b.addEventListener('click', () => { wantFocus = true; clearAsk(); push({ r: 'u', t: c.l }); c.fn() })
      ask.append(b)
    })
    if (a.input) {
      curInput = a.input; form.hidden = false; input.value = ''
      input.placeholder = a.input.ph; input.maxLength = a.input.max || 160; label.textContent = a.input.label
      input.setAttribute('inputmode', a.input.mode || 'text')
    }
    if (focus && S.open) (curInput ? input : $('.wc__chip, .wc__cta', ask))?.focus({ preventScroll: true })
    scrollEnd()
  }

  form.addEventListener('submit', e => {
    e.preventDefault()
    if (!curInput) return
    const spec = curInput, v = clean(input.value)
    if (v.length < (spec.min || 1)) { input.focus(); return push({ r: 'b', t: spec.err || 'Escribe tu respuesta para continuar.' }) }
    wantFocus = true; clearAsk(); push({ r: 'u', t: v }); D()[spec.key] = v; go(spec.next)
  })

  /* ===========================================================================
     GUION DE LA CONVERSACIÓN  (aquí se editan los textos y el orden de las preguntas)
     say → lo que dice el bot · ask → lo que puede responder el visitante
     =========================================================================== */
  const toMenu = C('Volver al inicio', () => go('menu'))
  const quote = C('Pedir una propuesta', () => go('q_service'))
  const greet = () => {
    const l = ['Hola, bienvenido a ' + cfg.brand + '.', 'Soy el asistente del estudio. Te ayudo a preparar tu solicitud en un minuto y la dejo lista para enviarla por WhatsApp.']
    if (isOpen() === false) l.push('Ahora estamos fuera de horario (' + cfg.hours + '). Puedes dejar tu solicitud y te respondemos al abrir.')
    return l
  }

  const STEPS = {
    menu: () => {
      if (!S.greeted && cfg.service) return {                                    // viene de la página de un servicio
        say: [...greet(), 'Estás viendo «' + cfg.service + '». ¿Quieres una propuesta para este servicio?'],
        ask: { chips: [C('Sí, pedir propuesta', () => { D().service = cfg.service; go('q_space') }), C('Ver otras opciones', () => go('menu'))] }
      }
      return {
        say: S.greeted ? ['¿En qué más puedo ayudarte?'] : greet(),
        ask: { chips: [quote, C('Horario y ubicación', () => go('hours')), C('Zonas de atención', () => go('zones')), C('Hablar con una persona', () => go('human'))] }
      }
    },

    /* --- Pedir una propuesta: servicio → espacio → distrito → nombre → detalle → resumen --- */
    q_service: () => ({
      say: ['¿Qué servicio te interesa?'],
      ask: { chips: [...cfg.services.map(t => C(t, () => { D().service = t; go('q_space') })), C('Aún no lo sé', () => { D().service = 'Por definir'; go('q_space') })] }
    }),
    q_space: () => ({
      say: ['¿Para qué tipo de espacio es?'],
      ask: { chips: cfg.spaces.map(t => C(t, () => { D().space = t; go('q_district') })) }
    }),
    q_district: () => ({
      say: ['¿En qué distrito está el proyecto?'],
      ask: { chips: [...cfg.districts.slice(0, 5).map(t => C(t, () => { D().district = t; go('q_name') })), C('Otro distrito', () => go('q_district_other')), C('Aún no lo defino', () => { D().district = 'Por definir'; go('q_name') })] }
    }),
    q_district_other: () => ({
      say: ['Escribe el distrito del proyecto.'],
      ask: { input: { key: 'district', next: 'q_name', ph: 'Ej. Jesús María', label: 'Distrito del proyecto', min: 2, max: 60, err: 'Escribe el nombre del distrito para continuar.' } }
    }),
    q_name: () => ({
      say: ['¿Cómo te llamas?'],
      ask: { input: { key: 'name', next: 'q_note', ph: 'Tu nombre', label: 'Tu nombre', min: 2, max: 60, mode: 'text', err: 'Necesito al menos 2 letras para tu nombre.' } }
    }),
    q_note: () => ({
      say: ['Gracias, ' + D().name + '.', '¿Quieres añadir algún detalle? Por ejemplo, metros cuadrados, plazos o referencias.'],
      ask: { input: { key: 'note', next: 'summary', ph: 'Escribe un detalle', label: 'Detalle del proyecto (opcional)', max: 200 }, chips: [C('Omitir', () => { D().note = ''; go('summary') })] }
    }),
    summary: () => {
      const d = D(), rows = [['Servicio', d.service], ['Espacio', d.space], ['Distrito', d.district], ['Nombre', d.name]]
      if (d.note) rows.push(['Detalle', d.note])
      return {
        say: ['Esta es tu solicitud. Ábrela en WhatsApp y pulsa enviar: el equipo la recibirá con estos datos.', { r: 'card', rows }],
        ask: { cta: { href: waHref(requestMsg()), label: 'Continuar en WhatsApp', fn: () => setTimeout(() => go('done'), 500) }, chips: [C('Editar los datos', () => go('q_service')), toMenu] }
      }
    },
    done: () => ({
      say: ['Listo, ' + (D().name || 'gracias') + '. Te esperamos en WhatsApp.', 'Si no se abrió, usa el botón de abajo.'],
      ask: { cta: { href: waHref(requestMsg()), label: 'Abrir WhatsApp' }, chips: [toMenu] }
    }),

    /* --- Información --- */
    hours: () => ({
      say: ['Atendemos ' + cfg.hours + '.', isOpen() === true ? 'Ahora mismo estamos en horario de atención.' : isOpen() === false ? 'Ahora estamos fuera de horario: te respondemos al abrir.' : '', 'Estamos en ' + cfg.address + '. Teléfono: ' + cfg.tel + '.'],
      ask: { chips: [quote, toMenu] }
    }),
    zones: () => ({
      say: ['Atendemos proyectos en ' + cfg.city + ', entre ellos ' + cfg.districts.join(', ') + '.', 'Si tu local está en otro distrito, escríbenos.'],
      ask: { chips: [quote, toMenu] }
    }),
    human: () => ({
      say: ['De acuerdo. Te llevo directo con el equipo por WhatsApp.'],
      ask: { cta: { href: waHref('Hola ' + cfg.brand + ', quiero hablar con una persona del equipo.'), label: 'Hablar por WhatsApp' }, chips: [toMenu] }
    })
  }

  async function go(id) {
    const token = ++run, had = wantFocus; wantFocus = false
    S.step = id; clearAsk(); save()
    const st = STEPS[id]()
    if (!(await say(st.say || [], token))) return
    if (id === 'menu') S.greeted = true
    save(); paintAsk(st.ask, had)
  }

<<<<<<< HEAD
  /* ---------- Abrir / cerrar ---------- */
  const modal = () => modalMQ.matches
  const vv = window.visualViewport
  const fit = () => {                                        // en móvil, el panel sigue al teclado virtual
    if (S.open && modal() && vv) { root.style.setProperty('--wc-y', vv.offsetTop + 'px'); root.style.setProperty('--wc-h', vv.height + 'px') }
    else { root.style.removeProperty('--wc-y'); root.style.removeProperty('--wc-h') }
  }
  const lock = () => document.body.classList.toggle('wa-lock', S.open && modal())
  const hideTease = () => { if (tease) tease.hidden = true }
=======
  /* ---------- Mensajes emergentes junto al botón (rotan mientras el chat está cerrado) ---------- */
  const msgs = Array.isArray(cfg.teasers) ? cfg.teasers.filter(Boolean) : []
  let tTimer = 0, tIdx = 0, tOver = false, tOff = false
  try { tOff = !!sessionStorage.getItem(TEASE_KEY) } catch (_) {}        // si lo cerró con la ×, no vuelve a salir en esta visita
  const tStop = () => { clearTimeout(tTimer); if (tease) tease.hidden = true }
  const tLater = (ms, fn) => { clearTimeout(tTimer); tTimer = setTimeout(fn, ms) }
  function tShow() {
    if (!tease || !msgs.length || tOff || S.open) return
    if (document.hidden || tOver) return tLater(1500, tShow)             // no molesta si la pestaña está oculta o el cursor está encima
    teaseB.textContent = msgs[tIdx++ % msgs.length]
    tease.classList.remove('is-out'); tease.hidden = false
    tLater(4800, tHide)
  }
  function tHide() {
    if (tOver) return tLater(1500, tHide)
    tease.classList.add('is-out')
    tLater(reduce ? 0 : 260, () => { tease.hidden = true; tease.classList.remove('is-out'); tLater(5500, tShow) })
  }
  if (tease) {
    tease.addEventListener('mouseenter', () => (tOver = true)); tease.addEventListener('mouseleave', () => (tOver = false))
    tease.addEventListener('focusin', () => (tOver = true)); tease.addEventListener('focusout', () => (tOver = false))
    $('[data-wc-tease-x]').addEventListener('click', () => { tOff = true; try { sessionStorage.setItem(TEASE_KEY, '1') } catch (_) {}; tStop() })
  }

  /* ---------- Abrir / cerrar ---------- */
  const vv = window.visualViewport
  const fit = () => {                                        // en móvil la tarjeta sube junto con el teclado virtual
    if (!S.open || !vv) { root.style.removeProperty('--wc-b'); root.style.removeProperty('--wc-vh'); return }
    root.style.setProperty('--wc-vh', vv.height + 'px')
    root.style.setProperty('--wc-b', Math.max(0, innerHeight - vv.height - vv.offsetTop) + 'px')
  }
>>>>>>> 5257fc3 (Chat WhatsApp: tarjeta compacta y mensajes emergentes)

  function setOpen(v, o = {}) {
    S.open = v
    root.classList.toggle('is-open', v)
    fab.setAttribute('aria-expanded', v)
    fab.setAttribute('aria-label', v ? 'Cerrar el chat de WhatsApp' : 'Abrir el chat de WhatsApp')
<<<<<<< HEAD
    panel.setAttribute('aria-modal', v && modal())
    hideTease(); lock(); fit(); save()
    if (v) {
      paintStatus()
      if (!started) start()
      if (!o.quiet) requestAnimationFrame(() => (curInput && !form.hidden ? input : panel).focus({ preventScroll: true }))
    } else if (o.back) fab.focus({ preventScroll: true })
=======
    fit(); save()
    if (v) {
      tStop(); paintStatus()
      if (!started) start()
      if (!o.quiet) requestAnimationFrame(() => (curInput && !form.hidden ? input : panel).focus({ preventScroll: true }))
    } else {
      if (o.back) fab.focus({ preventScroll: true })
      tLater(6000, tShow)
    }
>>>>>>> 5257fc3 (Chat WhatsApp: tarjeta compacta y mensajes emergentes)
  }

  function start() {
    started = true
    if (!S.log.length) { log.replaceChildren(el('p', 'wc__day', 'Hoy')); return go('menu') }
    paintAll()
    const st = STEPS[S.step] ? STEPS[S.step]() : STEPS.menu()
    paintAsk(st.ask, false)
  }

  function reset() {
    run++; S = blank(); S.open = true; save(); started = true
    log.replaceChildren(el('p', 'wc__day', 'Hoy')); go('menu')
  }

  fab.setAttribute('role', 'button')
  fab.addEventListener('click', e => { e.preventDefault(); setOpen(!S.open, { back: false }) })
  fab.addEventListener('keydown', e => { if (e.key === ' ') { e.preventDefault(); fab.click() } })
  root.querySelectorAll('[data-wc-close]').forEach(b => b.addEventListener('click', () => setOpen(false, { back: true })))
  root.querySelectorAll('[data-wc-open]').forEach(b => b.addEventListener('click', () => setOpen(true)))
  $('[data-wc-reset]').addEventListener('click', reset)
<<<<<<< HEAD
  tease && $('[data-wc-tease-x]').addEventListener('click', hideTease)

  document.addEventListener('keydown', e => {
    if (!S.open) return
    if (e.key === 'Escape' && (modal() || root.contains(document.activeElement))) { e.preventDefault(); setOpen(false, { back: true }) }
    if (e.key === 'Tab' && modal()) {                         // pantalla completa: el foco no se escapa del chat
      const f = [...panel.querySelectorAll('button, a[href], input')].filter(x => !x.closest('[hidden]') && x.offsetParent !== null)
      if (!f.length) return
      const first = f[0], last = f.at(-1)
      if (e.shiftKey && (document.activeElement === first || document.activeElement === panel)) { e.preventDefault(); last.focus() }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus() }
    }
  })
  modalMQ.addEventListener('change', () => { panel.setAttribute('aria-modal', S.open && modal()); lock(); fit() })
=======

  document.addEventListener('keydown', e => {
    if (S.open && e.key === 'Escape' && root.contains(document.activeElement)) { e.preventDefault(); setOpen(false, { back: true }) }
  })
>>>>>>> 5257fc3 (Chat WhatsApp: tarjeta compacta y mensajes emergentes)
  if (vv) { vv.addEventListener('resize', fit); vv.addEventListener('scroll', fit) }
  setInterval(() => !document.hidden && S.open && paintStatus(), 60000)

  /* ---------- Arranque ---------- */
  paintStatus()
<<<<<<< HEAD
  if (S.open && !modal()) { root.classList.add('no-anim'); setOpen(true, { quiet: true }); requestAnimationFrame(() => root.classList.remove('no-anim')) }
  else if (S.open) { S.open = false; save() }                 // en móvil no se reabre solo al cambiar de página

  /* Aviso discreto, una sola vez por visita, a los 8 s (solo si hay espacio y el chat sigue cerrado) */
  let seen = false; try { seen = !!sessionStorage.getItem(TEASE_KEY) } catch (_) {}
  if (tease && cfg.teaser && !seen && !S.open) setTimeout(() => {
    if (S.open || document.hidden || innerWidth < 420) return
    tease.hidden = false; try { sessionStorage.setItem(TEASE_KEY, '1') } catch (_) {}
  }, 8000)
=======
  if (S.open) { root.classList.add('no-anim'); setOpen(true, { quiet: true }); requestAnimationFrame(() => root.classList.remove('no-anim')) }
  else tLater(3000, tShow)
>>>>>>> 5257fc3 (Chat WhatsApp: tarjeta compacta y mensajes emergentes)
})()
