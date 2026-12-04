#!/usr/bin/env python3
"""Regenerates every logo, launcher icon and favicon of the project from ONE master file.

    python3 scripts/generate_logos.py

Master: branding/bimyon_logo.png (transparent PNG, tightly cropped). Replace that file
with a better/larger version of the logo and run this script again: the website, the admin
panel and the Flutter app (bimyou_client) are updated in one go.
Needs only Pillow (pip install pillow).
"""
import json
import os
import sys

from PIL import Image, ImageDraw

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
MASTER = os.path.join(ROOT, 'branding', 'bimyon_logo.png')
WHITE = (255, 255, 255, 255)
logo = Image.open(MASTER).convert('RGBA')


def fit(canvas, scale, bg=None, rounded=0.0, margin=0.0):
    """Logo centred on a canvas (w, h); the logo fills `scale` of the smaller side."""
    w, h = canvas if isinstance(canvas, tuple) else (canvas, canvas)
    img = Image.new('RGBA', (w, h), (0, 0, 0, 0))
    if bg is not None:
        if rounded:
            m = int(min(w, h) * margin)
            ss = 4  # supersample the rounded rectangle for smooth corners
            mask = Image.new('L', (w * ss, h * ss), 0)
            ImageDraw.Draw(mask).rounded_rectangle(
                [m * ss, m * ss, (w - m) * ss - 1, (h - m) * ss - 1],
                radius=int((min(w, h) - 2 * m) * rounded * ss), fill=255)
            img.paste(Image.new('RGBA', (w, h), bg), (0, 0), mask.resize((w, h), Image.LANCZOS))
        else:
            img = Image.new('RGBA', (w, h), bg)
    box = min(w, h) * scale
    k = min(box / logo.width, box / logo.height)
    lw, lh = max(1, round(logo.width * k)), max(1, round(logo.height * k))
    small = logo.resize((lw, lh), Image.LANCZOS)
    img.alpha_composite(small, ((w - lw) // 2, (h - lh) // 2))
    return img


def save(img, rel, opaque=False):
    path = os.path.join(ROOT, rel)
    os.makedirs(os.path.dirname(path), exist_ok=True)
    if opaque:
        img = img.convert('RGB')
    img.save(path, optimize=True)
    print('  wrote', rel, img.size)


def wide(width=640):
    k = width / logo.width
    return logo.resize((width, round(logo.height * k)), Image.LANCZOS)


# ---------------------------------------------------------------- website + admin
def website():
    base = 'bimyou-backend/public'
    print('Website / backend')
    save(wide(), f'{base}/images/logo_mark.png')
    save(wide(), f'{base}/images/logo_full.png')
    save(fit((1200, 630), 0.8, bg=WHITE), f'{base}/images/og-logo.png', opaque=True)
    save(fit(180, 0.8, bg=WHITE), f'{base}/apple-touch-icon.png', opaque=True)
    save(fit(32, 0.94), f'{base}/favicon-32x32.png')
    save(fit(16, 0.94), f'{base}/favicon-16x16.png')
    ico = fit(256, 0.94)
    ico.save(os.path.join(ROOT, base, 'favicon.ico'), sizes=[(16, 16), (32, 32), (48, 48), (64, 64), (128, 128), (256, 256)])
    print('  wrote', f'{base}/favicon.ico')


# ---------------------------------------------------------------- Flutter apps
ANDROID = {'mdpi': 48, 'hdpi': 72, 'xhdpi': 96, 'xxhdpi': 144, 'xxxhdpi': 192}


def flutter_app(app):
    if not os.path.isdir(os.path.join(ROOT, app)):
        return
    print(app)
    save(wide(), f'{app}/assets/images/logo_mark.png')
    save(wide(), f'{app}/assets/images/logo_full.png')
    save(fit(1024, 0.78, bg=WHITE), f'{app}/branding/app_icon.png', opaque=True)
    save(fit(1024, 0.56), f'{app}/branding/app_icon_foreground.png')
    save(fit(1152, 0.58), f'{app}/branding/splash_logo.png')

    res = f'{app}/android/app/src/main/res'
    for d, px in ANDROID.items():
        save(fit(px, 0.8, bg=WHITE), f'{res}/mipmap-{d}/ic_launcher.png', opaque=True)
        save(fit(round(px * 108 / 48), 0.56), f'{res}/mipmap-{d}/ic_launcher_foreground.png')

    save(fit(32, 0.94), f'{app}/web/favicon.png')
    save(fit(192, 0.8, bg=WHITE), f'{app}/web/icons/Icon-192.png', opaque=True)
    save(fit(512, 0.8, bg=WHITE), f'{app}/web/icons/Icon-512.png', opaque=True)
    save(fit(192, 0.56, bg=WHITE), f'{app}/web/icons/Icon-maskable-192.png', opaque=True)
    save(fit(512, 0.56, bg=WHITE), f'{app}/web/icons/Icon-maskable-512.png', opaque=True)

    # iOS: every size listed by the asset catalog (opaque, no rounded corners: iOS rounds them).
    ios = os.path.join(ROOT, app, 'ios/Runner/Assets.xcassets/AppIcon.appiconset')
    if os.path.isdir(ios):
        contents = json.load(open(os.path.join(ios, 'Contents.json')))
        for item in contents.get('images', []):
            name = item.get('filename')
            if not name:
                continue
            size = float(item['size'].split('x')[0]) * int(item['scale'].rstrip('x'))
            save(fit(round(size), 0.78, bg=WHITE), f'{app}/ios/Runner/Assets.xcassets/AppIcon.appiconset/{name}', opaque=True)

    # macOS: rounded white tile with a margin, as the platform expects.
    mac = os.path.join(ROOT, app, 'macos/Runner/Assets.xcassets/AppIcon.appiconset')
    if os.path.isdir(mac):
        for name in sorted(os.listdir(mac)):
            if name.startswith('app_icon_') and name.endswith('.png'):
                px = int(name[len('app_icon_'):-4])
                save(fit(px, 0.62, bg=WHITE, rounded=0.225, margin=0.1), f'{app}/macos/Runner/Assets.xcassets/AppIcon.appiconset/{name}')

    # Windows
    win = f'{app}/windows/runner/resources/app_icon.ico'
    if os.path.isfile(os.path.join(ROOT, win)):
        fit(256, 0.8, bg=WHITE, rounded=0.2, margin=0.04).save(
            os.path.join(ROOT, win), sizes=[(16, 16), (24, 24), (32, 32), (48, 48), (64, 64), (128, 128), (256, 256)])
        print('  wrote', win)


if __name__ == '__main__':
    only = sys.argv[1:] or ['web', 'bimyou_client']
    if 'web' in only:
        website()
    for a in ('bimyou_client',):
        if a in only:
            flutter_app(a)
