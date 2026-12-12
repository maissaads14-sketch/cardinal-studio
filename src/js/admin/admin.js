// Confirmación de borrado
document.addEventListener('submit', e => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault() })
// Vista previa de archivos y aviso de peso antes de subir
document.querySelectorAll('input[type=file][data-preview]').forEach(inp => {
  inp.addEventListener('change', () => {
    const box = document.getElementById(inp.dataset.preview); box.innerHTML = ''
    ;[...inp.files].forEach(f => {
      const fig = document.createElement('figure'), im = new Image(), cap = document.createElement('figcaption')
      im.src = URL.createObjectURL(f); im.onload = () => URL.revokeObjectURL(im.src)
      cap.textContent = f.name + ' · ' + (f.size / 1048576).toFixed(1) + ' MB' + (f.size > 26214400 ? ' ⚠ supera 25 MB' : ' → se optimizará')
      fig.append(im, cap); box.append(fig)
    })
  })
})

// Lista de archivos (modelos .glb / panoramas) con aviso de peso antes de subir
document.querySelectorAll('input[type=file][data-list]').forEach(inp => {
  inp.addEventListener('change', () => {
    const box = document.getElementById(inp.dataset.list); box.innerHTML = ''
    ;[...inp.files].forEach(f => {
      const p = document.createElement('div'), mb = f.size / 1048576, isGlb = /\.glb$/i.test(f.name), big = isGlb ? mb > 80 : mb > 25
      p.textContent = f.name + ' · ' + mb.toFixed(1) + ' MB' + (big ? ' ⚠ demasiado pesado' : '') + (isGlb || /\.(jpe?g|png|webp)$/i.test(f.name) ? '' : ' ⚠ formato no válido')
      if (big) p.className = 'bad'; box.append(p)
    })
  })
})

// Vista previa automática de los modelos 3D: se genera aquí en el navegador (con el mismo visor 3D, fuera de pantalla)
// y viaja en el formulario como imagen; el servidor la convierte a WebP. Así la página del proyecto muestra una imagen liviana
// y el .glb solo se descarga cuando el cliente pulsa «Explorar en 3D».
;(() => {
  const form = document.querySelector('form[data-v3d]'); if (!form) return
  const loaded = {}
  const loadJS = url => (loaded[url] ??= new Promise((ok, fail) => { const s = document.createElement('script'); s.src = url; s.onload = ok; s.onerror = fail; document.head.append(s) }))
  const loadCSS = url => (loaded[url] ??= new Promise(ok => { const l = document.createElement('link'); l.rel = 'stylesheet'; l.href = url; l.onload = ok; l.onerror = ok; document.head.append(l) }))
  const make = async src => { await Promise.all([loadCSS(form.dataset.v3dcss), loadJS(form.dataset.v3d)]); return window.CSViewer.snapshot(src, { unit: form.dataset.unit || 'm' }) }
  let chain = Promise.resolve(), pend = 0   // de un modelo a la vez, para no saturar la memoria ni los contextos WebGL
  const enqueue = job => { pend++; const p = chain.then(job).catch(() => {}).finally(() => { pend-- }); chain = p; return p }

  // 1) Modelos nuevos: al elegir los .glb
  const inp = form.querySelector('input[name="models[]"]'), box = document.getElementById('pv-models-auto')
  let gen = 0
  if (inp && box) inp.addEventListener('change', () => {
    box.innerHTML = ''; const mine = ++gen
    ;[...inp.files].forEach((f, i) => {
      if (!/\.glb$/i.test(f.name) || f.size > 80 * 1048576) return
      const row = document.createElement('div'), txt = document.createElement('span'), hid = document.createElement('input')
      hid.type = 'hidden'; hid.name = `poster_auto[${i}]`; txt.textContent = 'Vista previa de ' + f.name + ': en cola…'; row.append(txt, hid); box.append(row)
      enqueue(async () => {
        if (mine !== gen) return
        txt.textContent = 'Generando vista previa de ' + f.name + '…'
        try {
          hid.value = await make(f)
          txt.textContent = '✓ Vista previa lista: ' + f.name
          const im = new Image(); im.src = hid.value; im.width = 160; im.alt = ''; im.style.cssText = 'display:block;margin-top:4px'; row.append(im)
        } catch (err) {
          console.error(err); row.className = 'bad'
          txt.textContent = '⚠ No se pudo generar la vista previa de ' + f.name + '. El modelo se subirá igual; puedes subir una imagen manualmente.'
        }
      })
    })
  })

  // 2) Modelos ya subidos: botón «Generar vista previa automática»
  form.querySelectorAll('[data-genprev]').forEach(b => b.addEventListener('click', () => {
    const st = b.parentElement.querySelector('[data-genst]'), th = b.closest('.sitem').querySelector('.sitem__th')
    b.disabled = true; st.textContent = ' Generando…'
    enqueue(async () => {
      try {
        const url = await make(b.dataset.genprev), name = `poster_auto_item[${b.dataset.item}]`
        let hid = form.querySelector(`input[name="${name}"]`)
        if (!hid) { hid = document.createElement('input'); hid.type = 'hidden'; hid.name = name; form.append(hid) }
        hid.value = url
        const im = new Image(); im.src = url; im.width = 110; im.height = 74; im.alt = ''; th.innerHTML = ''; th.append(im)
        st.textContent = ' ✓ Lista: se guardará al pulsar «Guardar proyecto».'
      } catch (err) { console.error(err); st.textContent = ' ⚠ No se pudo generar la vista previa.' }
      b.disabled = false
    })
  }))

  // Si pulsan «Guardar» mientras aún se genera alguna vista previa, se espera a que termine
  form.addEventListener('submit', e => {
    if (!pend) return
    e.preventDefault()
    const btn = form.querySelector('button:not([type])'); if (btn) { btn.disabled = true; btn.textContent = 'Generando vista previa…' }
    chain.then(() => form.submit())
  })
})()
