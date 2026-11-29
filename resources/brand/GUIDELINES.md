# Harmonic: logo guidelines

## 1. The logo

Six equal bars ride one wave: the six sections moving to one weekly rhythm. The wordmark is drawn from the same rounded strokes, so symbol and name are one family.

| File | Use it for |
| --- | --- |
| `harmonic-horizontal.svg` | Default: app header, documents, email signatures |
| `harmonic-stacked.svg` | Square spaces: title slides, posters, profile banners |
| `harmonic-symbol.svg` | Anywhere 32 px or larger without the name |
| `harmonic-symbol-small.svg` | 16–24 px only (favicon, small tabs): wider, shorter bars |
| `harmonic-wordmark.svg` | Where the symbol already appears nearby |

## 2. Clear space

Keep empty space around the logo equal to the width of two bars plus the gap between them (in the 256-unit drawing: 61 units). Nothing else (text, edges, other logos) enters that space.

## 3. Minimum size

- Horizontal lockup: 96 px wide on screen, 25 mm in print.
- Symbol: 24 px with the master drawing; below that use the small-size cut. 16 px is the limit; the bars soften but stay separate.

## 4. Colour

Harmonic is one colour by design, the same ink the interface uses.

| Name | HEX | RGB | Use |
| --- | --- | --- | --- |
| Ink | `#101010` | 16 16 16 | Logo on white or Paper |
| Paper | `#F4F4F4` | 244 244 244 | Logo on Ink, and the dark-mode favicon |
| White | `#FFFFFF` | 255 255 255 | Reversed logo (`*-white.svg`, already thinned for dark backgrounds) |

Ink on Paper contrast is 17.4:1. Use the white files on dark backgrounds; don't recolour the black file.

## 5. Typography

The wordmark is drawn, not typed: there is no font to install for it. Interface type stays as in DESIGN.md (Cal Sans for headings, Inter for text). Never set "Harmonic" in a font next to the symbol as a substitute.

## 6. Don'ts

- Don't add colour, gradients, shadows or outlines.
- Don't change the number of bars, their order, or the wave.
- Don't stretch, rotate, or place the symbol on the right of the name.
- Don't use the master symbol below 24 px; use the small cut.
- Don't put the black logo on photos or dark fills.

## 7. Files and notes

- `web/`: favicon.ico (16/32/48), favicon.svg (switches to Paper in dark mode), PNG icons 16–512, apple-touch-icon, maskable icon, site.webmanifest, head snippet.
- `lockups/`: black, white and ink versions of every lockup, SVG and 1200 px PNG.
- `slides/`: presentation board with mockups.
- The wordmark uses round-capped strokes. Expand strokes to outlines before sending it to print vendors that need filled paths.
- Trademark clearance has not been checked. Run a search before public launch.
