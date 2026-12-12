/* Cardinal Studio · Visor 3D estilo SketchUp
   WebGL2 propio, sin librerías. Solo se descarga cuando el cliente toca «Explorar en 3D».
   Orbitar · desplazar · zoom al cursor · zoom ventana · vistas estándar · perspectiva/paralela ·
   estilos (texturas, sombreado, arcilla, rayos X, alámbrico) · aristas · plano de corte · medición. */
(() => {
  'use strict'
  if (window.CSViewer) return

  const clamp = (v, a, b) => Math.min(b, Math.max(a, v))
  const yieldUI = () => new Promise(r => setTimeout(r, 0))   // cede el hilo para que se pinte la barra de progreso
  const $ = (r, s) => r.querySelector(s)

  /* ===================== Matrices (columna-mayor) ===================== */
  const M4 = {
    mul(a, b) {
      const o = new Float64Array(16)
      for (let c = 0; c < 4; c++) for (let r = 0; r < 4; r++)
        o[c * 4 + r] = a[r] * b[c * 4] + a[4 + r] * b[c * 4 + 1] + a[8 + r] * b[c * 4 + 2] + a[12 + r] * b[c * 4 + 3]
      return o
    },
    persp(fov, asp, n, f) { const t = 1 / Math.tan(fov / 2); return Float64Array.of(t / asp, 0, 0, 0, 0, t, 0, 0, 0, 0, (f + n) / (n - f), -1, 0, 0, 2 * f * n / (n - f), 0) },
    ortho(hw, hh, n, f) { return Float64Array.of(1 / hw, 0, 0, 0, 0, 1 / hh, 0, 0, 0, 0, -2 / (f - n), 0, 0, 0, -(f + n) / (f - n), 1) },
    look(e, t) {   // la «arriba» del mundo es +Y
      let zx = e[0] - t[0], zy = e[1] - t[1], zz = e[2] - t[2]; const zl = Math.hypot(zx, zy, zz) || 1; zx /= zl; zy /= zl; zz /= zl
      let xx = zz, xz = -zx; const xl = Math.hypot(xx, xz) || 1; xx /= xl; xz /= xl
      const yx = zy * xz, yy = zz * xx - zx * xz, yz = -zy * xx
      return Float64Array.of(xx, yx, zx, 0, 0, yy, zy, 0, xz, yz, zz, 0,
        -(xx * e[0] + xz * e[2]), -(yx * e[0] + yy * e[1] + yz * e[2]), -(zx * e[0] + zy * e[1] + zz * e[2]), 1)
    },
    inv(m) {
      const [a00, a01, a02, a03, a10, a11, a12, a13, a20, a21, a22, a23, a30, a31, a32, a33] = m
      const b00 = a00 * a11 - a01 * a10, b01 = a00 * a12 - a02 * a10, b02 = a00 * a13 - a03 * a10, b03 = a01 * a12 - a02 * a11, b04 = a01 * a13 - a03 * a11, b05 = a02 * a13 - a03 * a12
      const b06 = a20 * a31 - a21 * a30, b07 = a20 * a32 - a22 * a30, b08 = a20 * a33 - a23 * a30, b09 = a21 * a32 - a22 * a31, b10 = a21 * a33 - a23 * a31, b11 = a22 * a33 - a23 * a32
      let d = b00 * b11 - b01 * b10 + b02 * b09 + b03 * b08 - b04 * b07 + b05 * b06; if (!d) return null; d = 1 / d
      return Float64Array.of(
        (a11 * b11 - a12 * b10 + a13 * b09) * d, (a02 * b10 - a01 * b11 - a03 * b09) * d, (a31 * b05 - a32 * b04 + a33 * b03) * d, (a22 * b04 - a21 * b05 - a23 * b03) * d,
        (a12 * b08 - a10 * b11 - a13 * b07) * d, (a00 * b11 - a02 * b08 + a03 * b07) * d, (a32 * b02 - a30 * b05 - a33 * b01) * d, (a20 * b05 - a22 * b02 + a23 * b01) * d,
        (a10 * b10 - a11 * b08 + a13 * b06) * d, (a01 * b08 - a00 * b10 - a03 * b06) * d, (a30 * b04 - a31 * b02 + a33 * b00) * d, (a21 * b02 - a20 * b04 - a23 * b00) * d,
        (a11 * b07 - a10 * b09 - a12 * b06) * d, (a00 * b09 - a01 * b07 + a02 * b06) * d, (a31 * b01 - a30 * b03 - a32 * b00) * d, (a20 * b03 - a21 * b01 + a22 * b00) * d)
    },
    xf(m, x, y, z) { return [m[0] * x + m[4] * y + m[8] * z + m[12], m[1] * x + m[5] * y + m[9] * z + m[13], m[2] * x + m[6] * y + m[10] * z + m[14], m[3] * x + m[7] * y + m[11] * z + m[15]] }
  }

  /* ===================== Lectura del .glb ===================== */
  const COMP = { 5120: Int8Array, 5121: Uint8Array, 5122: Int16Array, 5123: Uint16Array, 5125: Uint32Array, 5126: Float32Array }
  const GETTER = { 5120: 'getInt8', 5121: 'getUint8', 5122: 'getInt16', 5123: 'getUint16', 5125: 'getUint32', 5126: 'getFloat32' }
  const NCOMP = { SCALAR: 1, VEC2: 2, VEC3: 3, VEC4: 4, MAT4: 16 }

  async function fetchBytes(url, hint, cb) {
    const r = await fetch(url, { credentials: 'same-origin' })
    if (!r.ok) throw new Error('HTTP ' + r.status)
    const total = hint || +r.headers.get('content-length') || 0
    if (!r.body || !total) { const b = await r.arrayBuffer(); cb(1); return b }
    const rd = r.body.getReader(), parts = []; let got = 0
    for (;;) { const { done, value } = await rd.read(); if (done) break; parts.push(value); got += value.length; cb(Math.min(.99, got / total)) }
    const out = new Uint8Array(got); let o = 0; for (const p of parts) { out.set(p, o); o += p.length }
    cb(1); return out.buffer
  }

  function localMatrix(n) {
    if (n.matrix) return Float64Array.from(n.matrix)
    const t = n.translation || [0, 0, 0], q = n.rotation || [0, 0, 0, 1], s = n.scale || [1, 1, 1]
    const [x, y, z, w] = q, xx = x * x, yy = y * y, zz = z * z, xy = x * y, xz = x * z, yz = y * z, wx = w * x, wy = w * y, wz = w * z
    return Float64Array.of(
      (1 - 2 * (yy + zz)) * s[0], 2 * (xy + wz) * s[0], 2 * (xz - wy) * s[0], 0,
      2 * (xy - wz) * s[1], (1 - 2 * (xx + zz)) * s[1], 2 * (yz + wx) * s[1], 0,
      2 * (xz + wy) * s[2], 2 * (yz - wx) * s[2], (1 - 2 * (xx + yy)) * s[2], 0,
      t[0], t[1], t[2], 1)
  }

  async function parseModel(buf, stage) {
    const dv = new DataView(buf)
    if (dv.getUint32(0, true) !== 0x46546C67) throw new Error('No es un GLB')
    let off = 12, j, bin
    while (off < buf.byteLength) {
      const len = dv.getUint32(off, true), type = dv.getUint32(off + 4, true); off += 8
      if (type === 0x4E4F534A) j = JSON.parse(new TextDecoder().decode(new Uint8Array(buf, off, len)))
      else if (type === 0x004E4942 && !bin) bin = new Uint8Array(buf, off, len)
      off += len
    }
    if (!j) throw new Error('GLB sin JSON')
    if ((j.extensionsRequired || []).some(e => /draco|meshopt|quantiz/i.test(e))) throw new Error('El modelo usa compresión Draco/Meshopt: expórtalo sin compresión.')

    const accCache = new Map()
    const acc = idx => {
      if (accCache.has(idx)) return accCache.get(idx)
      const a = j.accessors[idx], v = j.bufferViews[a.bufferView], T = COMP[a.componentType], n = NCOMP[a.type]
      const o = bin.byteOffset + (v.byteOffset || 0) + (a.byteOffset || 0), stride = v.byteStride || 0, esz = T.BYTES_PER_ELEMENT * n
      let arr
      if ((!stride || stride === esz) && o % T.BYTES_PER_ELEMENT === 0) arr = new T(bin.buffer, o, a.count * n)
      else {
        arr = new T(a.count * n); const d = new DataView(bin.buffer), g = GETTER[a.componentType], sz = T.BYTES_PER_ELEMENT, st = stride || esz
        for (let i = 0; i < a.count; i++) for (let k = 0; k < n; k++) arr[i * n + k] = d[g](o + i * st + k * sz, true)
      }
      if (a.normalized && a.componentType !== 5126) { const mx = a.componentType === 5121 ? 255 : a.componentType === 5123 ? 65535 : a.componentType === 5120 ? 127 : 32767, f = new Float32Array(arr.length); for (let i = 0; i < arr.length; i++) f[i] = Math.max(arr[i] / mx, -1); arr = f }
      accCache.set(idx, arr); return arr
    }

    // ---- imágenes (se decodifican en paralelo mientras se procesa la geometría)
    const imgP = (j.images || []).map(async im => {
      try {
        let blob
        if (im.bufferView != null) { const v = j.bufferViews[im.bufferView]; blob = new Blob([new Uint8Array(bin.buffer, bin.byteOffset + (v.byteOffset || 0), v.byteLength)], { type: im.mimeType || 'image/png' }) }
        else if (im.uri) blob = await (await fetch(im.uri)).blob()
        return blob ? await createImageBitmap(blob, { premultiplyAlpha: 'none', colorSpaceConversion: 'none' }) : null
      } catch (e) { return null }
    })

    // ---- materiales
    const mats = (j.materials || []).map(m => {
      const pbr = m.pbrMetallicRoughness || {}, sg = (m.extensions || {}).KHR_materials_pbrSpecularGlossiness || {}
      const col = pbr.baseColorFactor || sg.diffuseFactor || [1, 1, 1, 1], ti = pbr.baseColorTexture || sg.diffuseTexture
      const tex = ti && j.textures && j.textures[ti.index] ? j.textures[ti.index] : null, smp = tex && tex.sampler != null && j.samplers ? j.samplers[tex.sampler] || {} : {}
      return {
        name: m.name || '', col, img: tex && tex.source != null ? tex.source : -1, wrapS: smp.wrapS || 10497, wrapT: smp.wrapT || 10497,
        mode: m.alphaMode || 'OPAQUE', cut: m.alphaCutoff != null ? m.alphaCutoff : .5, emis: m.emissiveFactor || [0, 0, 0],
        gloss: sg.glossinessFactor != null ? sg.glossinessFactor : 1 - (pbr.roughnessFactor != null ? pbr.roughnessFactor : 1)
      }
    })
    mats.push({ name: 'default', col: [.8, .8, .8, 1], img: -1, wrapS: 10497, wrapT: 10497, mode: 'OPAQUE', cut: .5, emis: [0, 0, 0], gloss: .2 })
    const DEF = mats.length - 1

    // ---- recorrido de nodos
    stage('Procesando geometría…')
    const nodes = j.nodes || [], roots = (j.scenes && j.scenes[j.scene || 0] && j.scenes[j.scene || 0].nodes) || [0]
    const inst = [], st = roots.map(i => [i, null])
    while (st.length) {
      const [i, P] = st.pop(), n = nodes[i], L = localMatrix(n), M = P ? M4.mul(P, L) : L
      if (n.mesh != null) inst.push([n.mesh, M])
      if (n.children) for (const c of n.children) st.push([c, M])
    }
    const prims = []; let totV = 0, totI = 0; const perMat = new Array(mats.length).fill(0)
    for (const [mi, M] of inst) for (const p of j.meshes[mi].primitives) {
      if ((p.mode != null ? p.mode : 4) !== 4 || p.attributes.POSITION == null) continue
      const vc = j.accessors[p.attributes.POSITION].count, ic = p.indices != null ? j.accessors[p.indices].count : vc, mat = p.material != null && p.material < DEF ? p.material : DEF
      prims.push({ M, p, vc, ic, mat }); totV += vc; totI += ic - ic % 3; perMat[mat] += ic - ic % 3
    }
    if (!prims.length) throw new Error('El modelo no tiene geometría')

    const pos = new Float32Array(totV * 3), nor = new Float32Array(totV * 3), uv = new Float32Array(totV * 2), idx = new Uint32Array(totI)
    const batches = [], cursor = new Array(mats.length).fill(0); let acum = 0
    perMat.forEach((c, m) => { if (c) { batches.push({ mat: m, start: acum, count: c }); cursor[m] = acum; acum += c } })
    const mn = [1e30, 1e30, 1e30], mx = [-1e30, -1e30, -1e30]; let vo = 0
    for (let pi = 0; pi < prims.length; pi++) {
      const { M, p, vc, ic, mat } = prims[pi], P = acc(p.attributes.POSITION), N = p.attributes.NORMAL != null ? acc(p.attributes.NORMAL) : null, U = p.attributes.TEXCOORD_0 != null ? acc(p.attributes.TEXCOORD_0) : null
      const a = M[0], b = M[1], c = M[2], d = M[4], e = M[5], f = M[6], g = M[8], h = M[9], k = M[10]
      const c00 = e * k - h * f, c01 = -(b * k - h * c), c02 = b * f - e * c, c10 = -(d * k - g * f), c11 = a * k - g * c, c12 = -(a * f - d * c), c20 = d * h - g * e, c21 = -(a * h - g * b), c22 = a * e - d * b
      const det = a * c00 + d * c01 + g * c02, sg = det < 0 ? -1 : 1
      for (let v = 0; v < vc; v++) {
        const x = P[v * 3], y = P[v * 3 + 1], z = P[v * 3 + 2], o = (vo + v) * 3
        const X = a * x + d * y + g * z + M[12], Y = b * x + e * y + h * z + M[13], Z = c * x + f * y + k * z + M[14]
        pos[o] = X; pos[o + 1] = Y; pos[o + 2] = Z
        if (X < mn[0]) mn[0] = X; if (Y < mn[1]) mn[1] = Y; if (Z < mn[2]) mn[2] = Z; if (X > mx[0]) mx[0] = X; if (Y > mx[1]) mx[1] = Y; if (Z > mx[2]) mx[2] = Z
        if (N) {
          const nx = N[v * 3], ny = N[v * 3 + 1], nz = N[v * 3 + 2]
          let X2 = (c00 * nx + c01 * ny + c02 * nz) * sg, Y2 = (c10 * nx + c11 * ny + c12 * nz) * sg, Z2 = (c20 * nx + c21 * ny + c22 * nz) * sg; const l = Math.hypot(X2, Y2, Z2) || 1
          nor[o] = X2 / l; nor[o + 1] = Y2 / l; nor[o + 2] = Z2 / l
        }
        if (U) { uv[(vo + v) * 2] = U[v * 2]; uv[(vo + v) * 2 + 1] = U[v * 2 + 1] }
      }
      const I = p.indices != null ? acc(p.indices) : null, tri = Math.floor(ic / 3); let cur = cursor[mat]
      for (let t = 0; t < tri; t++) {
        const i0 = I ? I[t * 3] : t * 3, i1 = I ? I[t * 3 + 1] : t * 3 + 1, i2 = I ? I[t * 3 + 2] : t * 3 + 2
        idx[cur++] = vo + i0; if (det < 0) { idx[cur++] = vo + i2; idx[cur++] = vo + i1 } else { idx[cur++] = vo + i1; idx[cur++] = vo + i2 }
      }
      if (!N) {   // sin normales: se promedian las de las caras
        for (let t = 0; t < tri; t++) {
          const i0 = (vo + (I ? I[t * 3] : t * 3)) * 3, i1 = (vo + (I ? I[t * 3 + 1] : t * 3 + 1)) * 3, i2 = (vo + (I ? I[t * 3 + 2] : t * 3 + 2)) * 3
          const ux = pos[i1] - pos[i0], uy = pos[i1 + 1] - pos[i0 + 1], uz = pos[i1 + 2] - pos[i0 + 2], vx = pos[i2] - pos[i0], vy = pos[i2 + 1] - pos[i0 + 1], vz = pos[i2 + 2] - pos[i0 + 2]
          const nx = uy * vz - uz * vy, ny = uz * vx - ux * vz, nz = ux * vy - uy * vx
          for (const q of [i0, i1, i2]) { nor[q] += nx; nor[q + 1] += ny; nor[q + 2] += nz }
        }
        for (let v = 0; v < vc; v++) { const o = (vo + v) * 3, l = Math.hypot(nor[o], nor[o + 1], nor[o + 2]) || 1; nor[o] /= l; nor[o + 1] /= l; nor[o + 2] /= l }
      }
      cursor[mat] = cur; vo += vc
      if (pi % 400 === 399) await yieldUI()
    }
    const diag = Math.hypot(mx[0] - mn[0], mx[1] - mn[1], mx[2] - mn[2])
    const [rmn, rmx] = robustBounds(pos, mn, mx), rdiag = Math.hypot(rmx[0] - rmn[0], rmx[1] - rmn[1], rmx[2] - rmn[2])
    stage('Calculando aristas…'); await yieldUI()
    const edges = buildEdges(pos, idx, batches, diag, 30)
    const images = await Promise.all(imgP)
    return { pos, nor, uv, idx, batches, mats, images, edges, mn, mx, diag, rmn, rmx, rdiag, tris: totI / 3 }
  }

  /* Límites «útiles» del modelo: ignora objetos sueltos muy lejanos (0,5 % de vértices por extremo) para que el encuadre no quede diminuto. */
  function robustBounds(pos, mn, mx) {
    const V = pos.length / 3, B = 2048, lo = [], hi = []
    for (let a = 0; a < 3; a++) {
      const span = mx[a] - mn[a] || 1, h = new Uint32Array(B), k = (B - 1) / span
      for (let v = 0; v < V; v++) h[Math.floor((pos[v * 3 + a] - mn[a]) * k)]++
      const cut = V * .005; let c = 0, i = 0; while (i < B - 1 && c + h[i] < cut) c += h[i++]
      let c2 = 0, j = B - 1; while (j > 0 && c2 + h[j] < cut) c2 += h[j--]
      lo.push(mn[a] + i / k); hi.push(mn[a] + Math.max(j + 1, i + 1) / k)
    }
    return [lo, hi]
  }

  /* Aristas: bordes abiertos, quiebres mayores a `ang` grados, cambios de material y aristas no-manifold. */
  function buildEdges(pos, idx, batches, diag, ang) {
    const V = pos.length / 3, T = idx.length / 3, inv = 1 / Math.max(diag * 1e-5, 1e-9)
    let hs = 1; while (hs < V * 2) hs <<= 1
    const hm = hs - 1, ht = new Int32Array(hs).fill(-1), qx = new Int32Array(V), qy = new Int32Array(V), qz = new Int32Array(V), weld = new Int32Array(V)
    for (let v = 0; v < V; v++) {   // se sueldan vértices coincidentes (las normales/UV los separan en el buffer)
      const x = Math.round(pos[v * 3] * inv), y = Math.round(pos[v * 3 + 1] * inv), z = Math.round(pos[v * 3 + 2] * inv)
      qx[v] = x; qy[v] = y; qz[v] = z
      let h = (Math.imul(x, 73856093) ^ Math.imul(y, 19349663) ^ Math.imul(z, 83492791)) & hm, f
      for (;;) { const s = ht[h]; if (s < 0) { ht[h] = v; f = v; break } if (qx[s] === x && qy[s] === y && qz[s] === z) { f = s; break } h = (h + 1) & hm }
      weld[v] = f
    }
    const triMat = new Uint16Array(T); for (const b of batches) triMat.fill(b.mat, b.start / 3, (b.start + b.count) / 3)
    const fn = new Float32Array(T * 3)
    for (let t = 0; t < T; t++) {
      const i0 = idx[t * 3] * 3, i1 = idx[t * 3 + 1] * 3, i2 = idx[t * 3 + 2] * 3
      const ux = pos[i1] - pos[i0], uy = pos[i1 + 1] - pos[i0 + 1], uz = pos[i1 + 2] - pos[i0 + 2], vx = pos[i2] - pos[i0], vy = pos[i2 + 1] - pos[i0 + 1], vz = pos[i2 + 2] - pos[i0 + 2]
      const nx = uy * vz - uz * vy, ny = uz * vx - ux * vz, nz = ux * vy - uy * vx, l = Math.hypot(nx, ny, nz)
      if (l > 1e-20) { fn[t * 3] = nx / l; fn[t * 3 + 1] = ny / l; fn[t * 3 + 2] = nz / l }
    }
    let es = 1; while (es < T * 4.5) es <<= 1
    const em = es - 1, ea = new Int32Array(es).fill(-1), eb = new Int32Array(es), eh = new Int32Array(es), ec = new Uint8Array(es), ef = new Uint8Array(es), cosT = Math.cos(ang * Math.PI / 180)
    for (let t = 0; t < T; t++) {
      if (!(fn[t * 3] || fn[t * 3 + 1] || fn[t * 3 + 2])) continue
      for (let k = 0; k < 3; k++) {
        let a = weld[idx[t * 3 + k]], b = weld[idx[t * 3 + (k + 1) % 3]]; if (a === b) continue
        if (a > b) { const s = a; a = b; b = s }
        let h = (Math.imul(a, 73856093) ^ Math.imul(b, 19349663)) & em
        for (;;) {
          if (ea[h] < 0) { ea[h] = a; eb[h] = b; eh[h] = t * 3 + k; ec[h] = 1; break }
          if (ea[h] === a && eb[h] === b) {
            const c = ec[h]; if (c < 255) ec[h] = c + 1
            if (!ef[h]) { const t0 = (eh[h] / 3) | 0; if (c >= 2 || triMat[t0] !== triMat[t] || fn[t0 * 3] * fn[t * 3] + fn[t0 * 3 + 1] * fn[t * 3 + 1] + fn[t0 * 3 + 2] * fn[t * 3 + 2] < cosT) ef[h] = 1 }
            break
          }
          h = (h + 1) & em
        }
      }
    }
    let n = 0; for (let h = 0; h < es; h++) if (ea[h] >= 0 && (ef[h] || ec[h] === 1)) n++
    const out = new Float32Array(n * 6); let o = 0
    for (let h = 0; h < es; h++) {
      if (ea[h] < 0 || !(ef[h] || ec[h] === 1)) continue
      const t = (eh[h] / 3) | 0, k = eh[h] % 3, va = idx[t * 3 + k] * 3, vb = idx[t * 3 + (k + 1) % 3] * 3
      out[o++] = pos[va]; out[o++] = pos[va + 1]; out[o++] = pos[va + 2]; out[o++] = pos[vb]; out[o++] = pos[vb + 1]; out[o++] = pos[vb + 2]
    }
    return out
  }

  /* ===================== Shaders ===================== */
  const FACE_VS = `#version 300 es
layout(location=0) in vec3 aPos; layout(location=1) in vec3 aNor; layout(location=2) in vec2 aUv;
uniform mat4 uVP; out vec3 vW; out vec3 vN; out vec2 vUv;
void main(){ vW=aPos; vN=aNor; vUv=aUv; gl_Position=uVP*vec4(aPos,1.0); }`
  const FACE_FS = `#version 300 es
precision highp float;
in vec3 vW; in vec3 vN; in vec2 vUv;
uniform vec3 uCam; uniform vec3 uFwd; uniform float uOrtho; uniform vec3 uKey;
uniform vec4 uColor; uniform sampler2D uTex; uniform float uHasTex; uniform float uCut; uniform float uStyle;
uniform vec3 uEmis; uniform float uSpec; uniform float uShin; uniform vec4 uClip; uniform float uClipOn;
out vec4 o;
void main(){
  if(uClipOn>.5 && dot(uClip.xyz,vW)+uClip.w>0.) discard;
  vec4 c=uColor;
  if(uHasTex>.5 && uStyle<.5) c*=texture(uTex,vUv);
  if(uCut>=0. && c.a<uCut) discard;
  vec3 n=normalize(vN);
  vec3 V=uOrtho>.5 ? -uFwd : normalize(uCam-vW);
  if(dot(n,V)<0.) n=-n;
  vec3 base=c.rgb;
  if(uStyle>1.5 && uStyle<2.5) base=vec3(.93,.915,.89);
  float hemi=n.y*.5+.5;
  vec3 amb=mix(vec3(.50,.47,.45),vec3(.86,.88,.92),hemi);
  float dif=max(dot(n,uKey),0.);
  float head=max(dot(n,V),0.);
  vec3 lit=amb*.52+vec3(1.,.97,.92)*dif*.46+head*.10;
  vec3 H=normalize(uKey+V);
  float sp=pow(max(dot(n,H),0.),uShin)*uSpec;
  vec3 col=base*lit*1.05+vec3(sp)+uEmis;
  float a=c.a;
  if(uStyle>2.5) a=.2; else if(uStyle>1.5) a=1.;
  o=vec4(clamp(col,0.,1.),a);
}`
  const PICK_FS = `#version 300 es
precision highp float;
in vec3 vW; in vec3 vN; in vec2 vUv;
uniform vec4 uColor; uniform sampler2D uTex; uniform float uHasTex; uniform float uCut; uniform vec4 uClip; uniform float uClipOn;
out vec4 o;
void main(){
  if(uClipOn>.5 && dot(uClip.xyz,vW)+uClip.w>0.) discard;
  float a=uColor.a; if(uHasTex>.5) a*=texture(uTex,vUv).a;
  if(uCut>=0. && a<uCut) discard;
  vec4 e=fract(gl_FragCoord.z*vec4(1.,255.,65025.,16581375.));
  e-=e.yzww*vec4(1./255.,1./255.,1./255.,0.);
  o=e;
}`
  const EDGE_VS = `#version 300 es
layout(location=0) in vec3 aA; layout(location=1) in vec3 aB; layout(location=2) in vec2 aC;
uniform mat4 uVP; uniform vec2 uView; uniform float uWidth; out vec3 vW;
void main(){
  vec4 a=uVP*vec4(aA,1.), b=uVP*vec4(aB,1.); vec3 wa=aA, wb=aB;
  float da=a.z+a.w, db=b.z+b.w;
  if(da<0. && db<0.){ gl_Position=vec4(0.,0.,2.,1.); vW=aA; return; }
  if(da<0.){ float t=da/(da-db); a=mix(a,b,t); wa=mix(aA,aB,t); }
  else if(db<0.){ float t=db/(db-da); b=mix(b,a,t); wb=mix(aB,aA,t); }
  vec2 sa=a.xy/a.w*uView*.5, sb=b.xy/b.w*uView*.5, d=sb-sa; float l=length(d);
  d = l>1e-6 ? d/l : vec2(1.,0.);
  vec2 nr=vec2(-d.y,d.x), off=(nr*aC.y*uWidth*.5 + d*(aC.x*2.-1.)*uWidth*.5)*2./uView;
  vec4 p=mix(a,b,aC.x); gl_Position=vec4(p.xy+off*p.w,p.z,p.w); vW=mix(wa,wb,aC.x);
}`
  const EDGE_FS = `#version 300 es
precision highp float;
in vec3 vW; uniform vec4 uColor; uniform vec4 uClip; uniform float uClipOn; out vec4 o;
void main(){ if(uClipOn>.5 && dot(uClip.xyz,vW)+uClip.w>0.) discard; o=uColor; }`
  const FLAT_VS = `#version 300 es
layout(location=0) in vec3 aPos; layout(location=1) in vec4 aCol;
uniform mat4 uVP; out vec4 vC; out vec3 vW;
void main(){ vC=aCol; vW=aPos; gl_Position=uVP*vec4(aPos,1.); }`
  const FLAT_FS = `#version 300 es
precision highp float;
in vec4 vC; in vec3 vW; uniform vec4 uTint; uniform vec3 uFade; uniform float uFadeR; out vec4 o;
void main(){ vec4 c=vC*uTint; if(uFadeR>0.) c.a*=1.-smoothstep(uFadeR*.55,uFadeR,length(vW.xz-uFade.xz)); o=c; }`

  /* ===================== Interfaz ===================== */
  const ic = d => `<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`
  const ICON = {
    orbit: '<ellipse cx="12" cy="12" rx="9" ry="4" transform="rotate(-30 12 12)"/><circle cx="12" cy="12" r="2.4"/>',
    pan: '<path d="M12 3v18M3 12h18M12 3 9.500 5.500M12 3l2.500 2.500M12 21l-2.500-2.500M12 21l2.500-2.500M3 12l2.500-2.500M3 12l2.500 2.500M21 12l-2.500-2.500M21 12l-2.500 2.500"/>',
    zoom: '<circle cx="10.500" cy="10.500" r="6.500"/><path d="m15.500 15.500 5 5M8 10.500h5M10.500 8v5"/>',
    win: '<circle cx="10.500" cy="10.500" r="6.500"/><path d="m15.500 15.500 5 5"/><path d="M8 8h5v5H8z" stroke-dasharray="2 1.600"/>',
    measure: '<path d="m4 16 12-12 4 4L8 20z"/><path d="m8 12 2 2M11 9l2 2M14 6l2 2"/>',
    fit: '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/><rect x="9" y="9" width="6" height="6"/>',
    section: '<path d="M3 15 12 20l9-5-9-5z"/><path d="M12 3v7M9.500 5.500 12 3l2.500 2.500"/>',
    full: '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
    close: '<path d="M6 6l12 12M18 6 6 18"/>',
    trash: '<path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/>'
  }
  const TOOLS = [['orbit', 'Orbitar', 'O'], ['pan', 'Desplazar', 'P'], ['zoom', 'Zoom', 'Z'], ['win', 'Zoom ventana', 'W'], ['measure', 'Medir', 'M']]
  const STYLES = [['tex', 'Texturas'], ['shaded', 'Sombreado'], ['clay', 'Arcilla'], ['xray', 'Rayos X'], ['wire', 'Alámbrico']]
  const VIEWS = [['iso', 'Iso'], ['top', 'Planta'], ['front', 'Frente'], ['right', 'Der.'], ['back', 'Atrás'], ['left', 'Izq.']]
  const PITCH_MAX = Math.PI / 2 - .002
  const VIEW_ANG = { iso: [Math.PI / 4, .5], top: [0, PITCH_MAX], bottom: [0, -PITCH_MAX], front: [0, 0], back: [Math.PI, 0], right: [Math.PI / 2, 0], left: [-Math.PI / 2, 0] }

  const cache = new Map()   // url → modelo ya procesado (reabrir es instantáneo)
  let current = null

  async function open(opts) {
    if (current) current.destroy()
    const ui = buildUI(opts)
    const v = { destroy: () => destroyAll() }
    current = v
    let eng = null
    const destroyAll = () => { if (eng) eng.destroy(); ui.destroy(); if (current === v) current = null; if (opts.opener && opts.opener.focus) try { opts.opener.focus({ preventScroll: true }) } catch (e) {} }
    ui.onClose = destroyAll
    try {
      let data = cache.get(opts.src)
      if (!data) {
        ui.setLoad('Descargando modelo…', 0)
        const buf = await fetchBytes(opts.src, opts.bytes, p => ui.setLoad('Descargando modelo… ' + Math.round(p * 100) + '%', p))
        if (current !== v) return
        ui.setLoad('Procesando geometría…', 1); await yieldUI()
        data = await parseModel(buf, m => ui.setLoad(m, 1))
        cache.set(opts.src, data)
      }
      if (current !== v) return
      ui.setLoad('Preparando visor…', 1); await yieldUI()
      eng = engine(ui, data, opts)
      ui.ready(data, opts)
    } catch (err) {
      console.error(err); if (current === v) ui.fail(err && err.message && /Draco|GLB|geometr/i.test(err.message) ? err.message : 'No se pudo cargar el modelo 3D. Revisa tu conexión e inténtalo de nuevo.')
    }
    return v
  }

  function buildUI(opts) {
    const root = document.createElement('div')
    root.className = 'v3d'; root.setAttribute('role', 'dialog'); root.setAttribute('aria-modal', 'true'); root.setAttribute('aria-label', 'Visor 3D: ' + (opts.title || 'modelo'))
    const btn = (cls, attrs, inner) => `<button type="button" class="${cls}" ${attrs}>${inner}</button>`
    root.innerHTML = `
<div class="v3d__stage" data-stage><canvas class="v3d__cv" data-cv tabindex="0" aria-label="Modelo 3D. Arrastra para orbitar, rueda para acercar."></canvas><svg class="v3d__ov" data-ov aria-hidden="true"></svg><div class="v3d__zr" data-zr hidden></div></div>
<header class="v3d__top"><div class="v3d__ttl"><strong data-ttl></strong><span data-stats></span></div><div class="v3d__top-btns">${btn('v3d__b', 'data-fs aria-label="Pantalla completa" data-tip="Pantalla completa"', ic(ICON.full))}${btn('v3d__b', 'data-close aria-label="Cerrar visor" data-tip="Cerrar (Esc)"', ic(ICON.close))}</div></header>
<nav class="v3d__tools" aria-label="Herramientas">${TOOLS.map(([k, n, h]) => btn('v3d__b', `data-tool="${k}" aria-pressed="false" aria-label="${n}" data-tip="${n} (${h})"`, ic(ICON[k]))).join('')}<i class="v3d__sep"></i>${btn('v3d__b', 'data-fit aria-label="Encuadrar todo" data-tip="Encuadrar todo (F)"', ic(ICON.fit))}${btn('v3d__b', 'data-sec aria-pressed="false" aria-label="Plano de corte" data-tip="Plano de corte (S)"', ic(ICON.section))}</nav>
<div class="v3d__cubebox"><div class="v3d__cube" data-cube>${[['front', 'Frente'], ['back', 'Atrás'], ['right', 'Der.'], ['left', 'Izq.'], ['top', 'Arriba'], ['bottom', 'Abajo']].map(([k, n]) => `<button type="button" class="v3d__face v3d__face--${k}" data-face="${k}" aria-label="Vista ${n}">${n}</button>`).join('')}</div>${btn('v3d__proj', 'data-proj aria-pressed="false"', 'Perspectiva')}</div>
<div class="v3d__chip" data-chip hidden></div>
<div class="v3d__panel" data-panel hidden><div class="v3d__row"><span>Corte</span><div class="v3d__seg" data-axis>${[['0', 'Largo X'], ['1', 'Altura'], ['2', 'Ancho Z']].map(([k, n]) => btn('', `data-ax="${k}" aria-pressed="${k === '1'}"`, n)).join('')}</div></div><div class="v3d__row"><input type="range" min="0" max="1000" value="500" data-sl aria-label="Posición del corte"></div><div class="v3d__row"><label><input type="checkbox" data-sflip> Invertir lado</label><label><input type="checkbox" data-sshow checked> Mostrar plano</label><button type="button" class="v3d__txt" data-soff>Quitar corte</button></div></div>
<div class="v3d__bar" data-bar role="toolbar" aria-label="Vistas y estilos"><div class="v3d__grp" data-views>${VIEWS.map(([k, n]) => btn('v3d__t', `data-view="${k}"`, n)).join('')}</div><i class="v3d__sep"></i><div class="v3d__grp" data-styles>${STYLES.map(([k, n]) => btn('v3d__t', `data-style="${k}" aria-pressed="${k === 'tex'}"`, n)).join('')}</div><i class="v3d__sep"></i><div class="v3d__grp">${btn('v3d__t', 'data-tg="edges" aria-pressed="true"', 'Aristas')}${btn('v3d__t', 'data-tg="grid" aria-pressed="true"', 'Piso')}${btn('v3d__t', 'data-tg="bg" aria-pressed="false"', 'Fondo')}</div></div>
<p class="v3d__hint" data-hint></p>
<div class="v3d__load" data-load>${opts.poster ? `<img src="${opts.poster.replace(/"/g, '&quot;')}" alt="">` : ''}<div class="v3d__ld"><div class="v3d__spin"></div><p data-ltxt>Cargando…</p><div class="v3d__barp"><i data-lbar></i></div></div></div>`
    document.body.append(root)
    const inert = []
    if (opts.ghost) root.style.cssText = `position:fixed;left:-99999px;top:0;right:auto;bottom:auto;width:${opts.ghost.w}px;height:${opts.ghost.h}px;visibility:hidden;pointer-events:none;animation:none;opacity:1`   // miniatura: se dibuja fuera de pantalla
    else {
      for (const el of document.body.children) if (el !== root && !el.hasAttribute('inert') && el.tagName !== 'SCRIPT') { el.setAttribute('inert', ''); inert.push(el) }
      document.body.classList.add('no-scroll')
    }
    $(root, '[data-ttl]').textContent = opts.title || 'Modelo 3D'
    const ui = {
      root, onClose: null,
      setLoad(t, p) { $(root, '[data-ltxt]').textContent = t; $(root, '[data-lbar]').style.width = Math.round(p * 100) + '%' },
      ready(data, o) {
        $(root, '[data-load]').classList.add('is-off'); setTimeout(() => { const l = $(root, '[data-load]'); if (l) l.hidden = true }, 500)
        const f = x => x.toLocaleString('es', { maximumFractionDigits: x < 10 ? 1 : 0 }), s = o.unit === 'mm' ? .001 : o.unit === 'cm' ? .01 : 1
        $(root, '[data-stats]').textContent = `${Math.round(data.tris / 1000).toLocaleString('es')} mil triángulos · ${f((data.rmx[0] - data.rmn[0]) * s)} × ${f((data.rmx[2] - data.rmn[2]) * s)} × ${f((data.rmx[1] - data.rmn[1]) * s)} m`
        const touch = matchMedia('(pointer:coarse)').matches
        ui.hint(touch ? '1 dedo: orbitar · 2 dedos: zoom y desplazar · doble toque: acercar' : 'Arrastrar: orbitar · Clic derecho: desplazar · Rueda: zoom al cursor · Doble clic: acercar a un punto')
        $(root, '[data-cv]').focus({ preventScroll: true })
      },
      fail(msg) { const l = $(root, '[data-load]'); l.hidden = false; l.classList.remove('is-off'); l.innerHTML = `<div class="v3d__ld"><p>${msg}</p><button type="button" class="v3d__t" data-close>Cerrar</button></div>` },
      hint(t) { const h = $(root, '[data-hint]'); h.textContent = t; h.classList.remove('is-on'); void h.offsetWidth; h.classList.add('is-on') },
      destroy() { if (document.fullscreenElement === root) document.exitFullscreen && document.exitFullscreen(); root.remove(); inert.forEach(e => e.removeAttribute('inert')); if (!opts.ghost) document.body.classList.remove('no-scroll') }
    }
    root.addEventListener('click', e => { if (e.target.closest('[data-close]')) ui.onClose && ui.onClose() })
    $(root, '[data-fs]').onclick = () => { if (document.fullscreenElement) document.exitFullscreen(); else if (root.requestFullscreen) root.requestFullscreen().catch(() => {}); else ui.hint('Tu navegador no admite pantalla completa aquí.') }
    return ui
  }

  /* ===================== Motor de render + controles ===================== */
  function engine(ui, data, opts) {
    const root = ui.root, cv = $(root, '[data-cv]'), stage = $(root, '[data-stage]'), ov = $(root, '[data-ov]'), zr = $(root, '[data-zr]'), cubeEl = $(root, '[data-cube]'), chip = $(root, '[data-chip]')
    const gl = cv.getContext('webgl2', { antialias: true, alpha: true, premultipliedAlpha: true, powerPreference: 'high-performance', preserveDrawingBuffer: !!opts.ghost })
    if (!gl) { ui.fail('Tu navegador no admite 3D (WebGL 2).'); return { destroy() {} } }
    const unit = opts.unit === 'mm' ? .001 : opts.unit === 'cm' ? .01 : 1
    const mn = data.rmn, mx = data.rmx, diag = data.rdiag, center = [(mn[0] + mx[0]) / 2, (mn[1] + mx[1]) / 2, (mn[2] + mx[2]) / 2]
    const FOV = .7, minDist = Math.max(diag * 2e-5, 1e-6), maxDist = data.diag * 20

    const S = { style: 'tex', edges: true, grid: true, light: false, ortho: false, tool: 'orbit', sec: { on: false, axis: 1, t: .5, flip: false, show: true }, meas: [], pend: null, hover: null }
    const cam = { tx: center[0], ty: center[1], tz: center[2], dist: diag * 1.6, yaw: Math.PI / 4, pitch: .5 }, goal = { ...cam }
    let W = 1, H = 1, dpr = 1, cssW = 1, cssH = 1, raf = 0, lastT = 0, dead = false, VP = null, IVP = null, gpu = null, lost = false

    /* ---------- GL ---------- */
    const mkProg = (vs, fs) => {
      const p = gl.createProgram()
      for (const [t, s] of [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]]) { const sh = gl.createShader(t); gl.shaderSource(sh, s); gl.compileShader(sh); if (!gl.getShaderParameter(sh, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(sh)); gl.attachShader(p, sh) }
      gl.linkProgram(p); if (!gl.getProgramParameter(p, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(p))
      const u = {}, n = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS)
      for (let i = 0; i < n; i++) { const nm = gl.getActiveUniform(p, i).name; u[nm] = gl.getUniformLocation(p, nm) }
      return { p, u }
    }
    const buf = (target, arr, usage) => { const b = gl.createBuffer(); gl.bindBuffer(target, b); gl.bufferData(target, arr, usage || gl.STATIC_DRAW); return b }

    function initGL() {
      const g = { face: mkProg(FACE_VS, FACE_FS), pick: mkProg(FACE_VS, PICK_FS), edge: mkProg(EDGE_VS, EDGE_FS), flat: mkProg(FLAT_VS, FLAT_FS), tex: [], aniso: gl.getExtension('EXT_texture_filter_anisotropic') }
      g.vaoF = gl.createVertexArray(); gl.bindVertexArray(g.vaoF)
      buf(gl.ARRAY_BUFFER, data.pos); gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 0, 0)
      buf(gl.ARRAY_BUFFER, data.nor); gl.enableVertexAttribArray(1); gl.vertexAttribPointer(1, 3, gl.FLOAT, false, 0, 0)
      buf(gl.ARRAY_BUFFER, data.uv); gl.enableVertexAttribArray(2); gl.vertexAttribPointer(2, 2, gl.FLOAT, false, 0, 0)
      buf(gl.ELEMENT_ARRAY_BUFFER, data.idx)
      g.vaoE = gl.createVertexArray(); gl.bindVertexArray(g.vaoE)
      buf(gl.ARRAY_BUFFER, data.edges); gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 24, 0); gl.vertexAttribDivisor(0, 1)
      gl.enableVertexAttribArray(1); gl.vertexAttribPointer(1, 3, gl.FLOAT, false, 24, 12); gl.vertexAttribDivisor(1, 1)
      buf(gl.ARRAY_BUFFER, new Float32Array([0, -1, 0, 1, 1, -1, 1, 1])); gl.enableVertexAttribArray(2); gl.vertexAttribPointer(2, 2, gl.FLOAT, false, 0, 0)
      g.nEdges = data.edges.length / 6
      g.vaoL = gl.createVertexArray(); gl.bindVertexArray(g.vaoL); g.lineBuf = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, g.lineBuf)
      gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 28, 0); gl.enableVertexAttribArray(1); gl.vertexAttribPointer(1, 4, gl.FLOAT, false, 28, 12)
      gl.bindVertexArray(null)
      // texturas
      const maxA = g.aniso ? Math.min(8, gl.getParameter(g.aniso.MAX_TEXTURE_MAX_ANISOTROPY_EXT)) : 0, tcache = new Map()
      data.mats.forEach((m, i) => {
        const bmp = m.img >= 0 ? data.images[m.img] : null; if (!bmp) { g.tex[i] = null; return }
        const key = m.img + '|' + m.wrapS + '|' + m.wrapT; if (tcache.has(key)) { g.tex[i] = tcache.get(key); return }
        const t = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, t); gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false)
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, bmp); gl.generateMipmap(gl.TEXTURE_2D)
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR)
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, m.wrapS); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, m.wrapT)
        if (maxA) gl.texParameterf(gl.TEXTURE_2D, g.aniso.TEXTURE_MAX_ANISOTROPY_EXT, maxA)
        tcache.set(key, t); g.tex[i] = t
      })
      // framebuffer 1×1 para seleccionar puntos (profundidad empaquetada en RGBA8)
      g.fbo = gl.createFramebuffer(); gl.bindFramebuffer(gl.FRAMEBUFFER, g.fbo)
      const ct = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, ct); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, null)
      gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, ct, 0)
      const rb = gl.createRenderbuffer(); gl.bindRenderbuffer(gl.RENDERBUFFER, rb); gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT24, 1, 1); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, rb)
      gl.bindFramebuffer(gl.FRAMEBUFFER, null)
      // piso
      const step = (() => { const r = diag / 22, p = Math.pow(10, Math.floor(Math.log10(r))), m = r / p; return (m < 1.5 ? 1 : m < 3.5 ? 2 : m < 7.5 ? 5 : 10) * p })()
      const half = Math.ceil(diag * 1.1 / step) * step, gx = Math.round(center[0] / step) * step, gz = Math.round(center[2] / step) * step, y = mn[1], L = []
      for (let i = -half; i <= half + 1e-9; i += step) { const a = Math.round(i / step) % 5 === 0 ? 1 : .5; L.push(gx + i, y, gz - half, 1, 1, 1, a, gx + i, y, gz + half, 1, 1, 1, a, gx - half, y, gz + i, 1, 1, 1, a, gx + half, y, gz + i, 1, 1, 1, a) }
      g.gridN = L.length / 7; g.gridR = half; g.gridC = [gx, y, gz]; g.gridBuf = new Float32Array(L)
      return g
    }
    gpu = initGL()
    cv.addEventListener('webglcontextlost', e => { e.preventDefault(); lost = true; ui.hint('Se perdió el contexto gráfico; recupéralo recargando el visor.') })
    cv.addEventListener('webglcontextrestored', () => { lost = false; gpu = initGL(); invalidate() })

    /* ---------- cámara ---------- */
    const basis = c => { const sy = Math.sin(c.yaw), cy = Math.cos(c.yaw), sp = Math.sin(c.pitch), cp = Math.cos(c.pitch); return { r: [cy, 0, -sy], u: [-sp * sy, cp, -sp * cy], b: [cp * sy, sp, cp * cy] } }
    const eyeOf = c => { const b = basis(c).b; return [c.tx + c.dist * b[0], c.ty + c.dist * b[1], c.tz + c.dist * b[2]] }
    const range = d => S.ortho ? [d - data.diag * 3, d + data.diag * 3] : [Math.max(d * .01, diag * 1e-7), d * 2 + data.diag * 2]
    function viewProj(c) {
      const asp = cssW / cssH, [n, f] = range(c.dist), hh = c.dist * Math.tan(FOV / 2)
      const P = S.ortho ? M4.ortho(hh * asp, hh, n, f) : M4.persp(FOV, asp, n, f)
      return M4.mul(P, M4.look(eyeOf(c), [c.tx, c.ty, c.tz]))
    }
    const shortest = a => { a = (a + Math.PI) % (Math.PI * 2); if (a < 0) a += Math.PI * 2; return a - Math.PI }
    function fitDist(yaw, pitch) {
      const b = basis({ yaw, pitch }), asp = cssW / cssH, hh = Math.tan(FOV / 2), hw = hh * asp; let need = 0, half = 0
      for (let i = 0; i < 8; i++) {
        const dx = (i & 1 ? mx[0] : mn[0]) - center[0], dy = (i & 2 ? mx[1] : mn[1]) - center[1], dz = (i & 4 ? mx[2] : mn[2]) - center[2]
        const x = Math.abs(dx * b.r[0] + dy * b.r[1] + dz * b.r[2]), y = Math.abs(dx * b.u[0] + dy * b.u[1] + dz * b.u[2]), z = dx * b.b[0] + dy * b.b[1] + dz * b.b[2]
        need = Math.max(need, x / hw + z, y / hh + z); half = Math.max(half, y, x / asp)
      }
      return clamp((S.ortho ? half / hh : need) * 1.22, minDist, maxDist)
    }
    function setView(yaw, pitch) {
      goal.yaw = goal.yaw + shortest(yaw - goal.yaw); goal.pitch = pitch
      goal.tx = center[0]; goal.ty = center[1]; goal.tz = center[2]; goal.dist = fitDist(goal.yaw, pitch); invalidate()
    }
    const goView = k => { const [y, p] = VIEW_ANG[k]; setView(y, p) }
    const sync = () => { Object.assign(cam, goal); invalidate() }

    /* ---------- selección de puntos (profundidad leída de la GPU) ---------- */
    function secPlane() { const s = S.sec; if (!s.on) return [0, 0, 0, 0]; const v = mn[s.axis] + (mx[s.axis] - mn[s.axis]) * s.t, sg = s.flip ? -1 : 1, n = [0, 0, 0]; n[s.axis] = sg; return [n[0], n[1], n[2], -sg * v] }
    function setFaceCommon(P, u) { const c = secPlane(); gl.uniform4f(u.uClip, c[0], c[1], c[2], c[3]); gl.uniform1f(u.uClipOn, S.sec.on ? 1 : 0) }
    function pick(cx, cy) {
      if (lost) return null
      const vp = viewProj(cam), px = Math.floor(clamp(cx, 0, cssW - 1) * dpr), py = Math.floor(clamp(cy, 0, cssH - 1) * dpr)
      const nx = (px + .5) / W * 2 - 1, ny = 1 - (py + .5) / H * 2
      const pm = Float64Array.of(W, 0, 0, 0, 0, H, 0, 0, 0, 0, 1, 0, -nx * W, -ny * H, 0, 1), m = new Float32Array(M4.mul(pm, vp))
      gl.bindFramebuffer(gl.FRAMEBUFFER, gpu.fbo); gl.viewport(0, 0, 1, 1); gl.disable(gl.BLEND); gl.disable(gl.POLYGON_OFFSET_FILL); gl.enable(gl.DEPTH_TEST); gl.depthMask(true)
      gl.clearColor(1, 1, 1, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT)
      const P = gpu.pick, u = P.u; gl.useProgram(P.p); gl.uniformMatrix4fv(u.uVP, false, m); setFaceCommon(P, u); gl.uniform1i(u.uTex, 0); gl.bindVertexArray(gpu.vaoF)
      for (const b of data.batches) {
        const mt = data.mats[b.mat]; gl.uniform4f(u.uColor, mt.col[0], mt.col[1], mt.col[2], mt.col[3])
        const t = gpu.tex[b.mat]; gl.uniform1f(u.uHasTex, t ? 1 : 0); if (t) gl.bindTexture(gl.TEXTURE_2D, t)
        gl.uniform1f(u.uCut, mt.mode === 'MASK' ? mt.cut : mt.mode === 'BLEND' ? .3 : -1)
        gl.drawElements(gl.TRIANGLES, b.count, gl.UNSIGNED_INT, b.start * 4)
      }
      const o = new Uint8Array(4); gl.readPixels(0, 0, 1, 1, gl.RGBA, gl.UNSIGNED_BYTE, o); gl.bindFramebuffer(gl.FRAMEBUFFER, null); gl.viewport(0, 0, W, H)
      const d = o[0] / 255 + o[1] / 65025 + o[2] / 16581375 + o[3] / 4228250625; if (d >= .99999999 || (o[0] === 255 && o[1] === 255 && o[2] === 255 && o[3] === 255)) return null
      const iv = M4.inv(vp); if (!iv) return null; const q = M4.xf(iv, nx, ny, d * 2 - 1); return [q[0] / q[3], q[1] / q[3], q[2] / q[3]]
    }
    function planePoint(cx, cy) {   // punto del rayo del cursor sobre el plano que pasa por el objetivo
      const vp = viewProj(cam), iv = M4.inv(vp), nx = cx / cssW * 2 - 1, ny = 1 - cy / cssH * 2
      const a = M4.xf(iv, nx, ny, -1), b = M4.xf(iv, nx, ny, 1), A = [a[0] / a[3], a[1] / a[3], a[2] / a[3]], B = [b[0] / b[3], b[1] / b[3], b[2] / b[3]], f = basis(cam).b
      const d = [B[0] - A[0], B[1] - A[1], B[2] - A[2]], den = d[0] * f[0] + d[1] * f[1] + d[2] * f[2] || 1e-9, t = ((cam.tx - A[0]) * f[0] + (cam.ty - A[1]) * f[1] + (cam.tz - A[2]) * f[2]) / den
      return [A[0] + d[0] * t, A[1] + d[1] * t, A[2] + d[2] * t]
    }
    const anchorAt = (cx, cy) => pick(cx, cy) || planePoint(cx, cy)
    function zoomAbout(s, P) {   // s>1 aleja; el punto P conserva su posición en pantalla
      const nd = clamp(goal.dist * s, minDist, maxDist); s = nd / goal.dist
      goal.tx = P[0] + (goal.tx - P[0]) * s; goal.ty = P[1] + (goal.ty - P[1]) * s; goal.tz = P[2] + (goal.tz - P[2]) * s; goal.dist = nd
    }

    /* ---------- dibujo ---------- */
    function resize() {
      cssW = Math.max(1, stage.clientWidth); cssH = Math.max(1, stage.clientHeight); dpr = Math.min(window.devicePixelRatio || 1, 2)
      const w = Math.round(cssW * dpr), h = Math.round(cssH * dpr)
      if (cv.width !== w || cv.height !== h) { cv.width = w; cv.height = h } W = w; H = h
    }
    const edgeColor = () => S.style === 'wire' || S.style === 'xray' ? (S.light ? [.1, .09, .08, .8] : [.93, .88, .82, S.style === 'wire' ? .85 : .6]) : [.09, .08, .07, .8]
    function drawFaces(vp, eye, b) {
      const P = gpu.face, u = P.u, f = b.b, ky = [b.u[0] * .65 - b.r[0] * .45 + f[0] * .55, b.u[1] * .65 - b.r[1] * .45 + f[1] * .55, b.u[2] * .65 - b.r[2] * .45 + f[2] * .55], kl = Math.hypot(ky[0], ky[1], ky[2])
      gl.useProgram(P.p); gl.uniformMatrix4fv(u.uVP, false, new Float32Array(vp)); gl.uniform3f(u.uCam, eye[0], eye[1], eye[2]); gl.uniform3f(u.uFwd, -f[0], -f[1], -f[2]); gl.uniform1f(u.uOrtho, S.ortho ? 1 : 0)
      gl.uniform3f(u.uKey, ky[0] / kl, ky[1] / kl, ky[2] / kl); gl.uniform1i(u.uTex, 0); setFaceCommon(P, u)
      const st = { tex: 0, shaded: 1, clay: 2, xray: 3 }[S.style]; gl.uniform1f(u.uStyle, st); gl.bindVertexArray(gpu.vaoF)
      gl.enable(gl.POLYGON_OFFSET_FILL); gl.polygonOffset(1.5, 2)
      const one = (bt, blend) => {
        const mt = data.mats[bt.mat]; gl.uniform4f(u.uColor, mt.col[0], mt.col[1], mt.col[2], mt.col[3]); gl.uniform3f(u.uEmis, mt.emis[0], mt.emis[1], mt.emis[2])
        gl.uniform1f(u.uSpec, .18 * clamp(mt.gloss, 0, 1)); gl.uniform1f(u.uShin, 8 + 90 * Math.pow(clamp(mt.gloss, 0, 1), 1.5))
        const t = gpu.tex[bt.mat]; gl.uniform1f(u.uHasTex, t ? 1 : 0); if (t) gl.bindTexture(gl.TEXTURE_2D, t)
        gl.uniform1f(u.uCut, mt.mode === 'MASK' && !blend ? mt.cut : -1)
        gl.drawElements(gl.TRIANGLES, bt.count, gl.UNSIGNED_INT, bt.start * 4)
      }
      const isBlend = bt => data.mats[bt.mat].mode === 'BLEND' && S.style !== 'clay'
      if (S.style === 'xray') { gl.enable(gl.BLEND); gl.depthMask(false); for (const bt of data.batches) one(bt, true); gl.depthMask(true); gl.disable(gl.BLEND) }
      else {
        for (const bt of data.batches) if (!isBlend(bt)) one(bt, false)
        gl.enable(gl.BLEND); gl.depthMask(false); for (const bt of data.batches) if (isBlend(bt)) one(bt, true); gl.depthMask(true); gl.disable(gl.BLEND)
      }
      gl.disable(gl.POLYGON_OFFSET_FILL)
    }
    function drawLines(vp, arr, mode, tint, fade) {
      const P = gpu.flat, u = P.u; gl.useProgram(P.p); gl.uniformMatrix4fv(u.uVP, false, new Float32Array(vp)); gl.uniform4fv(u.uTint, tint)
      gl.uniform1f(u.uFadeR, fade ? gpu.gridR : 0); if (fade) gl.uniform3fv(u.uFade, gpu.gridC)
      gl.bindVertexArray(gpu.vaoL); gl.bindBuffer(gl.ARRAY_BUFFER, gpu.lineBuf); gl.bufferData(gl.ARRAY_BUFFER, arr, gl.DYNAMIC_DRAW); gl.drawArrays(mode, 0, arr.length / 7)
    }
    function draw() {
      if (lost || dead) return
      resize(); VP = viewProj(cam); IVP = M4.inv(VP)
      gl.bindFramebuffer(gl.FRAMEBUFFER, null); gl.viewport(0, 0, W, H); gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT)
      gl.enable(gl.DEPTH_TEST); gl.depthFunc(gl.LEQUAL); gl.blendFuncSeparate(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA, gl.ONE, gl.ONE_MINUS_SRC_ALPHA); gl.disable(gl.CULL_FACE)
      const eye = eyeOf(cam), b = basis(cam), c = secPlane()
      if (S.grid && S.style !== 'wire') { gl.enable(gl.BLEND); gl.depthMask(false); drawLines(VP, gpu.gridBuf, gl.LINES, S.light ? [0, 0, 0, .16] : [1, 1, 1, .13], true); gl.depthMask(true); gl.disable(gl.BLEND) }
      if (S.style !== 'wire') drawFaces(VP, eye, b)
      // plano de corte
      if (S.sec.on && S.sec.show) {
        const a = S.sec.axis, o = [0, 1, 2].filter(i => i !== a), v = mn[a] + (mx[a] - mn[a]) * S.sec.t, pad = diag * .02
        const q = (i, j) => { const p = [0, 0, 0]; p[a] = v; p[o[0]] = i ? mx[o[0]] + pad : mn[o[0]] - pad; p[o[1]] = j ? mx[o[1]] + pad : mn[o[1]] - pad; return p }
        const p00 = q(0, 0), p10 = q(1, 0), p11 = q(1, 1), p01 = q(0, 1), cf = [.86, .55, .38], row = (p, al) => [...p, cf[0], cf[1], cf[2], al]
        gl.enable(gl.BLEND); gl.depthMask(false)
        drawLines(VP, new Float32Array([...row(p00, .12), ...row(p10, .12), ...row(p11, .12), ...row(p00, .12), ...row(p11, .12), ...row(p01, .12)]), gl.TRIANGLES, [1, 1, 1, 1], false)
        gl.depthMask(true); gl.disable(gl.DEPTH_TEST)
        drawLines(VP, new Float32Array([...row(p00, .9), ...row(p10, .9), ...row(p10, .9), ...row(p11, .9), ...row(p11, .9), ...row(p01, .9), ...row(p01, .9), ...row(p00, .9)]), gl.LINES, [1, 1, 1, 1], false)
        gl.enable(gl.DEPTH_TEST); gl.disable(gl.BLEND)
      }
      // aristas
      if ((S.edges || S.style === 'wire') && gpu.nEdges) {
        const P = gpu.edge, u = P.u, col = edgeColor(); gl.useProgram(P.p); gl.uniformMatrix4fv(u.uVP, false, new Float32Array(VP)); gl.uniform2f(u.uView, W, H); gl.uniform1f(u.uWidth, 1.35 * dpr)
        gl.uniform4f(u.uColor, col[0], col[1], col[2], col[3]); gl.uniform4f(u.uClip, c[0], c[1], c[2], c[3]); gl.uniform1f(u.uClipOn, S.sec.on ? 1 : 0)
        gl.enable(gl.BLEND); gl.depthMask(false); if (S.style === 'wire') gl.disable(gl.DEPTH_TEST)
        gl.bindVertexArray(gpu.vaoE); gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, gpu.nEdges)
        gl.depthMask(true); gl.enable(gl.DEPTH_TEST); gl.disable(gl.BLEND)
      }
      gl.bindVertexArray(null)
      updateCube(); updateOverlay()
    }
    function frame(t) {
      raf = 0; if (dead) return
      const dt = Math.min(.1, (t - lastT) / 1000 || .016); lastT = t
      const k = 1 - Math.exp(-dt * 13); let moving = false
      for (const key of ['tx', 'ty', 'tz', 'dist', 'yaw', 'pitch']) {
        const d = goal[key] - cam[key], tol = key === 'dist' ? goal.dist * 1e-4 : key === 'yaw' || key === 'pitch' ? 1e-4 : cam.dist * 1e-5
        if (Math.abs(d) > tol) { cam[key] += d * k; moving = true } else cam[key] = goal[key]
      }
      draw(); if (moving) invalidate()
    }
    function invalidate() { if (!raf && !dead) raf = requestAnimationFrame(frame) }

    /* ---------- cubo de vistas ---------- */
    function updateCube() {
      const v = M4.look(eyeOf(cam), [cam.tx, cam.ty, cam.tz]), sgn = [1, -1, 1], m = []
      for (let j = 0; j < 3; j++) { for (let i = 0; i < 3; i++) m.push((sgn[i] * sgn[j] * v[j * 4 + i]).toFixed(5)); m.push(0) }
      m.push(0, 0, 0, 1); cubeEl.style.transform = 'matrix3d(' + m.join(',') + ')'
    }

    /* ---------- medición ---------- */
    const fmtLen = d => { const m = d * unit; return (m >= 1 ? m.toLocaleString('es', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' m' : m >= .01 ? (m * 100).toLocaleString('es', { maximumFractionDigits: 1 }) + ' cm' : (m * 1000).toLocaleString('es', { maximumFractionDigits: 1 }) + ' mm') }
    const project = p => { if (!VP) return null; const q = M4.xf(VP, p[0], p[1], p[2]); if (q[3] <= 0 || q[2] < -q[3]) return null; return [(q[0] / q[3] * .5 + .5) * cssW, (1 - (q[1] / q[3] * .5 + .5)) * cssH] }
    function updateOverlay() {
      if (!S.meas.length && !S.pend) { if (ov.innerHTML) ov.innerHTML = ''; return }
      let h = ''
      const seg = (a, b, live) => {
        const A = project(a), B = project(b); if (!A || !B) return ''
        const d = Math.hypot(a[0] - b[0], a[1] - b[1], a[2] - b[2]), tx = (A[0] + B[0]) / 2, ty = (A[1] + B[1]) / 2, txt = fmtLen(d), w = txt.length * 7.4 + 14
        return `<line x1="${A[0]}" y1="${A[1]}" x2="${B[0]}" y2="${B[1]}" class="${live ? 'live' : ''}"/><circle cx="${A[0]}" cy="${A[1]}" r="4"/><circle cx="${B[0]}" cy="${B[1]}" r="4"/><g transform="translate(${tx} ${ty})"><rect x="${-w / 2}" y="-12" width="${w}" height="24" rx="12"/><text y="4.500" text-anchor="middle">${txt}</text></g>`
      }
      for (const m of S.meas) h += seg(m[0], m[1], false)
      if (S.pend) { const A = project(S.pend); if (S.hover) h += seg(S.pend, S.hover, true); else if (A) h += `<circle cx="${A[0]}" cy="${A[1]}" r="4"/>` }
      ov.setAttribute('viewBox', `0 0 ${cssW} ${cssH}`); ov.innerHTML = h
    }
    function chipText() {
      const last = S.meas[S.meas.length - 1]
      if (S.tool !== 'measure' && !S.meas.length) { chip.hidden = true; return }
      chip.hidden = false
      if (S.tool === 'measure' && S.pend) chip.innerHTML = 'Medir: toca el segundo punto'
      else if (last) { const d = [0, 1, 2].map(i => Math.abs(last[0][i] - last[1][i])); chip.innerHTML = `<b>${fmtLen(Math.hypot(...d))}</b><span>ΔX ${fmtLen(d[0])} · ΔZ ${fmtLen(d[2])} · Alto ${fmtLen(d[1])}</span><button type="button" class="v3d__txt" data-clr>Borrar medidas</button>` }
      else chip.innerHTML = 'Medir: toca el primer punto'
    }
    chip.addEventListener('click', e => { if (e.target.closest('[data-clr]')) { S.meas = []; S.pend = null; chipText(); invalidate() } })

    /* ---------- herramientas / estados de UI ---------- */
    const setPressed = (sel, on) => root.querySelectorAll(sel).forEach(b => b.setAttribute('aria-pressed', String(on(b))))
    function setTool(t) {
      S.tool = t; setPressed('[data-tool]', b => b.dataset.tool === t); cv.dataset.tool = t
      if (t !== 'measure') { S.pend = null; S.hover = null }
      chipText(); invalidate()
    }
    function setStyle(s) { S.style = s; setPressed('[data-style]', b => b.dataset.style === s); invalidate() }
    function setOrtho(o) { S.ortho = o; const p = $(root, '[data-proj]'); p.textContent = o ? 'Paralela' : 'Perspectiva'; p.setAttribute('aria-pressed', String(o)); goal.dist = cam.dist = clamp(cam.dist, minDist, maxDist); invalidate() }
    function setSec(on) { S.sec.on = on; $(root, '[data-panel]').hidden = !on; $(root, '[data-sec]').setAttribute('aria-pressed', String(on)); invalidate() }

    root.querySelectorAll('[data-tool]').forEach(b => b.onclick = () => setTool(b.dataset.tool))
    root.querySelectorAll('[data-view]').forEach(b => b.onclick = () => goView(b.dataset.view))
    root.querySelectorAll('[data-face]').forEach(b => b.onclick = () => goView(b.dataset.face))
    root.querySelectorAll('[data-style]').forEach(b => b.onclick = () => setStyle(b.dataset.style))
    $(root, '[data-fit]').onclick = () => setView(goal.yaw, goal.pitch)
    $(root, '[data-proj]').onclick = () => { setOrtho(!S.ortho); setView(goal.yaw, goal.pitch) }
    $(root, '[data-sec]').onclick = () => setSec(!S.sec.on)
    $(root, '[data-soff]').onclick = () => setSec(false)
    $(root, '[data-sl]').oninput = e => { S.sec.t = e.target.value / 1000; invalidate() }
    $(root, '[data-sflip]').onchange = e => { S.sec.flip = e.target.checked; invalidate() }
    $(root, '[data-sshow]').onchange = e => { S.sec.show = e.target.checked; invalidate() }
    root.querySelectorAll('[data-ax]').forEach(b => b.onclick = () => { S.sec.axis = +b.dataset.ax; setPressed('[data-ax]', x => x === b); invalidate() })
    root.querySelectorAll('[data-tg]').forEach(b => b.onclick = () => {
      const k = b.dataset.tg; if (k === 'edges') S.edges = !S.edges; else if (k === 'grid') S.grid = !S.grid; else { S.light = !S.light; root.classList.toggle('is-light', S.light) }
      b.setAttribute('aria-pressed', String(k === 'edges' ? S.edges : k === 'grid' ? S.grid : S.light)); invalidate()
    })

    /* ---------- punteros ---------- */
    const ptrs = new Map(); let drag = null, pinch = null, lastTap = { t: 0, x: 0, y: 0 }, wheelAt = 0, wheelP = null, hoverQ = 0
    const rel = e => { const r = cv.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top] }
    const upp = () => 2 * goal.dist * Math.tan(FOV / 2) / cssH
    function panBy(dx, dy) { const b = basis(goal), k = upp(); for (let i = 0; i < 3; i++) goal['t' + 'xyz'[i]] += -b.r[i] * dx * k + b.u[i] * dy * k }
    cv.addEventListener('contextmenu', e => e.preventDefault())
    cv.addEventListener('pointerdown', e => {
      cv.setPointerCapture(e.pointerId); ptrs.set(e.pointerId, { x: e.clientX, y: e.clientY }); cv.focus({ preventScroll: true })
      if (ptrs.size === 2) { const [a, b] = [...ptrs.values()], r = cv.getBoundingClientRect(); pinch = { d: Math.hypot(a.x - b.x, a.y - b.y), cx: (a.x + b.x) / 2, cy: (a.y + b.y) / 2, P: anchorAt((a.x + b.x) / 2 - r.left, (a.y + b.y) / 2 - r.top) }; drag = null; return }
      if (ptrs.size > 2) return
      let mode = S.tool
      if (e.pointerType === 'mouse') {
        if (e.button === 2 || (e.button === 0 && e.shiftKey)) mode = 'pan'; else if (e.button === 1) { mode = 'orbit'; e.preventDefault() } else if (e.button !== 0) return; else if (e.ctrlKey || e.metaKey) mode = 'zoom'
      }
      const [x, y] = rel(e); drag = { mode, id: e.pointerId, x0: e.clientX, y0: e.clientY, x: e.clientX, y: e.clientY, moved: false, cx0: x, cy0: y, P: mode === 'zoom' ? anchorAt(x, y) : null }
      if (mode === 'window') { zr.hidden = false; Object.assign(zr.style, { left: x + 'px', top: y + 'px', width: '0px', height: '0px' }) }
    })
    cv.addEventListener('pointermove', e => {
      const p = ptrs.get(e.pointerId)
      if (!p) { if (S.tool === 'measure' && S.pend && e.pointerType === 'mouse') { const [x, y] = rel(e); cancelAnimationFrame(hoverQ); hoverQ = requestAnimationFrame(() => { S.hover = pick(x, y); invalidate() }) } return }
      p.x = e.clientX; p.y = e.clientY
      if (pinch && ptrs.size === 2) {
        const [a, b] = [...ptrs.values()], d = Math.hypot(a.x - b.x, a.y - b.y), cx = (a.x + b.x) / 2, cy = (a.y + b.y) / 2
        if (d > 4 && pinch.d > 4) zoomAbout(pinch.d / d, pinch.P); panBy(cx - pinch.cx, cy - pinch.cy); pinch.d = d; pinch.cx = cx; pinch.cy = cy; sync(); return
      }
      if (!drag || drag.id !== e.pointerId) return
      const dx = e.clientX - drag.x, dy = e.clientY - drag.y; drag.x = e.clientX; drag.y = e.clientY
      if (Math.hypot(e.clientX - drag.x0, e.clientY - drag.y0) > 4) drag.moved = true
      if (drag.mode === 'orbit') { goal.yaw -= dx * .0072; goal.pitch = clamp(goal.pitch + dy * .0072, -PITCH_MAX, PITCH_MAX); sync() }
      else if (drag.mode === 'pan') { panBy(dx, dy); sync() }
      else if (drag.mode === 'zoom') { zoomAbout(Math.exp(dy * .006), drag.P || [goal.tx, goal.ty, goal.tz]); sync() }
      else if (drag.mode === 'window') { const [x, y] = rel(e); Object.assign(zr.style, { left: Math.min(x, drag.cx0) + 'px', top: Math.min(y, drag.cy0) + 'px', width: Math.abs(x - drag.cx0) + 'px', height: Math.abs(y - drag.cy0) + 'px' }) }
    })
    const endPtr = e => {
      if (!ptrs.has(e.pointerId)) return; ptrs.delete(e.pointerId); if (ptrs.size < 2) pinch = null
      const d = drag; if (!d || d.id !== e.pointerId) return; drag = null; zr.hidden = true
      const [x, y] = rel(e)
      if (d.mode === 'window' && e.type === 'pointerup') {
        const w = Math.abs(x - d.cx0), h = Math.abs(y - d.cy0)
        if (w > 8 && h > 8) {
          const mx0 = (x + d.cx0) / 2, my0 = (y + d.cy0) / 2, P = anchorAt(mx0, my0), f = basis(goal).b, depth = Math.max((P[0] - eyeOf(goal)[0]) * -f[0] + (P[1] - eyeOf(goal)[1]) * -f[1] + (P[2] - eyeOf(goal)[2]) * -f[2], goal.dist * .05)
          const sc = Math.max(w / cssW, h / cssH); goal.tx = P[0]; goal.ty = P[1]; goal.tz = P[2]; goal.dist = clamp((S.ortho ? goal.dist : depth) * sc * 1.04, minDist, maxDist); invalidate()
        }
        return
      }
      if (d.moved || e.type !== 'pointerup') return
      if (d.mode === 'measure') {
        const P = pick(x, y); if (!P) { ui.hint('Toca sobre el modelo para medir.'); return }
        if (!S.pend) { S.pend = P; S.hover = null } else { S.meas.push([S.pend, P]); S.pend = null; S.hover = null }
        chipText(); invalidate(); return
      }
      const now = performance.now()
      if (now - lastTap.t < 340 && Math.hypot(e.clientX - lastTap.x, e.clientY - lastTap.y) < 26) {
        lastTap.t = 0; const P = pick(x, y)
        if (P) { goal.tx = P[0]; goal.ty = P[1]; goal.tz = P[2]; goal.dist = clamp(goal.dist * .5, minDist, maxDist); invalidate() } else setView(goal.yaw, goal.pitch)
      } else lastTap = { t: now, x: e.clientX, y: e.clientY }
    }
    cv.addEventListener('pointerup', endPtr); cv.addEventListener('pointercancel', endPtr)
    cv.addEventListener('wheel', e => {
      e.preventDefault(); const [x, y] = rel(e), now = performance.now()
      const dy = e.deltaMode === 1 ? e.deltaY * 16 : e.deltaMode === 2 ? e.deltaY * 400 : e.deltaY
      if (e.shiftKey) { panBy(-dy * .5, 0); invalidate(); return }
      if (now - wheelAt > 220 || !wheelP) wheelP = anchorAt(x, y)
      wheelAt = now; zoomAbout(Math.exp(clamp(dy, -240, 240) * (e.ctrlKey ? .01 : .0016)), wheelP); invalidate()
    }, { passive: false })

    /* ---------- teclado ---------- */
    const onKey = e => {
      if (dead || !root.isConnected || e.altKey || e.ctrlKey || e.metaKey) return
      if (e.target && /^(INPUT|SELECT|TEXTAREA)$/.test(e.target.tagName) && e.key !== 'Escape') return
      const k = e.key.toLowerCase(), tools = { o: 'orbit', p: 'pan', z: 'zoom', w: 'win', m: 'measure' }, views = { 0: 'iso', 1: 'top', 2: 'front', 3: 'right', 4: 'back', 5: 'left' }
      if (k === 'escape') { if (document.fullscreenElement) return; if (S.tool !== 'orbit') setTool('orbit'); else ui.onClose && ui.onClose() }
      else if (tools[k]) setTool(tools[k]); else if (views[k]) goView(views[k]); else if (k === 'f') setView(goal.yaw, goal.pitch); else if (k === 's') setSec(!S.sec.on)
      else if (k === 'arrowleft') { goal.yaw += .12; sync() } else if (k === 'arrowright') { goal.yaw -= .12; sync() }
      else if (k === 'arrowup') { goal.pitch = clamp(goal.pitch - .12, -PITCH_MAX, PITCH_MAX); sync() } else if (k === 'arrowdown') { goal.pitch = clamp(goal.pitch + .12, -PITCH_MAX, PITCH_MAX); sync() }
      else if (k === '+' || k === '=') { zoomAbout(.8, [goal.tx, goal.ty, goal.tz]); invalidate() } else if (k === '-') { zoomAbout(1.25, [goal.tx, goal.ty, goal.tz]); invalidate() }
      else if (k === 'delete' || k === 'backspace') { S.meas = []; S.pend = null; chipText(); invalidate() } else return
      e.preventDefault(); e.stopPropagation()
    }
    document.addEventListener('keydown', onKey, true)
    const ro = new ResizeObserver(() => invalidate()); ro.observe(stage)
    const onFs = () => $(root, '[data-fs]').setAttribute('aria-label', document.fullscreenElement ? 'Salir de pantalla completa' : 'Pantalla completa')
    document.addEventListener('fullscreenchange', onFs)

    setTool('orbit'); resize(); setView(Math.PI / 4, .5); sync()
    return {
      // Captura estática (vista isométrica, sin grilla) sobre el mismo fondo del visor → data URL JPEG
      shot(w, h) {
        S.grid = false; S.edges = true
        resize(); setView(Math.PI / 4, .5); Object.assign(cam, goal); draw()
        const out = document.createElement('canvas'); out.width = w; out.height = h
        const c = out.getContext('2d'), R = Math.hypot(w / 2, h * .62), g = c.createRadialGradient(w * .5, h * .38, 0, w * .5, h * .38, R)
        g.addColorStop(0, '#3d352f'); g.addColorStop(.85, '#14110f'); g.addColorStop(1, '#14110f')
        c.fillStyle = g; c.fillRect(0, 0, w, h); c.drawImage(cv, 0, 0, w, h)
        return out.toDataURL('image/jpeg', .88)
      },
      destroy() {
        dead = true; cancelAnimationFrame(raf); cancelAnimationFrame(hoverQ); ro.disconnect(); document.removeEventListener('keydown', onKey, true); document.removeEventListener('fullscreenchange', onFs)
        try { const x = gl.getExtension('WEBGL_lose_context'); x && x.loseContext() } catch (e) {}
      }
    }
  }

  /* Miniatura del modelo: lo procesa fuera de pantalla y devuelve un data URL JPEG (lo usa el panel admin al subir el .glb).
     src: File/Blob o URL. Lanza un error si el navegador no admite WebGL 2 o el archivo no se puede leer. */
  async function snapshot(src, o = {}) {
    const w = o.w || 1600, h = o.h || 1000, d = Math.min(window.devicePixelRatio || 1, 2), isBlob = typeof Blob !== 'undefined' && src instanceof Blob
    let ui = null, eng = null
    try {
      const url = isBlob ? URL.createObjectURL(src) : src
      let buf; try { buf = await fetchBytes(url, isBlob ? src.size : 0, () => {}) } finally { if (isBlob) URL.revokeObjectURL(url) }
      const data = await parseModel(buf, () => {})
      await yieldUI()
      ui = buildUI({ title: 'Miniatura', ghost: { w: w / d, h: h / d } })
      eng = engine(ui, data, { unit: o.unit || 'm', ghost: true })
      if (!eng.shot) throw new Error('Tu navegador no admite 3D (WebGL 2).')
      return eng.shot(w, h)
    } finally { if (eng) eng.destroy(); if (ui) ui.destroy() }
  }

  window.CSViewer = { open, snapshot }
})()
