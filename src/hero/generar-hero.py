"""Genera includes/hero-draw.svg — interior corporativo dibujado con perspectiva real (1 punto de fuga).
Mini motor 3D: cámara en (0, 1.45, 0) mirando +z. Los objetos se dibujan de lejos a cerca; cada uno
lleva relleno sólido (oculta lo de atrás) + sus líneas (que se "dibujan" con CSS)."""
import math, random, sys

F, CX, CY, CAM = 787.5, 1000.0, 330.0, 1.45
XL, XR, Y1, ZN, ZF = -3.2, 3.2, 3.0, 2.0, 9.0
out, SL = [], 0

def P(x, y, z): return (CX + F * x / z, CY - F * (y - CAM) / z)
def n(v): return str(int(round(v)))
def pt(p): return f"{n(p[0])} {n(p[1])}"
def poly(ps, close=True): return "M" + "L".join(pt(p) for p in ps) + ("Z" if close else "")
def line(a, b): return f"M{pt(a)}L{pt(b)}"

def shade(hx, k):
    r, g, b = int(hx[1:3], 16), int(hx[3:5], 16), int(hx[5:7], 16)
    c = lambda v: max(0, min(255, int(round(v * k))))
    return f"#{c(r):02x}{c(g):02x}{c(b):02x}"

def FILL(slot, color, d): out.append(f'<path class="f d{slot}" fill="{color}" d="{d}"/>')
def LN(cls, slot, d): out.append(f'<path class="{cls} d{slot}" pathLength="1" d="{d}"/>')
def TXT(slot, x, y, s, anchor="middle"): out.append(f'<text class="tx d{slot}" x="{n(x)}" y="{n(y)}" text-anchor="{anchor}">{s}</text>')

def ell(cx, cy, rx, ry): return f"M{n(cx - rx)} {n(cy)}a{n(rx)} {n(ry)} 0 1 0 {n(2 * rx)} 0a{n(rx)} {n(ry)} 0 1 0 {n(-2 * rx)} 0"
def ring(x, y, z, r):   # círculo horizontal en 3D → elipse en pantalla
    c = P(x, y, z); return c, F * r / z, abs(F * (y - CAM) * r / (z * z))

def box(x0, x1, y0, y1, z0, z1, base, slot, w="l", fill_slot=None, grain=None):
    """Caja alineada a los ejes, solo caras visibles, con relleno y contorno."""
    fs = slot + 5 if fill_slot is None else fill_slot
    faces = []
    faces.append(("f", [(x0, y0, z0), (x1, y0, z0), (x1, y1, z0), (x0, y1, z0)]))
    if CAM > y1: faces.append(("t", [(x0, y1, z0), (x1, y1, z0), (x1, y1, z1), (x0, y1, z1)]))
    if CAM < y0: faces.append(("t", [(x0, y0, z0), (x1, y0, z0), (x1, y0, z1), (x0, y0, z1)]))
    if x0 > 0: faces.append(("s", [(x0, y0, z0), (x0, y0, z1), (x0, y1, z1), (x0, y1, z0)]))
    if x1 < 0: faces.append(("s", [(x1, y0, z0), (x1, y0, z1), (x1, y1, z1), (x1, y1, z0)]))
    k = {"f": 1.0, "t": 1.22, "s": 0.8}
    # orden: laterales, tapa, frente
    for kind in ("s", "t", "f"):
        ds = [poly([P(*q) for q in f]) for kk, f in faces if kk == kind]
        if ds: FILL(fs, shade(base, k[kind]), "".join(ds))
    LN(w, slot, "".join(poly([P(*q) for q in f]) for _, f in faces))

def cyl(cx, cz, y0, y1, r0, r1, base, slot, w="l", glow=None):
    """Cilindro/cono vertical (macetas, pantallas de lámpara, jarrones)."""
    (tc, trx, try_), (bc, brx, bry) = ring(cx, y1, cz, r1), ring(cx, y0, cz, r0)
    side = poly([(tc[0] - trx, tc[1]), (tc[0] + trx, tc[1]), (bc[0] + brx, bc[1]), (bc[0] - brx, bc[1])])
    FILL(slot + 5, shade(base, .9), side + ell(bc[0], bc[1], brx, bry))
    FILL(slot + 5, shade(base, 1.2) if glow is None else glow, ell(tc[0], tc[1], trx, try_) if CAM > y1 else ell(bc[0], bc[1], brx, bry))
    d = line((tc[0] - trx, tc[1]), (bc[0] - brx, bc[1])) + line((tc[0] + trx, tc[1]), (bc[0] + brx, bc[1]))
    d += ell(tc[0], tc[1], trx, try_) + f"M{n(bc[0] - brx)} {n(bc[1])}A{n(brx)} {n(bry)} 0 0 0 {n(bc[0] + brx)} {n(bc[1])}"
    LN(w, slot, d)

