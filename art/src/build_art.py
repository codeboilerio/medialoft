#!/usr/bin/env python3
"""Builds Medialoft's banners and social preview as SVG (Outfit embedded); render with Chrome."""
import base64, pathlib, sys
FONTS = pathlib.Path(sys.argv[1])  # folder holding Outfit-Bold.ttf / Outfit-Regular.ttf (OFL)
OUT = pathlib.Path(sys.argv[2]); OUT.mkdir(parents=True, exist_ok=True)
SKY, NAVY, WHITE = "#9AD8FF", "#062A4D", "#FFFFFF"
def font(name): return base64.b64encode((FONTS / name).read_bytes()).decode()
FACE = ("<style>@font-face{font-family:O;font-weight:700;src:url(data:font/ttf;base64,%s)}"
        "@font-face{font-family:O;font-weight:400;src:url(data:font/ttf;base64,%s)}</style>"
        % (font("Outfit-Bold.ttf"), font("Outfit-Regular.ttf")))

def mark(x, floor_y, s, ink, inner):
    """The mark, scaled by s, placed so its floor line sits on floor_y with left edge x (mark box 256)."""
    return (f'<g transform="translate({x} {floor_y - 222.3*s}) scale({s})">'
            f'<path d="M30 140 L128 42 L226 140" fill="none" stroke="{ink}" stroke-width="22" stroke-miterlimit="10"/>'
            f'<g transform="rotate(-8 128 168)"><rect x="80" y="118" width="96" height="84" rx="5" fill="{inner}" stroke="{ink}" stroke-width="14"/>'
            f'<path d="M83.65 199 L118 158 L136 178 L149 165 L171.67 199 Z" fill="{ink}"/><circle cx="151" cy="142" r="9" fill="{ink}"/></g></g>')

def canvas(w, h, bg, body):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}">{FACE}'
            f'<rect width="{w}" height="{h}" fill="{bg}"/>{body}</svg>')

def floor(y, w, ink, t):  # the shared ground line, full width
    return f'<rect x="0" y="{y - t/2}" width="{w}" height="{t}" fill="{ink}"/>'

def text(x, y, size, weight, ink, s, anchor="start", ls=0):
    return (f'<text x="{x}" y="{y}" font-family="O" font-weight="{weight}" font-size="{size}" fill="{ink}" '
            f'text-anchor="{anchor}" letter-spacing="{ls}">{s}</text>')

def wide(w, h, bg, ink, inner, tag=True, maker=False):
    fy = round(h * 0.80); s = h * 0.0034
    body = floor(fy, w, ink, 14*s)
    body += mark(w - 256*s - w*0.06, fy, s, ink, inner)
    body += text(w*0.06, fy - h*0.30, round(h*0.24), 700, ink, "Medialoft", ls=-2)
    if tag: body += text(w*0.06 + 4, fy - h*0.14, round(h*0.068), 400, ink, "Folders for your media library")
    if maker: body += text(w*0.06 + 4, fy + h*0.12, round(h*0.04), 400, ink, "Codeboiler")
    return canvas(w, h, bg, body)

def small(w, h):  # 772x250 composed on its own: bigger mark and name, no sentence
    fy = round(h*0.82); s = h*0.0036
    body = floor(fy, w, NAVY, 14*s) + mark(w - 256*s - 40, fy, s, NAVY, WHITE)
    body += text(40, fy - 36, 92, 700, NAVY, "Medialoft", ls=-1.5)
    return canvas(w, h, SKY, body)

def social(w, h):
    fy = round(h*0.74); s = 1.55
    body = floor(fy, w, NAVY, 14*s) + mark(w - 256*s - 90, fy, s, NAVY, WHITE)
    body += text(90, fy - 190, 128, 700, NAVY, "Medialoft", ls=-2)
    body += text(94, fy - 110, 40, 400, NAVY, "Folders for your media library")
    body += text(94, fy - 62, 40, 400, NAVY, "Files never move. Links never break.")
    body += text(94, h - 56, 26, 400, NAVY, "Codeboiler")
    return canvas(w, h, SKY, body)

files = {
    "banner-1544x500.svg": wide(1544, 500, SKY, NAVY, WHITE),
    "banner-772x250.svg": small(772, 250),
    "banner-light.svg": wide(1280, 320, SKY, NAVY, WHITE, maker=True),
    "banner-dark.svg": wide(1280, 320, NAVY, SKY, NAVY, maker=True),
    "social-preview.svg": social(1280, 640),
}
for n, svg in files.items(): (OUT / n).write_text(svg)
print("\n".join(files))
