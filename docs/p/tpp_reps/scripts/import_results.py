#!/usr/bin/env python3
"""
從開票結果試算表產生 votes.csv，並套用 results_overrides.csv 的人工更正

用法：
    pip install openpyxl
    # 試算表「檔案 > 下載 > Microsoft Excel」存成 xlsx
    python3 scripts/import_results.py 台灣民眾黨第四屆黨員代表候選人名冊.xlsx
    php scripts/01_merge.php      # 會再做當選一致性檢查，有問題的選舉區自動改為待核實

試算表「開票結果」工作表欄位：選區、號次、候選人、得票數、當選狀態、來源／時間點
results_overrides.csv 欄位：選舉區、號次、欄位（得票數／當選／備註／得票來源）、值、理由
"""
import csv
import os
import sys

import openpyxl

BASE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ORDER = ['基隆市', '台北市', '新北市', '桃園市', '新竹縣', '新竹市', '苗栗縣', '台中市', '彰化縣', '南投縣', '雲林縣',
         '嘉義縣', '嘉義市', '台南市', '高雄市', '屏東縣', '宜蘭縣', '花蓮縣', '台東縣', '澎湖縣', '金門縣', '連江縣']
HEADER = ['選舉區', '號次', '姓名', '得票數', '當選', '備註', '得票來源']


def convert(row):
    district, no, name, votes, status, source = row[:6]
    district = district.replace('臺', '台')
    status = str(status or '')
    source = str(source or '')
    note = ''
    if '增額當選' in source:
        note = '身心障礙特殊身分增額當選'
    elif '無法就任' in status:
        note = '本人表示因公務人員身分無法就任，遞補待黨部認定'
    if status.startswith('未當選'):
        elected = '0'
    elif '當選' in status:
        elected = '1'
    else:
        elected = ''
    if votes is None:
        vsrc = ''
    elif 'Grok' in source or '未核板' in source:
        vsrc = '初稿'
    else:
        vsrc = '看板'
    return [district, str(int(no)), name, '' if votes is None else str(int(votes)), elected, note, vsrc]


def main():
    if len(sys.argv) < 2:
        print(__doc__)
        sys.exit(1)
    ws = openpyxl.load_workbook(sys.argv[1], data_only=True)['開票結果']
    rows = [convert(r) for r in ws.iter_rows(min_row=6, values_only=True) if r[0]]

    # 與公報名冊比對，避免號次或姓名錯位
    known = {}
    for d in ORDER:
        p = os.path.join(BASE, 'csv', '2026', d + '.csv')
        if os.path.exists(p):
            for r in csv.DictReader(open(p, encoding='utf-8')):
                known[(d, r['號次'])] = r['姓名']
    for r in rows:
        if known.get((r[0], r[1])) != r[2]:
            sys.exit(f'名冊不符：{r[0]} {r[1]} 號 試算表為 {r[2]}，公報為 {known.get((r[0], r[1]))}')
    missing = set(known) - {(r[0], r[1]) for r in rows}
    if missing:
        sys.exit(f'試算表缺少：{sorted(missing)}')

    # 人工更正
    index = {(r[0], r[1]): r for r in rows}
    applied = 0
    overrides = os.path.join(BASE, 'results_overrides.csv')
    if os.path.exists(overrides):
        for o in csv.DictReader(open(overrides, encoding='utf-8')):
            key = (o['選舉區'], o['號次'])
            if key not in index:
                sys.exit(f'更正對不到參選人：{key}')
            index[key][HEADER.index(o['欄位'])] = o['值']
            applied += 1

    rows.sort(key=lambda r: (ORDER.index(r[0]), int(r[1])))
    with open(os.path.join(BASE, 'votes.csv'), 'w', newline='', encoding='utf-8') as f:
        w = csv.writer(f)
        w.writerow(HEADER)
        w.writerows(rows)
    print(f'{len(rows)} 位參選人，套用 {applied} 筆人工更正 -> votes.csv')


if __name__ == '__main__':
    main()