# ---------------------------------------------------------------------------------------- definiciones
out.append('<defs>'
  '<clipPath id="hc"><rect width="1600" height="760"/></clipPath>'
  '<linearGradient id="hw" x1="0" x2="1"><stop offset="0" stop-color="#a8734f" stop-opacity=".85"/><stop offset="1" stop-color="#4f3322" stop-opacity=".8"/></linearGradient>'
  '<linearGradient id="hw2" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#a06a44" stop-opacity=".75"/><stop offset="1" stop-color="#5e3d27" stop-opacity=".6"/></linearGradient>'
  '<linearGradient id="hfl" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#f3ede4" stop-opacity=".2"/><stop offset="1" stop-color="#f3ede4" stop-opacity=".03"/></linearGradient>'
  '<linearGradient id="hwin" x1="0" x2="1"><stop offset="0" stop-color="#cfe0ea" stop-opacity=".30"/><stop offset="1" stop-color="#cfe0ea" stop-opacity=".05"/></linearGradient>'
  '<radialGradient id="hlamp"><stop offset="0" stop-color="#f0b57a" stop-opacity=".5"/><stop offset="1" stop-color="#f0b57a" stop-opacity="0"/></radialGradient>'
  '</defs><g clip-path="url(#hc)">')

# ---------------------------------------------------------------------------------------- guías de plano (azul/terracota)
LN("c", 0, "M0 330H1600")
for (x, y) in [(0, 120), (0, 600), (1600, 90), (1600, 620)]: LN("c", 1, f"M1000 330L{x} {y}")
LN("c", 1, "M380 330A620 620 0 0 1 1620 330")
LN("c", 2, "M600 330A400 400 0 0 0 1400 330")
LN("c", 1, "".join(f"M{x} 0v12" for x in range(100, 1600, 100)))
LN("c", 2, ell(1000, 330, 7, 7) + "M986 330h28M1000 316v28")

# ---------------------------------------------------------------------------------------- carcasa del cuarto
BW = [P(XL, 0, ZF), P(XR, 0, ZF), P(XR, Y1, ZF), P(XL, Y1, ZF)]
FILL(8, "url(#hfl)", poly([P(XL, 0, ZF), P(XR, 0, ZF), P(XR, 0, ZN), P(XL, 0, ZN)]))
FILL(8, "rgba(0,0,0,.2)", poly([P(XL, Y1, ZF), P(XR, Y1, ZF), P(XR, Y1, ZN), P(XL, Y1, ZN)]))
FILL(8, "rgba(243,237,228,.04)", poly([P(XL, 0, ZF), P(XL, Y1, ZF), P(XL, Y1, ZN), P(XL, 0, ZN)]))
FILL(8, "rgba(243,237,228,.055)", poly(BW))
FILL(9, "url(#hw)", poly([P(XR, 0, ZF), P(XR, Y1, ZF), P(XR, Y1, ZN), P(XR, 0, ZN)]))
LN("b", 2, poly(BW))
for (x, y) in [(XL, 0), (XR, 0), (XL, Y1), (XR, Y1)]: LN("b", 3, line(P(x, y, ZF), P(x, y, ZN)))
# juntas del piso (porcelanato 80 cm)
LN("t x", 4, "".join(line(P(x, 0, ZF), P(x, 0, ZN)) for x in [-3.2 + 0.8 * i for i in range(1, 8)]))
LN("t x", 5, "".join(line(P(XL, 0, z), P(XR, 0, z)) for z in [2.4 + 0.8 * i for i in range(0, 9)] if z < ZF))
# zócalos
LN("t", 5, line(P(XL, .1, ZF), P(XL, .1, ZN)) + line(P(XR, .1, ZF), P(XR, .1, ZN)) + line(P(XL, .1, ZF), P(XR, .1, ZF)))
# cielo raso: bandeja con luz LED + luminarias empotradas
LN("l", 4, poly([P(-2.5, Y1, 4.0), P(2.5, Y1, 4.0), P(2.5, Y1, 8.6), P(-2.5, Y1, 8.6)]))
LN("w", 6, poly([P(-2.35, Y1, 4.2), P(2.35, Y1, 4.2), P(2.35, Y1, 8.4), P(-2.35, Y1, 8.4)]))
LN("t", 5, line(P(XL, 2.82, ZF), P(XL, 2.82, ZN)) + line(P(XR, 2.82, ZF), P(XR, 2.82, ZN)) + line(P(XL, 2.82, ZF), P(XR, 2.82, ZF)))
dl = ""
for z in (4.8, 5.9, 7.0, 8.0):
    for x in (-1.5, 0, 1.5):
        c, rx, ry = ring(x, Y1, z, .09); dl += ell(c[0], c[1], rx, ry)
