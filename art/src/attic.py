#!/usr/bin/env python3
"""Medialoft banners: a cutaway attic across the full width, the name painted on the roof beam.
Usage: attic.py FONTS OUT.svg WIDTH HEIGHT [--simple] [--dark] [--pro] [--tagline]
The scene is laid out in a 500 px tall design space and scaled to WIDTH x HEIGHT."""
import base64, pathlib, random, sys

a = sys.argv
FONTS, OUT, OW, OH = pathlib.Path(a[1]), pathlib.Path(a[2]), int(a[3]), int(a[4])
SIMPLE, DARK, PRO, TAG = "--simple" in a, "--dark" in a, "--pro" in a, "--tagline" in a
H = 500.0
W = round(H * OW / OH)
SKY, NAVY, WHITE, PALE = "#9AD8FF", "#062A4D", "#FFFFFF", "#D6EFFF"
FOLDER = ["#FF4FA3", "#18B26B", "#3D7BFF", "#FFD23F", "#8E5CFF"]  # Pro folder colours: solid, never on dark
OUTSIDE, ROOF = (NAVY, SKY) if DARK else (SKY, NAVY)
rnd = random.Random(11 if PRO else 7)
LW = 4 if SIMPLE else 3
el = []; add = el.append

PEAK_X, PEAK_Y, EAVE_Y, FLOOR = W / 2, 26, 340, 452
slope = (EAVE_Y - PEAK_Y) / (PEAK_X + 30)
lx = lambda y: PEAK_X - (y - PEAK_Y) / slope
rx = lambda y: PEAK_X + (y - PEAK_Y) / slope

# beam: taller, and low enough to be long on narrow canvases
BH = 84
BY = 132
while rx(BY) - lx(BY) < 560 and BY < 200:
    BY += 4
bx0, bx1 = lx(BY) - 6, rx(BY) + 6
BEAM_BOTTOM = BY + BH

add(f'<rect width="{W}" height="{H}" fill="{OUTSIDE}"/>')
add(f'<polygon points="{lx(FLOOR):.1f},{FLOOR} {PEAK_X},{PEAK_Y + 18} {rx(FLOOR):.1f},{FLOOR}" fill="{WHITE}"/>')
add(f'<rect x="0" y="{FLOOR}" width="{W}" height="18" fill="{ROOF}"/>')
add(f'<rect x="0" y="{FLOOR + 18}" width="{W}" height="{H - FLOOR - 18}" fill="{NAVY if DARK else PALE}"/>')
for x in range(0, int(W) + 96, 96 if not SIMPLE else 140):
    add(f'<line x1="{x}" y1="{FLOOR + 18}" x2="{x}" y2="{H}" stroke="{SKY if DARK else NAVY}" stroke-width="2"/>')
add(f'<polyline points="-40,{EAVE_Y + 30 * slope:.1f} {PEAK_X},{PEAK_Y} {W + 40},{EAVE_Y + 30 * slope:.1f}" '
    f'fill="none" stroke="{ROOF}" stroke-width="30" stroke-miterlimit="20"/>')

def frame(cx, by, w, h, ang, fill=PALE):
    x, y, m = cx - w / 2, by - h, min(w, h)
    add(f'<g transform="rotate({ang} {cx:.1f} {by})"><rect x="{x:.1f}" y="{y:.1f}" width="{w}" height="{h}" rx="3" fill="{WHITE}" stroke="{NAVY}" stroke-width="{LW + 1}"/>'
        f'<rect x="{x + m * .12:.1f}" y="{y + m * .12:.1f}" width="{w - m * .24:.1f}" height="{h - m * .24:.1f}" fill="{fill}" stroke="{NAVY}" stroke-width="2"/>'
        f'<path d="M{x + m * .12:.1f} {by - m * .12:.1f} L{x + w * .42:.1f} {y + h * .48:.1f} L{x + w * .58:.1f} {y + h * .66:.1f} L{x + w * .7:.1f} {y + h * .56:.1f} L{x + w - m * .12:.1f} {by - m * .12:.1f} Z" fill="{NAVY}"/>'
        f'<circle cx="{x + w * .7:.1f}" cy="{y + h * .32:.1f}" r="{m * .07:.1f}" fill="{NAVY}"/></g>')

