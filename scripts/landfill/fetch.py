#!/usr/bin/env python3
"""
Crawl landfill data from https://landfill.moenv.gov.tw/Landfill_map.aspx
Outputs GeoJSON to docs/p/landfill/data/landfill.json
"""

import json
import os
import re
import sys
import time

import requests
from bs4 import BeautifulSoup

URL = "https://landfill.moenv.gov.tw/Landfill_map.aspx"

COUNTIES = {
    "1": "連江縣", "2": "金門縣", "3": "澎湖縣",
    "4": "臺北市", "5": "新北市", "6": "基隆市",
    "7": "桃園市", "8": "宜蘭縣", "9": "新竹市",
    "10": "新竹縣", "11": "苗栗縣", "12": "台中市",
    "13": "花蓮縣", "14": "彰化縣", "15": "雲林縣",
    "16": "南投縣", "17": "嘉義市", "18": "嘉義縣",
    "19": "台南市", "20": "高雄市", "21": "臺東縣",
    "22": "屏東縣",
}


def get_form_fields(soup):
    return {
        "__VIEWSTATE": soup.find("input", {"name": "__VIEWSTATE"})["value"],
        "__VIEWSTATEGUID": soup.find("input", {"name": "__VIEWSTATEGUID"})["value"],
        "__EVENTVALIDATION": soup.find("input", {"name": "__EVENTVALIDATION"})["value"],
    }


def parse_entries(soup):
    ph1 = soup.find("div", {"id": "ContentPlaceHolder1_ph1"})
    if not ph1:
        return []

    tags = ph1.find_all(["h4", "h5"])
    entries = []
    current = {}

    for tag in tags:
        text = tag.get_text(strip=True)
        if "掩埋場名稱" in text:
            if current.get("name"):
                entries.append(current)
            current = {}
        elif tag.name == "h5":
            if text.startswith("縣市別："):
                current["county"] = text.replace("縣市別：", "").strip()
            elif text.startswith("鄉鎮："):
                current["township"] = text.replace("鄉鎮：", "").strip()
            elif text.startswith("大門座標X："):
                current["lng"] = text.replace("大門座標X：", "").strip()
            elif text.startswith("大門座標Y："):
                current["lat"] = text.replace("大門座標Y：", "").strip()
            elif text.startswith("設計掩埋容量："):
                current["design_capacity"] = text.replace("設計掩埋容量：", "").strip()
            elif text.startswith("剩餘掩埋容量："):
                current["remaining_capacity"] = text.replace("剩餘掩埋容量：", "").strip()
            else:
                tag_id = tag.get("id", "")
                if re.match(r"tab-\d+$", tag_id):
                    idx = int(tag_id.split("-")[1])
                    if idx % 8 == 2 or (idx - 2) % 8 == 0:
                        current["name"] = text

    if current.get("name"):
        entries.append(current)

    return entries


def main():
    script_dir = os.path.dirname(os.path.abspath(__file__))
    project_root = os.path.join(script_dir, "..", "..")
    output_path = os.path.join(project_root, "docs", "p", "landfill", "data", "landfill.json")

    session = requests.Session()
    session.headers.update({
        "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"
    })

    print("Fetching initial page...")
    r = session.get(URL)
    r.raise_for_status()
    soup = BeautifulSoup(r.text, "html.parser")
    fields = get_form_fields(soup)

    all_entries = []

    for county_id, county_name in COUNTIES.items():
        print(f"Fetching {county_name} (id={county_id})...")

        data = {
            "__EVENTTARGET": "ctl00$ContentPlaceHolder1$DropDownList_map",
            "__EVENTARGUMENT": "",
            **fields,
            "ctl00$ContentPlaceHolder1$DropDownList_map": county_id,
        }

        r = session.post(URL, data=data)
        r.raise_for_status()
        soup = BeautifulSoup(r.text, "html.parser")
        fields = get_form_fields(soup)

        entries = parse_entries(soup)
        all_entries.extend(entries)

        page_btns = soup.find_all("a", id=re.compile(r"ContentPlaceHolder1_mainlbtn\d+"))
        total_pages = len(page_btns)

        for page_idx in range(1, total_pages):
            btn_name = f"ctl00$ContentPlaceHolder1$mainlbtn{page_idx}"
            print(f"  Page {page_idx + 1}/{total_pages}...")

            data = {
                "__EVENTTARGET": btn_name,
                "__EVENTARGUMENT": "",
                **fields,
                "ctl00$ContentPlaceHolder1$DropDownList_map": county_id,
            }

            r = session.post(URL, data=data)
            r.raise_for_status()
            soup = BeautifulSoup(r.text, "html.parser")
            fields = get_form_fields(soup)

            entries = parse_entries(soup)
            all_entries.extend(entries)

            time.sleep(0.5)

        time.sleep(0.5)

    print(f"\nTotal entries: {len(all_entries)}")

    features = []
    skipped = 0
    for entry in all_entries:
        try:
            lng = float(entry.get("lng", 0))
            lat = float(entry.get("lat", 0))
        except (ValueError, TypeError):
            skipped += 1
            continue

        if lng == 0 or lat == 0:
            skipped += 1
            continue

        try:
            design_cap = float(entry.get("design_capacity", 0))
        except (ValueError, TypeError):
            design_cap = 0

        try:
            remain_cap = float(entry.get("remaining_capacity", 0))
        except (ValueError, TypeError):
            remain_cap = 0

        feature = {
            "type": "Feature",
            "geometry": {
                "type": "Point",
                "coordinates": [lng, lat],
            },
            "properties": {
                "name": entry.get("name", ""),
                "county": entry.get("county", ""),
                "township": entry.get("township", ""),
                "design_capacity": design_cap,
                "remaining_capacity": remain_cap,
            },
        }
        features.append(feature)

    geojson = {
        "type": "FeatureCollection",
        "features": features,
    }

    os.makedirs(os.path.dirname(output_path), exist_ok=True)
    with open(output_path, "w", encoding="utf-8") as f:
        json.dump(geojson, f, ensure_ascii=False, indent=2)

    print(f"Saved {len(features)} features to {output_path}")
    if skipped:
        print(f"Skipped {skipped} entries with invalid coordinates")


if __name__ == "__main__":
    main()