LN("t", 6, dl)

# ---------------------------------------------------------------------------------------- muro de fondo
FILL(10, "url(#hw2)", poly([P(-0.5, 0, ZF), P(XR, 0, ZF), P(XR, Y1, ZF), P(-0.5, Y1, ZF)]))
LN("l", 7, line(P(-0.5, 0, ZF), P(-0.5, Y1, ZF)))
LN("t x", 8, "".join(line(P(-0.5, y, ZF), P(XR, y, ZF)) for y in [0.3 * i for i in range(1, 10)]))
# TV, mueble flotante, repisas
box(0.55, 2.15, 1.1, 1.95, 8.9, 9.0, "#2b2622", 9, "b")
box(0.45, 2.3, 0.28, 0.62, 8.55, 9.0, "#6b452b", 9, "l")
LN("t", 9, "".join(line(P(x, .28, 8.55), P(x, .62, 8.55)) for x in (0.45 + 1.85 / 3 * i for i in (1, 2))))
for i, y in enumerate((1.25, 1.65, 2.05)): box(2.4, 3.1, y, y + .04, 8.6, 9.0, "#7a5236", 10 + i, "l")
box(2.55, 2.75, 1.29, 1.53, 8.75, 8.95, "#8c8173", 11, "t")
box(2.8, 2.98, 1.69, 1.93, 8.75, 8.95, "#5c4a3a", 11, "t")
# escalera flotante contra el muro izquierdo (peldaños en voladizo)
for i in range(8):
    x0 = -3.05 + 0.27 * i
    box(x0, x0 + .27, .24 * (i + 1), .24 * (i + 1) + .06, 8.05, 9.0, "#7a6f65", 10 + i // 2, "l", fill_slot=11 + i // 2)
glass = poly([P(-3.05, .30, 8.05), P(-0.89, 1.98, 8.05), P(-0.89, 2.88, 8.05), P(-3.05, 1.20, 8.05)])
FILL(13, "rgba(207,224,234,.10)", glass); LN("t", 13, glass)
LN("l", 14, line(P(-3.05, 1.2, 8.05), P(-0.89, 2.88, 8.05)))

# ---------------------------------------------------------------------------------------- muro izquierdo: ventanal y cortinas
Z0, Z1, W0, W1 = 3.9, 8.6, .55, 2.75
win = poly([P(XL, W0, Z0), P(XL, W0, Z1), P(XL, W1, Z1), P(XL, W1, Z0)])
FILL(14, "url(#hwin)", win)
rnd = random.Random(7); sky = []; z = Z0
while z < Z1 - .2:
    w = rnd.uniform(.25, .6); h = rnd.uniform(.25, 1.0); zz = min(z + w, Z1)
    sky += [(z, W0 + h), (zz, W0 + h)]; z = zz
sky_d = "M" + pt(P(XL, W0, Z0)) + "".join("L" + pt(P(XL, y, zz)) for zz, y in sky) + "L" + pt(P(XL, W0, Z1))
LN("t x", 14, sky_d)
LN("b", 12, win)
LN("l", 13, poly([P(XL, W0 + .06, Z0 + .06), P(XL, W0 + .06, Z1 - .06), P(XL, W1 - .06, Z1 - .06), P(XL, W1 - .06, Z0 + .06)]))
LN("l", 13, "".join(line(P(XL, W0, zz), P(XL, W1, zz)) for zz in [Z0 + (Z1 - Z0) / 4 * i for i in (1, 2, 3)]) + line(P(XL, 1.95, Z0), P(XL, 1.95, Z1)))
cur = ""
for i in range(6):
    zz = 3.55 + .05 * i; cur += f"M{pt(P(-3.12, 2.98, zz))}Q{pt(P(-3.1 + (.04 if i % 2 else -.03), 1.5, zz))} {pt(P(-3.12, .03, zz))}"
LN("t x", 14, cur)
LN("l", 14, line(P(-3.12, 2.98, 3.5), P(-3.12, 2.98, 3.9)))

# ---------------------------------------------------------------------------------------- muro derecho: listones de madera y aparador
LN("t x", 12, "".join(line(P(XR, .1, z), P(XR, 2.9, z)) for z in [3.2 + .12 * i for i in range(0, 49)] if z < ZF))
LN("l", 12, line(P(XR, .1, ZF), P(XR, .1, 3.2)) + line(P(XR, 2.9, ZF), P(XR, 2.9, 3.2)))
box(2.55, 3.15, .3, .82, 5.3, 7.7, "#6b452b", 13, "l")
LN("t", 14, "".join(line(P(2.55, .3, z), P(2.55, .82, z)) for z in [5.3 + 2.4 / 3 * i for i in (1, 2)]) + "".join(f"M{pt(P(2.55, .56, z - .05))}h6" for z in (5.9, 6.1)))
LN("t", 14, "".join(line(P(2.55, .3, z), P(2.55, .1, z)) for z in (5.4, 7.6)))
cyl(2.85, 6.5, .82, 1.12, .05, .08, "#8c8173", 14, "t")

# ---------------------------------------------------------------------------------------- alfombra
RX0, RX1, RZ0, RZ1 = -1.9, 1.5, 3.7, 6.5
rug = poly([P(RX0, .005, RZ1), P(RX1, .005, RZ1), P(RX1, .005, RZ0), P(RX0, .005, RZ0)])
FILL(16, "#403730", rug); LN("l", 15, rug)
ins = .14
LN("t", 16, poly([P(RX0 + ins, .005, RZ1 - ins), P(RX1 - ins, .005, RZ1 - ins), P(RX1 - ins, .005, RZ0 + ins), P(RX0 + ins, .005, RZ0 + ins)]))
hatch = ""
for c in [RX0 + RZ0 + .55 * i for i in range(1, 11)]:     # diagonales x+z=c recortadas al rectángulo interior
    xa, xb, za, zb = RX0 + .3, RX1 - .3, RZ0 + .3, RZ1 - .3
    pts_ = [(x, c - x) for x in (xa, xb) if za <= c - x <= zb] + [(c - z, z) for z in (za, zb) if xa <= c - z <= xb]
    pts_ = sorted(set(pts_))
    if len(pts_) >= 2: hatch += line(P(pts_[0][0], .005, pts_[0][1]), P(pts_[-1][0], .005, pts_[-1][1]))
LN("t x", 17, hatch)

# ---------------------------------------------------------------------------------------- sofá (contra el muro izquierdo, mira hacia +x)
SC, SZ0, SZ1 = "#5a504a", 4.9, 7.1
box(-3.15, -2.25, .14, .45, SZ0, SZ1, SC, 15, "b")                       # base
box(-3.15, -2.88, .45, .98, SZ0 + .1, SZ1 - .1, SC, 16, "b")             # respaldo
box(-3.15, -2.25, .45, .72, SZ1 - .22, SZ1, SC, 16, "l")                 # brazo lejano
zs = [SZ0 + .22 + (SZ1 - SZ0 - .44) / 3 * i for i in range(4)]
for i in (2, 1, 0):                                                      # cojines: del fondo al frente
    box(-2.88, -2.27, .45, .58, zs[i] + .015, zs[i + 1] - .015, shade(SC, 1.08), 17 + (2 - i), "l")
    box(-2.88, -2.7, .58, 1.0, zs[i] + .03, zs[i + 1] - .03, shade(SC, 1.04), 17 + (2 - i), "l")
box(-3.15, -2.25, .45, .72, SZ0, SZ0 + .22, SC, 19, "b")                 # brazo cercano
box(-2.62, -2.5, .58, .98, 5.2, 5.65, "#8a7c6f", 20, "l")                # almohadón
box(-2.62, -2.5, .58, .92, 6.05, 6.45, "#9a5a40", 20, "l")
for z in (SZ0 + .05, SZ1 - .05): LN("t", 18, line(P(-2.3, .14, z), P(-2.3, 0, z)))

# ---------------------------------------------------------------------------------------- mesa de centro y poltrona
TX0, TX1, TZ0, TZ1 = -0.9, 0.35, 4.55, 5.25
for (x, z) in ((TX0 + .05, TZ1 - .05), (TX1 - .08, TZ1 - .05), (TX0 + .05, TZ0 + .05), (TX1 - .08, TZ0 + .05)):
    box(x, x + .04, 0, .36, z, z + .04, "#3a322c", 19, "t", fill_slot=21)
box(TX0 + .06, TX1 - .06, .12, .15, TZ0 + .06, TZ1 - .06, "#6b5340", 19, "t", fill_slot=21)
box(TX0, TX1, .36, .41, TZ0, TZ1, "#7a5236", 20, "b", fill_slot=21)
box(-0.75, -0.45, .41, .44, 4.7, 5.0, "#d8d0c4", 21, "t")
box(-0.74, -0.47, .44, .47, 4.72, 4.98, "#b3503a", 21, "t")
cyl(0.05, 4.9, .41, .74, .05, .07, "#8c8173", 22, "l")
# poltrona
AZ0, AZ1 = 4.3, 5.1
box(1.0, 1.75, .2, .46, AZ0, AZ1, SC, 21, "b")
box(1.55, 1.75, .46, .98, AZ0 + .1, AZ1 - .1, SC, 22, "b")
box(1.0, 1.75, .46, .7, AZ1 - .18, AZ1, SC, 22, "l")
box(1.0, 1.52, .46, .58, AZ0 + .18, AZ1 - .18, shade(SC, 1.08), 23, "l")
box(1.0, 1.75, .46, .7, AZ0, AZ0 + .18, SC, 23, "b")
for (x, z) in ((1.05, AZ0 + .06), (1.05, AZ1 - .1)): LN("t", 22, line(P(x, .2, z), P(x, 0, z)))

# ---------------------------------------------------------------------------------------- lámparas colgantes (dan la luz cálida)
for i, (x, z, ytop) in enumerate(((-0.55, 6.1, 2.15), (0.2, 6.5, 2.35), (0.95, 5.9, 1.95))):
    LN("t", 22 + i, line(P(x, Y1, z), P(x, ytop + .22, z)))
    cyl(x, z, ytop, ytop + .22, .22, .09, "#d8d0c4", 22 + i, "l", glow="#f0b57a")
FILL(25, "url(#hlamp)", ell(*P(0.2, 1.7, 6.2), 260, 190))

# ---------------------------------------------------------------------------------------- planta (primer plano derecho)
px, pz = 2.25, 4.7
cyl(px, pz, 0, .55, .17, .23, "#5c3a2d", 23, "b")
base = P(px, .55, pz); s = F / pz
rnd = random.Random(3)
for i, (dx, dy, bend) in enumerate(((-.5, 1.25, -.3), (.42, 1.4, .25), (-.15, 1.55, .1), (.62, .95, .2), (-.65, .9, -.2))):
    ex, ey = base[0] + dx * s, base[1] - dy * s
    c1 = (base[0] + bend * s, base[1] - dy * s * .45)
    c2 = (base[0] + (dx * .9 + bend) * s * .8, base[1] - dy * s * .85)
    LN("l", 24 + i % 2, f"M{pt(base)}C{pt(c1)} {pt(c2)} {pt((ex, ey))}")
    lv = ""
    for t in (.55, .75, 1.0):
        bx = (1 - t) ** 3 * base[0] + 3 * (1 - t) ** 2 * t * c1[0] + 3 * (1 - t) * t * t * c2[0] + t ** 3 * ex
        by = (1 - t) ** 3 * base[1] + 3 * (1 - t) ** 2 * t * c1[1] + 3 * (1 - t) * t * t * c2[1] + t ** 3 * ey
        for sd in (-1, 1):
            a = math.radians(-90 + sd * 55 + dx * 20); L = s * .15
            tx, ty = bx + math.cos(a) * L, by + math.sin(a) * L
            nx, ny = -math.sin(a) * L * .32, math.cos(a) * L * .32
            lv += f"M{pt((bx, by))}Q{pt(((bx + tx) / 2 + nx, (by + ty) / 2 + ny))} {pt((tx, ty))}Q{pt(((bx + tx) / 2 - nx, (by + ty) / 2 - ny))} {pt((bx, by))}Z"
    FILL(26, "rgba(154,79,54,.35)", lv); LN("t", 25 + i % 2, lv)

# ---------------------------------------------------------------------------------------- cotas y anotaciones de plano
dimy = 168
LN("c", 22, f"M720 {dimy}H1280M720 {dimy - 8}v16M1280 {dimy - 8}v16")
TXT(26, 1000, dimy - 10, "6.40 m")
LN("c", 23, ell(78, 656, 15, 15) + "M78 641V671M63 656h30")
TXT(27, 78, 700, "A", "middle")
LN("c", 24, "M1380 722H1530M1380 714v16M1455 718v8M1530 714v16")
TXT(28, 1455, 706, "0 · 1 · 2 m")
out.append('</g>')

svg = ('<svg class="hd" viewBox="0 0 1600 760" preserveAspectRatio="xMaxYMid slice" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">'
       + "".join(out) + '</svg>')
open(sys.argv[1], "w", encoding="utf8").write(svg)
print("bytes:", len(svg.encode()), "| elementos:", len(out))