def box(x, by, w, h, label=True, colour=None):
    y = by - h
    add(f'<rect x="{x:.1f}" y="{y:.1f}" width="{w}" height="{h}" fill="{WHITE}" stroke="{NAVY}" stroke-width="{LW}"/>')
    lid = colour or SKY
    add(f'<rect x="{x - 3:.1f}" y="{y:.1f}" width="{w + 6}" height="{max(7, h * .18):.1f}" fill="{lid}" stroke="{NAVY}" stroke-width="{LW}"/>')
    if label and w > 26:
        lw = w * .42
        add(f'<rect x="{x + (w - lw) / 2:.1f}" y="{y + h * .48:.1f}" width="{lw:.1f}" height="{max(6, h * .2):.1f}" fill="{colour or NAVY}" stroke="{NAVY}" stroke-width="{2 if colour else 0}"/>')

def shelf_run(y, x0, x1, row):
    if x1 - x0 < 70:
        return
    add(f'<rect x="{x0:.1f}" y="{y}" width="{x1 - x0:.1f}" height="7" fill="{NAVY}"/>')
    for bx in (x0 + 14, x1 - 20):
        add(f'<path d="M{bx:.1f} {y + 7} l0 16 l10 0" fill="none" stroke="{NAVY}" stroke-width="{LW}"/>')
    if PRO:  # labelled shelf: a colour tag hanging from the shelf edge
        c = FOLDER[row % len(FOLDER)]
        add(f'<rect x="{(x0 + x1) / 2 - 20:.1f}" y="{y + 7}" width="40" height="14" rx="2" fill="{c}" stroke="{NAVY}" stroke-width="2"/>')
    x = x0 + 10
    while x < x1 - 30:
        k = rnd.random()
        if SIMPLE:
            w, h = rnd.choice([48, 60]), rnd.choice([40, 48])
            if x + w > x1 - 8: break
            if k < .6: box(x, y, w, h, colour=rnd.choice(FOLDER) if PRO else None)
            else: frame(x + w / 2, y, w, h + 6, rnd.choice([-5, 0, 4]))
            x += w + 10
        elif k < .5:
            w, h = rnd.choice([30, 38, 46, 54]), rnd.choice([26, 32, 40])
            if x + w > x1 - 8: break
            box(x, y, w, h, colour=rnd.choice(FOLDER) if PRO else None); x += w + rnd.choice([4, 6, 10])
        elif k < .82:
            w, h = rnd.choice([30, 38, 44]), rnd.choice([34, 40, 48])
            if x + w > x1 - 8: break
            frame(x + w / 2, y, w, h, rnd.choice([-6, -3, 0, 3, 5])); x += w + 8
        else:
            n = rnd.choice([3, 4, 5])
            if x + n * 10 > x1 - 8: break
            for i in range(n):
                hh = rnd.choice([34, 40, 44])
                add(f'<rect x="{x:.1f}" y="{y - hh}" width="9" height="{hh}" fill="{SKY if i % 2 else WHITE}" stroke="{NAVY}" stroke-width="2"/>'); x += 10
            x += 8

TALLEST = 62  # tallest object incl. lid
ROWS = (268, 360) if SIMPLE else (262, 342, 422)
inner_l, inner_r = PEAK_X - 252, PEAK_X + 252          # the centre bay stays open
for i, y in enumerate(ROWS):
    top = y - TALLEST
    l0, r1 = max(lx(top) + 12, 24), min(rx(top) - 12, W - 24)   # never touch the canvas edge
    l1, r0 = inner_l, inner_r
    if top < BEAM_BOTTOM:                               # row reaches up beside the beam: stop before its ends
        l1, r0 = min(l1, bx0 - 14), max(r0, bx1 + 14)
    shelf_run(y, l0, l1, i)
    shelf_run(y, r0, r1, i + 3)

