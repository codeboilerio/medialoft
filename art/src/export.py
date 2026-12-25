#!/usr/bin/env python3
"""Exports every Medialoft PNG. Banners and 512 px icons: headless Chrome. Small icons: Pillow downscale of the
512 px icon (Chrome enforces a minimum window width, so it can't render 256/128 directly).
Usage: python3 art/src/export.py [chrome-binary]"""
import pathlib, shutil, subprocess, sys, tempfile
from PIL import Image
ART = pathlib.Path(__file__).resolve().parent.parent
SUB = ART.parent.parent.parent / "submission" / "assets"
CHROME = sys.argv[1] if len(sys.argv) > 1 and not sys.argv[1].startswith("--") else "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"

def shot(svg, out, w, h):
    for attempt in range(3):  # headless Chrome fails now and then; retry before giving up
        r = subprocess.run([CHROME, "--headless=new", "--disable-gpu", "--hide-scrollbars", "--force-device-scale-factor=1",
                            f"--window-size={w},{h}", f"--screenshot={out}", svg.as_uri()], capture_output=True)
        if r.returncode == 0: break
    else: sys.exit(f"Chrome failed on {svg.name}")
    got = Image.open(out).size
    if got != (w, h): sys.exit(f"{out}: got {got}, expected {(w, h)}")

tmp = pathlib.Path(tempfile.mkdtemp(dir=ART / "src"))  # Chrome may not read the system temp dir
FLAGS = [f for f in sys.argv[2:] if f.startswith("--")]  # --pro for Medialoft Pro
BANNERS = [("banner-1544x500", 1544, 500, []), ("banner-772x250", 772, 250, ["--simple"]),
           ("banner-light", 1280, 320, []), ("banner-dark", 1280, 320, ["--dark"]),
           ("social-preview", 1280, 640, ["--tagline"])]
for name, w, h, extra in BANNERS:
    subprocess.run([sys.executable, str(ART / "src/attic.py"), str(ART / "src/fonts"), str(tmp / f"{name}.svg"),
                    str(w), str(h), *extra, *FLAGS], check=True)
    shot(tmp / f"{name}.svg", ART / f"{name}.png", w, h)
shot(ART / "src/icon-tile.svg", ART / "icon.png", 512, 512)
shot(ART / "src/icon-tile-dark.svg", ART / "icon-dark.png", 512, 512)
Image.open(ART / "icon.png").save(ART / "icon-light.png")
big = Image.open(ART / "icon.png").convert("RGB")
for s in (256, 128):
    big.resize((s, s), Image.LANCZOS).save(ART / f"icon-{s}x{s}.png", optimize=True)
if SUB.is_dir():
    for f in ("icon-256x256.png", "icon-128x128.png", "banner-1544x500.png", "banner-772x250.png"):
        (SUB / f).write_bytes((ART / f).read_bytes())
shutil.rmtree(tmp)
print("exported to", ART, "and", SUB if SUB.is_dir() else "(no submission folder)")
