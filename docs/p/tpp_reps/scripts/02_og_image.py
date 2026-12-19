#!/usr/bin/env python3
"""依 data.json 產生 og_image.png（需 pillow 與 Noto Sans CJK 字型）"""
import json
import os

from PIL import Image, ImageDraw, ImageFont

BASE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BOLD = '/usr/share/fonts/opentype/noto/NotoSansCJK-Bold.ttc'
REGULAR = '/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc'
TC = 2  # ttc 中的繁體中文字型


def font(path, size):
    return ImageFont.truetype(path, size, index=TC)


W, H = 1200, 630
im = Image.new('RGB', (W, H))
d = ImageDraw.Draw(im)
for x in range(W):
    t = x / W
    d.line([(x, 0), (x, H)], fill=(int(0x13 + 0x15 * t), int(0x8f + 0x39 * t), int(0x8f + 0x39 * t)))

d.text((70, 70), '台灣民眾黨', font=font(BOLD, 44), fill='white')
d.text((70, 130), '黨員代表選舉', font=font(BOLD, 92), fill='white')
d.text((70, 250), '2022・2024・2026 三屆全國參選人對照', font=font(REGULAR, 40), fill='white')

data = json.load(open(os.path.join(BASE, 'data.json')))
x = 70
for e in sorted(data['elections'], key=lambda e: e['year']):
    d.rounded_rectangle([x, 350, x + 330, 530], radius=24, fill='white')
    d.text((x + 28, 370), f"{e['year']} {e['term']}", font=font(REGULAR, 32), fill=(19, 143, 143))
    d.text((x + 28, 420), f"{len(e['candidates'])} 位", font=font(BOLD, 64), fill=(30, 30, 30))
    x += 360
d.text((70, 565), 'tainan.olc.tw/p/tpp_reps', font=font(REGULAR, 28), fill='white')
im.save(os.path.join(BASE, 'og_image.png'))