# centre bay
frame(PEAK_X - 110, FLOOR, 120, 102, -8, fill=SKY)
frame(PEAK_X, FLOOR, 96, 128, 0)
frame(PEAK_X + 120, FLOOR, 118, 92, 6)
if not SIMPLE:
    box(PEAK_X - 232, FLOOR, 46, 40, colour=FOLDER[0] if PRO else None); box(PEAK_X - 226, FLOOR - 40, 34, 30, colour=FOLDER[2] if PRO else None)
    box(PEAK_X + 176, FLOOR, 52, 44, colour=FOLDER[1] if PRO else None); box(PEAK_X + 184, FLOOR - 44, 38, 32, colour=FOLDER[3] if PRO else None)

# gable window above the beam
wy = (PEAK_Y + 30 + BY) / 2
r = min(24, (BY - PEAK_Y - 30) / 2 - 4)
if r > 10:
    add(f'<circle cx="{PEAK_X}" cy="{wy:.1f}" r="{r:.1f}" fill="{SKY}" stroke="{NAVY}" stroke-width="{LW + 1}"/>'
        f'<line x1="{PEAK_X - r:.1f}" y1="{wy:.1f}" x2="{PEAK_X + r:.1f}" y2="{wy:.1f}" stroke="{NAVY}" stroke-width="{LW}"/>'
        f'<line x1="{PEAK_X}" y1="{wy - r:.1f}" x2="{PEAK_X}" y2="{wy + r:.1f}" stroke="{NAVY}" stroke-width="{LW}"/>')
for side in (-1, 1):                                   # struts from beam to roof
    x = PEAK_X + side * 150
    add(f'<line x1="{x}" y1="{BY}" x2="{x}" y2="{PEAK_Y + abs(x - PEAK_X) * slope + 10:.1f}" stroke="{ROOF}" stroke-width="10"/>')

# the beam and the painted name
add(f'<rect x="{bx0:.1f}" y="{BY}" width="{bx1 - bx0:.1f}" height="{BH}" fill="{ROOF}"/>')
for px in (bx0 + 20, bx1 - 20):
    add(f'<circle cx="{px:.1f}" cy="{BY + BH / 2}" r="6" fill="{NAVY if DARK else SKY}"/>')
name = "MEDIALOFT PRO" if PRO else "MEDIALOFT"
track = 0.22
avail = (bx1 - bx0) - 90
fs = min(62, avail / (len(name) * (0.70 + track)))
add(f'<text x="{PEAK_X}" y="{BY + BH / 2 + fs * 0.36:.1f}" text-anchor="middle" font-family="O" font-weight="700" '
    f'font-size="{fs:.1f}" letter-spacing="{fs * track:.1f}" fill="{NAVY if DARK else WHITE}">{name}</text>')
if TAG:
    tag = "Folder colours, per-user folders, imports" if PRO else "Folders for your media library"
    add(f'<text x="{PEAK_X}" y="{BEAM_BOTTOM + 40}" text-anchor="middle" font-family="O" font-weight="400" font-size="26" fill="{NAVY}">{tag}</text>')

b64 = lambda n: base64.b64encode((FONTS / n).read_bytes()).decode()
OUT.write_text(f'<svg xmlns="http://www.w3.org/2000/svg" width="{OW}" height="{OH}" viewBox="0 0 {W} {H:.0f}">'
               f'<style>@font-face{{font-family:O;font-weight:700;src:url(data:font/ttf;base64,{b64("Outfit-Bold.ttf")})}}'
               f'@font-face{{font-family:O;font-weight:400;src:url(data:font/ttf;base64,{b64("Outfit-Regular.ttf")})}}</style>'
               + "".join(el) + "</svg>")
