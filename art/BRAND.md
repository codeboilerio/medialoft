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
| `banner-1544x500.png`, `banner-772x250.png` | wordpress.org banners; the 772 one is redrawn simpler (two shelves, bigger objects) |
| `banner-light.png`, `banner-dark.png` (1280×320) | README header |
| `social-preview.png` (1280×640) | GitHub social preview (upload waits for a codeboiler-bot sign-in) |

Rebuild every PNG: `python3 art/src/export.py` (Chrome renders the banners and 512 px icons; the 256/128 icons are
Pillow downscales of the 512 px icon). Check: `python3 art/src/check_icons.py` (also runs in CI): size, ground-colour
corners and a centred mark for every icon.

## Banners (2026-12-25, second set)
A cutaway attic across the full width: shelves of boxes, framed pictures and albums under the slopes, three large
pictures in the centre bay, and the name painted in uppercase on the roof beam (BANNER-DIRECTIONS-2026-12-25.md).
Drawn by `src/attic.py` (`--simple` for 772×250, `--dark` for the dark README banner, `--tagline` for the social
preview, `--pro` for Medialoft Pro). Nothing touches the canvas edge or the beam ends. No maker line.
