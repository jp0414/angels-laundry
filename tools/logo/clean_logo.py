"""Removes the contact number and the Facebook page name from the shop's logo, then writes the web sizes.

The two lines of text are printed on curved bands at the bottom of the round badge: the contact number on
the badge's shaded rim, the Facebook name on the soft shadow just outside it. Both backgrounds change with
the distance from the badge's center, so each letter is repainted ring by ring (a ring = the pixels at one
distance from the center) from the clean background on either side of it, then lightly smoothed.
Only the letters are touched: the WASH and FOLD artwork that reaches into the bands is left alone.

Usage, from the project folder:  python tools/logo/clean_logo.py
Needs Pillow and NumPy (python -m pip install --user pillow numpy).
Reads docs/source/logo-original.png, which stays out of the repo because it prints the contact number,
and writes the PNG and WebP files in assets/img/. Each PNG carries its origin in a text chunk
(key Comment).
"""
from collections import deque
from pathlib import Path

import numpy as np
from PIL import Image, ImageFilter, PngImagePlugin

ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / 'docs' / 'source' / 'logo-original.png'
OUT = ROOT / 'assets' / 'img'

# Where every exported file comes from (ASCII only, so it stays a plain PNG text chunk).
ORIGIN = ("Origin: the shop's own logo artwork (Angel's Laundry - Langkaan 1), supplied for this project; "
          "not generated. tools/logo/clean_logo.py paints out the contact number and the Facebook page name"
          "{how}, then resizes it (Lanczos).")

# The badge's circle, fitted to its outer edge (59 edge points, all within 0.7 px).
CX, CY, R = 1026.0, 1024.2, 869.8

# The area around each line of text: first angle, last angle (degrees, 90 = straight down), inner and outer
# radius (px). Each area is wider than its line, so the letters sit well inside it, while the WASH and FOLD
# artwork only crosses in from outside.
AREAS = {
    'contact number': (60.0, 120.0, 775, 858),
    'facebook name': (55.0, 125.0, 866, 955),
}


def shapes(mask: np.ndarray) -> list:
    """The connected groups of True pixels (8-neighbor), each as a (ys, xs) pair of arrays."""
    h, w = mask.shape
    seen = np.zeros_like(mask)
    found = []
    for y0, x0 in zip(*np.nonzero(mask)):
        if seen[y0, x0]:
            continue
        seen[y0, x0] = True
        queue, ys, xs = deque([(y0, x0)]), [], []
        while queue:
            y, x = queue.popleft()
            ys.append(y)
            xs.append(x)
            for ny in (y - 1, y, y + 1):
                for nx in (x - 1, x, x + 1):
                    if 0 <= ny < h and 0 <= nx < w and mask[ny, nx] and not seen[ny, nx]:
                        seen[ny, nx] = True
                        queue.append((ny, nx))
        found.append((np.array(ys), np.array(xs)))
    return found


def blur(channel: np.ndarray, radius: float) -> np.ndarray:
    img = Image.fromarray(np.clip(np.rint(channel), 0, 255).astype(np.uint8))
    return np.asarray(img.filter(ImageFilter.GaussianBlur(radius))).astype(np.float64)


def clean(img: np.ndarray) -> np.ndarray:
    out = img.copy()
    h, w, _ = img.shape
    yy, xx = np.mgrid[0:h, 0:w]
    all_dist = np.hypot(xx - CX, yy - CY)
    all_angle = np.degrees(np.arctan2(yy - CY, xx - CX))
    for a0, a1, r0, r1 in AREAS.values():
        # Work on the box around the area only.
        ys, xs = np.nonzero((all_angle >= a0) & (all_angle <= a1) & (all_dist >= r0) & (all_dist <= r1))
        box = (slice(ys.min() - 2, ys.max() + 3), slice(xs.min() - 2, xs.max() + 3))
        part = out[box].copy()  # the boxes overlap, so each area starts from the previous one's result
        dist, angle = all_dist[box], all_angle[box]
        ring = np.floor(dist).astype(int)
        area = (angle >= a0) & (angle <= a1) & (dist >= r0) & (dist <= r1)

        # The lettering is blue ink on neutral gray, so any colored pixel is ink. (Darkness alone is not:
        # the badge's rim is dark gray, and counting it would join the letters to the rim.)
        chroma = part.max(axis=2) - part.min(axis=2)
        ink = area & (chroma > 12)

        # A shape of ink that touches the edge of the area is WASH or FOLD artwork reaching in: keep it.
        inside = area.copy()
        inside[1:-1, 1:-1] = area[1:-1, 1:-1] & area[:-2, 1:-1] & area[2:, 1:-1] & area[1:-1, :-2] & area[1:-1, 2:]
        edge = area & ~inside
        letters = np.zeros_like(area)
        for sy, sx in shapes(ink):
            if not edge[sy, sx].any():
                letters[sy, sx] = True

        # Grow each letter by 4 px so its faint anti-aliased outline goes too.
        grown = Image.fromarray((letters * 255).astype(np.uint8)).filter(ImageFilter.MaxFilter(9))
        text = (np.asarray(grown) > 0) & area
        background = area & ~text & ~ink

        # Ring by ring, fill each letter from the clean background on either side of it.
        filled = part.copy()
        for r in range(r0, r1 + 1):
            on_ring = area & (ring == r)
            fix = on_ring & text
            source = on_ring & background
            if not fix.any() or not source.any():
                continue
            order = np.argsort(angle[source])
            for c in range(3):
                filled[..., c][fix] = np.interp(angle[fix], angle[source][order], part[..., c][source][order])

        # Smooth the filled pixels a little, then blend them in with a soft edge.
        smooth = np.stack([blur(filled[..., c], 2.0) for c in range(3)], axis=-1)
        soft = blur(text * 255.0, 1.5) / 255.0
        weight = np.where(area, np.maximum(soft, text), 0.0)[..., None]
        out[box] = part * (1 - weight) + smooth * weight
    return np.clip(np.rint(out), 0, 255).astype(np.uint8)


