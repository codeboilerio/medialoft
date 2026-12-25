# Medialoft: brand sheet (2026-12-25)

A Codeboiler plugin for WordPress. Replaces the retired 2026-12-11 set (nested folders, Inter).

## The mark
A picture leaning under a pitched roof: media kept safe up in the loft. Architectural line: one heavy 45° roof
stroke, a framed picture tilted 8° (stored, not hung) and a floor line it rests on. No folder, no text. The same
mark is used for Medialoft Pro.

- Master: `src/logo.svg` (navy on transparent, 256 box). Icon tiles: `src/icon-tile.svg` (sky), `src/icon-tile-dark.svg` (navy).
- Reads at 32 px on light and dark (checked at 32 px).
- Strokes are kept as strokes on purpose (stroke-based architectural line); expand them to outlines before any
  print or cutting use.

## Colours
| Role | Hex | Use |
|---|---|---|
| Sky (ground) | `#9AD8FF` | icon tile, banners, social preview |
| Deep navy (ink) | `#062A4D` | mark, type, floor line; ground of the dark variants |
| White | `#FFFFFF` | inside the picture only |

No gradients, glows or shadows. No brown or warm fills.

## Type
Outfit (SIL Open Font License), Bold for the name, Regular for the one line. Embedded into the banner SVGs at build.

## Files
| File | Use |
|---|---|
| `icon.png` (512), `icon-light.png`, `icon-dark.png` | GitHub, codeboiler.io, Pro add-on |
| `icon-256x256.png`, `icon-128x128.png` | wordpress.org `assets/` icons (copies in `../../submission/assets/`) |
| `banner-1544x500.png`, `banner-772x250.png` | wordpress.org banners; the 772 one is composed on its own (no sentence, larger name) |
| `banner-light.png`, `banner-dark.png` (1280×320) | README header |
| `social-preview.png` (1280×640) | GitHub social preview (upload waits for a codeboiler-bot sign-in) |

Rebuild every PNG: `python3 art/src/export.py` (Chrome renders the banners and 512 px icons; the 256/128 icons are
Pillow downscales of the 512 px icon). Check: `python3 art/src/check_icons.py` (also runs in CI): size, ground-colour
corners and a centred mark for every icon.

Maker credit: "Codeboiler" small, bottom left, on the README banners and the social preview only.
