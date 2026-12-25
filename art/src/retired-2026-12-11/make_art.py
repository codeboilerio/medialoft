#!/usr/bin/env python3
"""Draws the Medialoft identity: icons, wordpress.org banners and icons, README banners (light, dark), social preview.

Mark: two nested folders. An indigo parent folder behind, a white folder in front holding a photo
(teal sun, indigo and navy hills): media, filed in folders.
Rendered with headless Chrome so the SVG and Inter come out exactly. Run: python3 art/src/make_art.py
Palette and rules: art/BRAND.md. No brown: every colour is a solid navy, indigo, teal or neutral.
"""
import os
import shutil
import subprocess
import tempfile

ART = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FONT = os.path.join(ART, 'src', 'InterVariable.woff2')
CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'

NAVY, INDIGO, TEAL, WHITE = '#16215C', '#5B5BE9', '#27B9CD', '#FFFFFF'
LIGHT_BG, DARK_BG, INK, MUTED_L, MUTED_D = '#F4F6FC', '#0C1238', '#0E1433', '#454C6B', '#AEB5D6'
LINE = '#C9CEE6'

NAME = 'Medialoft'
TAGLINE = 'Folders for your WordPress media library.'
SUB = 'Nested folders, drag and drop, block editor ready.'


def mark(bg=None, size=512, card=WHITE, rule=LINE):
    """A nested folder pair: an indigo folder behind, a white folder in front holding a photo. 512 viewBox."""
    rect = f'<rect width="512" height="512" fill="{bg}"/>' if bg else ''
    # Back folder (indigo), offset up-right: the parent in the tree.
    back = (f'<path d="M150 96 H238 L268 126 H418 A28 28 0 0 1 446 154 V330 A28 28 0 0 1 418 358 H150 '
            f'A28 28 0 0 1 122 330 V124 A28 28 0 0 1 150 96 Z" fill="{INDIGO}"/>')
    # Front folder (white): tab on the left, body below.
    front = (f'<path d="M98 160 H190 L222 192 H386 A30 30 0 0 1 416 222 V400 A30 30 0 0 1 386 430 H98 '
             f'A30 30 0 0 1 68 400 V190 A30 30 0 0 1 98 160 Z" fill="{card}"/>')
    # A photo on the folder: rounded frame, teal sun, navy and indigo hills.
    px, py, pw, ph = 116, 238, 252, 150
    clip = f'<clipPath id="ph"><rect x="{px}" y="{py}" width="{pw}" height="{ph}" rx="18"/></clipPath>'
    photo = (f'<rect x="{px}" y="{py}" width="{pw}" height="{ph}" rx="18" fill="{rule}"/>'
             f'<g clip-path="url(#ph)">'
             f'<circle cx="{px+190}" cy="{py+46}" r="22" fill="{TEAL}"/>'
             f'<path d="M{px-10} {py+ph} L{px+86} {py+58} L{px+170} {py+ph} Z" fill="{INDIGO}"/>'
             f'<path d="M{px+110} {py+ph} L{px+182} {py+86} L{px+pw+20} {py+ph} Z" fill="{NAVY}"/>'
             f'</g>')
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="{size}" height="{size}">'
            f'<defs>{clip}</defs>{rect}{back}{front}{photo}</svg>')


def tile(size, radius):
    return (f'<div style="width:{size}px;height:{size}px;border-radius:{radius}px;overflow:hidden;flex:none">'
            f'{mark(NAVY, size)}</div>')


def page(w, h, bg, body):
    return f'''<!doctype html><html><head><meta charset="utf-8"><style>
@font-face{{font-family:Inter;src:url("file://{FONT}") format("woff2");font-weight:100 900}}
html,body{{margin:0;width:{w}px;height:{h}px;background:{bg};font-family:Inter,sans-serif;overflow:hidden}}
svg{{display:block}}
</style></head><body>{body}</body></html>'''