def cut_out_badge(img: Image.Image) -> Image.Image:
    """The badge alone on a transparent background, so it sits on any page color.

    Everything inside the circle stays. Outside it, only the artwork reaching past the rim stays (the
    LAUNDRY banner and the WASH - DRY - FOLD line): its opacity is how far each pixel is from the white
    background, and the white is taken back out of its color so no pale halo is left. The result is
    cropped to a square centered on the circle.
    """
    rgb = np.asarray(img.convert('RGB')).astype(np.float64)
    h, w = rgb.shape[:2]
    yy, xx = np.mgrid[0:h, 0:w]
    circle = np.clip(R + 2 - np.hypot(xx - CX, yy - CY), 0, 1)
    ink = np.clip((255 - rgb.min(axis=2) - 6) / 50, 0, 1)
    alpha = np.maximum(circle, ink)
    outside = (circle < 1) & (ink > 0) & (ink < 1)
    a = np.maximum(ink, 1e-3)[..., None]
    unmixed = np.clip((rgb - 255 * (1 - a)) / a, 0, 255)
    rgb = np.where(outside[..., None], unmixed, rgb)
    out = np.dstack([rgb, alpha * 255]).round().astype(np.uint8)
    ys, xs = np.nonzero(alpha > 0.02)
    half = int(np.ceil(max(np.abs(xs - CX).max(), np.abs(ys - CY).max()))) + 2
    left, top = int(round(CX)) - half, int(round(CY)) - half
    return Image.fromarray(out, 'RGBA').crop((left, top, left + 2 * half, top + 2 * half))


def save_with_origin(img: Image.Image, path: Path, how: str) -> None:
    """Saves a raster. A PNG also keeps its origin, in a text chunk."""
    if path.suffix == '.png':
        info = PngImagePlugin.PngInfo()
        info.add_text('Comment', ORIGIN.format(how=how))
        img.save(path, optimize=True, pnginfo=info)
        return
    img.save(path, quality=88, method=6)


def main() -> None:
    original = np.asarray(Image.open(SOURCE).convert('RGB')).astype(np.float64)
    cleaned = Image.fromarray(clean(original))
    badge = cut_out_badge(cleaned)
    OUT.mkdir(parents=True, exist_ok=True)
    cut = ', cuts the round badge out on a transparent background'
    for name, size in (('logo-512', 512), ('logo-160', 160)):
        small = badge.resize((size, size), Image.LANCZOS)
        # Pages show the WebP (a fraction of the size, for the counter phone's mobile data); PNG is the fallback.
        save_with_origin(small, OUT / f'{name}.png', cut)
        save_with_origin(small, OUT / f'{name}.webp', cut)
    save_with_origin(badge.resize((32, 32), Image.LANCZOS), OUT / 'favicon-32.png', cut)
    # A phone's home-screen icon: iPhones fill transparency with black, so this one keeps the white square.
    save_with_origin(cleaned.resize((180, 180), Image.LANCZOS), OUT / 'icon-180.png',
                     ', keeps it on its white square for phone home screens')
    print('Wrote', ', '.join(f'{p.name} ({p.stat().st_size // 1024} KB)' for p in sorted(OUT.iterdir())))


if __name__ == '__main__':
    main()
