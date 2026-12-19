#!/usr/bin/env python3
"""
第四屆（2026）黨員代表選舉公報 PDF 轉 CSV 與照片

用法：
    pip install pdfplumber pillow
    python3 scripts/00_parse_pdf.py 第四屆黨員代表選舉公報-臺南市.pdf

輸出：
    csv/2026/{選舉區}.csv
    photos/2026/{選舉區}/-NNN.jpg   （NNN 為號次）

公報每列一位參選人，欄位：選舉區、號次、照片、姓名、出生年、性別、特殊身分、戶籍城市、戶籍地區、學歷、經歷、政見。
學歷、經歷、政見會把版面造成的斷行接回去，但多筆學歷擠在同一格時仍可能黏在一起，轉完請人工檢查一次。
"""
import csv
import os
import re
import sys

import pdfplumber
from PIL import Image

BASE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
COLS = ['選舉區', '號次', '照片', '姓名', '出生年', '性別', '特殊身分', '戶籍城市', '戶籍地區', '學歷', '經歷', '政見']
PUNCT = re.compile(r'[。！!？?：:；;」】》）)]$')
MARKER = re.compile(r'^([一二三四五六七八九十]+、|\d+[\.、]|【|《|第[一二三四五六七八九十]個)')


def cell_text(page, bbox):
    """依每行右緣是否貼齊欄位判斷是否為自動換行。"""
    lines = page.crop(bbox).extract_text_lines(layout=False)
    res, prev_full = '', False
    for ln in lines:
        t = ln['text'].strip()
        if not t:
            continue
        if res:
            res += '' if prev_full else '\n'
        res += t
        size = ln['chars'][-1]['size'] if ln['chars'] else 10
        prev_full = (bbox[2] - ln['x1']) < size * 1.6 and not PUNCT.search(t)
    return res


def join_wrapped(text):
    """補接右緣判斷漏掉的斷行（前一行夠長、沒有句尾符號、下一行不是條列開頭）。"""
    lines = text.split('\n')
    out = [lines[0]]
    for line in lines[1:]:
        prev = out[-1]
        if len(prev) >= 18 and not PUNCT.search(prev) and not MARKER.match(line):
            out[-1] = prev + line
        else:
            out.append(line)
    return '\n'.join(out)


def parse(pdf_path):
    rows = []
    with pdfplumber.open(pdf_path) as pdf:
        for page in pdf.pages:
            for table in page.find_tables():
                for r in table.rows:
                    cells = r.cells
                    if len(cells) != len(COLS) or any(c is None for c in cells):
                        continue
                    first = page.crop(cells[0]).extract_text() or ''
                    if '選舉' in first:
                        continue
                    d = {}
                    for key, bbox in zip(COLS, cells):
                        if key in ('學歷', '經歷', '政見'):
                            d[key] = cell_text(page, bbox)
                        else:
                            d[key] = re.sub(r'\s+', '', page.crop(bbox).extract_text() or '')
                    d['政見'] = join_wrapped(d['政見'])
                    d['照片'] = ''
                    if d['姓名']:
                        rows.append(d)
    return rows


def extract_photos(pdf_path, rows, district):
    """依照片在表格中的位置對應到參選人列，沒附照片的參選人不會讓後面的照片錯位。"""
    out_dir = os.path.join(BASE, 'photos', '2026', district)
    os.makedirs(out_dir, exist_ok=True)
    by_no = {r['號次']: r for r in rows}
    found = 0
    with pdfplumber.open(pdf_path) as pdf:
        for page in pdf.pages:
            for table in page.find_tables():
                for r in table.rows:
                    cells = r.cells
                    if len(cells) != len(COLS) or any(c is None for c in cells):
                        continue
                    no = re.sub(r'\s+', '', page.crop(cells[1]).extract_text() or '')
                    if no not in by_no:
                        continue
                    x0, top, x1, bottom = cells[2]
                    best = None
                    for img in page.images:
                        cx = (img['x0'] + img['x1']) / 2
                        cy = (img['top'] + img['bottom']) / 2
                        if x0 <= cx <= x1 and top <= cy <= bottom:
                            area = (img['x1'] - img['x0']) * (img['bottom'] - img['top'])
                            if best is None or area > best[0]:
                                best = (area, img)
                    if best is None:
                        print(f'{district} {no} 號 {by_no[no]["姓名"]}：公報未附照片', file=sys.stderr)
                        continue
                    img = best[1]
                    bbox = (max(img['x0'], x0), max(img['top'], top), min(img['x1'], x1), min(img['bottom'], bottom))
                    im = page.crop(bbox).to_image(resolution=300).original.convert('RGB')
                    im.thumbnail((600, 800))
                    im.save(os.path.join(out_dir, '-%03d.jpg' % int(no)), quality=85)
                    found += 1
    return found


def main():
    if len(sys.argv) < 2:
        print(__doc__)
        sys.exit(1)
    for pdf_path in sys.argv[1:]:
        rows = parse(pdf_path)
        if not rows:
            print(f'{pdf_path}: 找不到參選人表格', file=sys.stderr)
            continue
        district = rows[0]['選舉區'].replace('臺', '台')
        os.makedirs(os.path.join(BASE, 'csv', '2026'), exist_ok=True)
        csv_path = os.path.join(BASE, 'csv', '2026', district + '.csv')
        with open(csv_path, 'w', newline='', encoding='utf-8') as f:
            w = csv.writer(f)
            w.writerow(COLS)
            for r in rows:
                w.writerow([r[c] for c in COLS])
        extract_photos(pdf_path, rows, district)
        print(f'{district}: {len(rows)} 位參選人 -> {csv_path}')


if __name__ == '__main__':
    main()
