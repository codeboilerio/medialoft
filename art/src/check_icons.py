#!/usr/bin/env python3
"""Fails if an exported icon is the wrong size, its four corners aren't the ground colour, or the mark isn't centred.
Pure standard library (runs in CI without Pillow). Usage: python3 art/src/check_icons.py [art-dir]"""
import pathlib, struct, sys, zlib

SKY, NAVY = (0x9A, 0xD8, 0xFF), (0x06, 0x2A, 0x4D)
ICONS = {"icon.png": (512, SKY), "icon-light.png": (512, SKY), "icon-dark.png": (512, NAVY),
         "icon-256x256.png": (256, SKY), "icon-128x128.png": (128, SKY)}

def read_png(path):
    data = path.read_bytes()
    assert data[:8] == b"\x89PNG\r\n\x1a\n", "not a PNG"
    pos, idat, w = 8, b"", None
    while pos < len(data):
        n, kind = struct.unpack(">I4s", data[pos:pos + 8]); body = data[pos + 8:pos + 8 + n]; pos += 12 + n
        if kind == b"IHDR":
            w, h, depth, ctype, _, _, interlace = struct.unpack(">IIBBBBB", body)
            assert depth == 8 and ctype in (2, 6) and interlace == 0, f"unsupported PNG (depth {depth}, type {ctype})"
            bpp = 3 if ctype == 2 else 4
        elif kind == b"IDAT": idat += body
    raw, stride, rows, prev = zlib.decompress(idat), w * bpp, [], bytearray(w * bpp)
    for y in range(h):
        f, line = raw[y * (stride + 1)], bytearray(raw[y * (stride + 1) + 1:(y + 1) * (stride + 1)])
        for i in range(stride):
            a = line[i - bpp] if i >= bpp else 0; b = prev[i]; c = prev[i - bpp] if i >= bpp else 0
            if f == 1: line[i] = (line[i] + a) & 255
            elif f == 2: line[i] = (line[i] + b) & 255
            elif f == 3: line[i] = (line[i] + (a + b) // 2) & 255
            elif f == 4:
                p = a + b - c; pa, pb, pc = abs(p - a), abs(p - b), abs(p - c)
                line[i] = (line[i] + (a if pa <= pb and pa <= pc else b if pb <= pc else c)) & 255
        rows.append([tuple(line[x * bpp:x * bpp + 3]) for x in range(w)]); prev = line
    return w, h, rows

def near(p, q, tol=12): return all(abs(a - b) <= tol for a, b in zip(p, q))

def check(path, size, ground):
    w, h, px = read_png(path)
    if (w, h) != (size, size): return f"size {w}x{h}, expected {size}x{size}"
    for x, y in ((0, 0), (w - 1, 0), (0, h - 1), (w - 1, h - 1)):
        if not near(px[y][x], ground): return f"corner ({x},{y}) is {px[y][x]}, expected ground {ground}"
    xs = [x for y in range(h) for x in range(w) if not near(px[y][x], ground, 40)]
    ys = [y for y in range(h) for x in range(w) if not near(px[y][x], ground, 40)]
    if not xs: return "no mark found"
    cx, cy = (min(xs) + max(xs)) / 2, (min(ys) + max(ys)) / 2
    if abs(cx - w / 2) > 0.04 * w or abs(cy - h / 2) > 0.06 * h:
        return f"mark off centre: centre ({cx:.0f},{cy:.0f}) on {w}x{h}"
    if min(xs) < 0.05 * w or max(xs) > 0.95 * w: return "mark touches the edge"
    return None

art = pathlib.Path(sys.argv[1]) if len(sys.argv) > 1 else pathlib.Path(__file__).resolve().parent.parent
bad = 0
for name, (size, ground) in ICONS.items():
    err = check(art / name, size, ground)
    print(("FAIL " if err else "ok   ") + name + (": " + err if err else "")); bad += bool(err)
sys.exit(1 if bad else 0)