def readme_banner(dark):
    fg, muted, bg = (WHITE, MUTED_D, DARK_BG) if dark else (INK, MUTED_L, LIGHT_BG)
    return page(1200, 300, bg, f'''
<div style="display:flex;align-items:center;gap:44px;height:300px;padding:0 72px;box-sizing:border-box">
  {tile(168, 38)}
  <div>
    <div style="font-size:64px;font-weight:700;letter-spacing:-2px;color:{fg};line-height:1">{NAME}</div>
    <div style="font-size:28px;font-weight:550;color:{fg};margin-top:18px;letter-spacing:-0.3px">{TAGLINE}</div>
    <div style="font-size:22px;font-weight:450;color:{muted};margin-top:10px">{SUB}</div>
  </div>
</div>''')


def wporg_banner(scale):
    """wordpress.org plugin header: 1544x500 (scale 2) or 772x250 (scale 1). Dark navy ground, white type."""
    w, h, s = 772 * scale, 250 * scale, scale
    return page(w, h, DARK_BG, f'''
<div style="display:flex;align-items:center;gap:{34*s}px;height:{h}px;padding:0 {56*s}px;box-sizing:border-box">
  {tile(150 * s, 34 * s)}
  <div>
    <div style="font-size:{58*s}px;font-weight:700;letter-spacing:{-1.8*s}px;color:{WHITE};line-height:1">{NAME}</div>
    <div style="font-size:{23*s}px;font-weight:600;color:{WHITE};margin-top:{14*s}px;letter-spacing:{-0.3*s}px">Media library folders</div>
    <div style="font-size:{18*s}px;font-weight:450;color:{MUTED_D};margin-top:{8*s}px">Nested folders, drag and drop, no moved files.</div>
  </div>
</div>''')


def social():
    return page(1280, 640, DARK_BG, f'''
<div style="display:flex;flex-direction:column;justify-content:center;height:640px;padding:0 96px;box-sizing:border-box">
  <div style="display:flex;align-items:center;gap:44px">
    {tile(200, 46)}
    <div style="font-size:112px;font-weight:700;letter-spacing:-3.5px;color:{WHITE};line-height:1">{NAME}</div>
  </div>
  <div style="font-size:40px;font-weight:600;color:{WHITE};margin-top:56px;letter-spacing:-0.7px">{TAGLINE}</div>
  <div style="font-size:30px;font-weight:450;color:{MUTED_D};margin-top:16px">{SUB}</div>
  <div style="display:flex;gap:28px;margin-top:44px;font-size:24px;font-weight:600">
    <span style="color:{WHITE}">Free plugin on wordpress.org · Pro add-on</span><span style="color:{MUTED_D}">by Codeboiler</span></div>
</div>''')


def render(html, out, w, h):
    d = tempfile.mkdtemp()
    try:
        src = os.path.join(d, 'p.html')
        with open(src, 'w') as f:
            f.write(html)
        subprocess.run([CHROME, '--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1',
                        f'--user-data-dir={os.path.join(d, "profile")}', f'--window-size={w},{h}',
                        f'--screenshot={out}', 'file://' + src], check=True, capture_output=True)
    finally:
        shutil.rmtree(d, ignore_errors=True)


if __name__ == '__main__':
    for name, svg in (('icon.svg', mark(NAVY)), ('mark-on-light.svg', mark(None, card=NAVY)), ('mark-on-dark.svg', mark(None))):
        with open(os.path.join(ART, 'src', name), 'w') as f:
            f.write(svg)
    for size, name in ((512, 'icon.png'), (256, 'icon-256x256.png'), (128, 'icon-128x128.png')):
        render(page(size, size, NAVY, mark(NAVY, size)), os.path.join(ART, name), size, size)
    render(page(512, 512, DARK_BG, mark(DARK_BG)), os.path.join(ART, 'icon-dark.png'), 512, 512)
    render(page(512, 512, LIGHT_BG, mark(LIGHT_BG, card=NAVY)), os.path.join(ART, 'icon-light.png'), 512, 512)
    render(wporg_banner(2), os.path.join(ART, 'banner-1544x500.png'), 1544, 500)
    render(wporg_banner(1), os.path.join(ART, 'banner-772x250.png'), 772, 250)
    render(readme_banner(False), os.path.join(ART, 'banner-light.png'), 1200, 300)
    render(readme_banner(True), os.path.join(ART, 'banner-dark.png'), 1200, 300)
    render(social(), os.path.join(ART, 'social-preview.png'), 1280, 640)
