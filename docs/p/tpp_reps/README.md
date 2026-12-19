# 台灣民眾黨黨員代表選舉 2022・2024・2026 三屆對照

網址：https://tainan.olc.tw/p/tpp_reps/

## 資料來源

- 2026 第四屆：[第三屆黨主席暨第四屆黨員代表各縣市候選人《選舉公報》](https://drive.google.com/drive/folders/123FBeovXuI9yNYSuvQ_XHAfFQbxnKbTv)
- 2024 第三屆：`../tpp2024/candidates.json`（照片直接引用 `../tpp2024/photos/`）
- 2022 第二屆：`../tpp2024/2022/candidates.json`（原始資料無照片、無當選紀錄）

## 更新流程

```bash
# 1. 公報 PDF 轉 CSV 與照片（可一次給多個檔）
pip install pdfplumber pillow
python3 scripts/00_parse_pdf.py 第四屆黨員代表選舉公報-臺北市.pdf ...

# 2. 人工檢查 csv/2026/*.csv（學歷、經歷擠在同一格時可能黏在一起）

# 3. 開票後在 votes.csv 填入得票數、當選（1/0）、備註、得票來源（看板／初稿）
#    當選欄留空＝待核實；同票跨當選線者會自動加註抽籤結果

# 4. 合併成 data.json，並更新分享預覽圖
php scripts/01_merge.php
python3 scripts/02_og_image.py
```

跨屆以姓名歸戶，同名同姓的不同人可能被併在一起。
