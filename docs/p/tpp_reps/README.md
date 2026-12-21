# 台灣民眾黨黨員代表選舉 2020・2022・2024・2026 四屆對照

網址：https://tainan.olc.tw/p/tpp_reps/

## 資料來源

- 2026 第四屆：[第三屆黨主席暨第四屆黨員代表各縣市候選人《選舉公報》](https://drive.google.com/drive/folders/123FBeovXuI9yNYSuvQ_XHAfFQbxnKbTv)
- 2024 第三屆：`../tpp2024/candidates.json`（照片直接引用 `../tpp2024/photos/`）
- 2022 第二屆：`../tpp2024/2022/candidates.json`（原始資料無照片；當選依[開票直播](https://www.youtube.com/watch?v=W7cp0RAA7TY)看板整理，含身心障礙增額 1 席與單一性別三分之一遞補 4 席）
- 2020 第一屆：`../tpp2024/2020/candidates.json`（原始資料無照片；當選結果依黨部公告標記，見 `csv/2020/elected.csv`）

## 更新流程

```bash
# 1. 公報 PDF 轉 CSV 與照片（可一次給多個檔）
pip install pdfplumber pillow
python3 scripts/00_parse_pdf.py 第四屆黨員代表選舉公報-臺北市.pdf ...

# 2. 人工檢查 csv/2026/*.csv（學歷、經歷擠在同一格時可能黏在一起）

# 3. 開票結果：從試算表匯入（會套用 results_overrides.csv 的人工更正）
pip install openpyxl
python3 scripts/import_results.py 台灣民眾黨第四屆黨員代表候選人名冊.xlsx
#    也可以直接編輯 votes.csv；當選欄留空＝待核實

# 4. 合併成 data.json，並更新分享預覽圖
php scripts/01_merge.php
python3 scripts/02_og_image.py
```

## 當選一致性檢查

`01_merge.php` 會逐一檢查各選舉區（排除增額當選）：

- 當選人數超過應選名額 → 整區當選改為待核實（例：來源表宜蘭縣應選 3 名卻標 7 人當選）
- 未當選者得票高於當選者 → 只有得票落在矛盾區間的人改為待核實
- 同票跨當選線屬於抽籤結果，不算矛盾，並自動加註
- 備註含「增額」者不佔應選名額；備註含「性別」者（全國任一性別不低於三分之一的遞補與改列）佔名額但不依得票排序
- 這兩類需在 `results_overrides.csv` 明確註記並附來源，程式不自行推算（性別遞補是全國統一計算，無法從單一選區判斷）

人工確認過的更正寫進 `results_overrides.csv`（附理由），重新匯入時不會被蓋掉。

跨屆以姓名歸戶，同名同姓的不同人可能被併在一起。已知跨屆姓名格式不同者（如原住民姓名空格差異）以 `$nameAliases` 對照表統一。
