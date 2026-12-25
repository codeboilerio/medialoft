# Medialoft: logo concept (2026-12-25)

**Job:** folders for the WordPress media library; files never move on disk.
**Assigned:** sky `#9AD8FF` / deep navy, architectural line, Outfit; mark idea "an attic: a picture tucked under a
pitched roof. No plain folder" (WordPress ART-BRIEF-2026-12-25).

## Ideas considered
1. Picture leaning under a pitched roof, resting on the attic floor. **Chosen.**
2. House cross-section: roof, attic floor, a picture in the loft, a ladder up through the hatch.
3. Canvases stacked against each other under a low roof.
4. An M whose middle rises into a roof peak with a picture in the attic. Dropped: read as an envelope (email).
5. A roof whose ridge line is a stack of picture edges.
6. A skylight window showing a landscape. Dropped: reads as a window, not storage.
7. A hanging rail of frames under a gable. Dropped: gallery, not library.
8. A loft hatch opening onto a picture. Dropped: unreadable at 32 px.

Built and tested: 1, 2, 3 (`concepts/`, sheet `../src/concepts.png`). 2 reads as a tree/arrow at small sizes; 3 reads
as a house with doors. 1 keeps "picture" and "loft" both readable at 16–32 px.

## Swap test
A roof over a picture says "media kept up in the loft". It doesn't fit an image editor, a gallery or a hosting app
without the roof losing its meaning, and it carries the name (media + loft).

## Human touch
The picture leans 8°, stored rather than hung: the only element off the grid, and it rests exactly on the floor line.

## Checks
- `svg_audit.py`: one colour, no text, no rasters/filters; strokes kept intentionally.
- 512, 256, 128 and 32 px viewed; sky and navy tiles both read.
- Brown scan: 0 on every PNG.
- AI-look list: no gradients, glows, dot grids, Inter/Geist/Space Grotesk, two-tone headline or badge chips.
- Ledger checked (Shopify, Zendesk, Laravel, HubSpot brief, WordPress): no other sky ground, Outfit or roof mark.
