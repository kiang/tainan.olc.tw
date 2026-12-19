<?php
/**
 * 台灣民眾黨黨員代表選舉 第二屆（2022）、第三屆（2024）、第四屆（2026）全國資料整合
 *
 * 輸入：
 *   csv/2026/{選舉區}.csv                  第四屆選舉公報整理（取得哪個縣市就放哪個）
 *   photos/2026/{選舉區}/-NNN.jpg          第四屆公報照片（NNN 為號次）
 *   votes.csv                              第四屆開票結果（選填）：選舉區,號次,姓名,得票數,當選(1/0)
 *   ../tpp2024/candidates.json             第三屆（2024）
 *   ../tpp2024/2022/candidates.json        第二屆（2022）
 * 輸出：
 *   data.json   { districts, elections: [...三屆參選人...], people: [...跨屆對照...] }
 *
 * 2024 照片直接引用 ../tpp2024/photos，不重複存放。
 */
$basePath = dirname(__DIR__);

$districtOrder = [
    '基隆市', '台北市', '新北市', '桃園市', '新竹縣', '新竹市', '苗栗縣', '台中市', '彰化縣', '南投縣', '雲林縣',
    '嘉義縣', '嘉義市', '台南市', '高雄市', '屏東縣', '宜蘭縣', '花蓮縣', '台東縣', '澎湖縣', '金門縣', '連江縣',
];

function normCity($city)
{
    return str_replace('臺', '台', trim($city));
}

function clean($s)
{
    return trim(preg_replace('/[ \t]+/u', ' ', (string)$s));
}

function noOf($no)
{
    return $no === '' ? 999 : intval($no);
}

/** 同選舉區依得票排名次，再依選舉區、號次排序 */
function rankList(array $items, array $districtOrder)
{
    $groups = [];
    foreach ($items as $c) {
        $groups[$c['選舉區']][] = $c;
    }
    $out = [];
    foreach ($groups as $list) {
        $sorted = $list;
        usort($sorted, function ($a, $b) {
            return ($b['votes'] ?? -1) - ($a['votes'] ?? -1);
        });
        $rank = [];
        foreach ($sorted as $i => $c) {
            $rank[$c['姓名']] = $c['votes'] === null ? null : $i + 1;
        }
        foreach ($list as $c) {
            $c['rank'] = $rank[$c['姓名']];
            $c['total'] = count($list);
            $out[] = $c;
        }
    }
    usort($out, function ($a, $b) use ($districtOrder) {
        $d = array_search($a['選舉區'], $districtOrder) - array_search($b['選舉區'], $districtOrder);
        return $d !== 0 ? $d : noOf($a['號次']) - noOf($b['號次']);
    });
    return $out;
}

$elections = [];

// ---- 2026 第四屆 ----
$results = [];
if (file_exists($basePath . '/votes.csv')) {
    $fh = fopen($basePath . '/votes.csv', 'r');
    fgetcsv($fh);
    while ($row = fgetcsv($fh)) {
        if (count($row) >= 4 && trim($row[3]) !== '') {
            $results[normCity($row[0]) . '_' . trim($row[1])] = [
                'votes' => intval($row[3]),
                'elected' => isset($row[4]) && trim($row[4]) !== '' ? (bool)intval($row[4]) : null,
            ];
        }
    }
    fclose($fh);
}
$items = [];
$covered = [];
foreach (glob($basePath . '/csv/2026/*.csv') as $csvFile) {
    $fh = fopen($csvFile, 'r');
    $header = fgetcsv($fh);
    while ($row = fgetcsv($fh)) {
        if (count($row) !== count($header)) {
            continue;
        }
        $c = array_combine($header, array_map('trim', $row));
        $district = normCity($c['選舉區']);
        $covered[$district] = true;
        $no = $c['號次'];
        $key = $district . '_' . $no;
        $photo = 'photos/2026/' . $district . '/-' . str_pad($no, 3, '0', STR_PAD_LEFT) . '.jpg';
        $items[] = [
            '選舉區' => $district,
            '號次' => $no,
            '姓名' => $c['姓名'],
            '照片' => file_exists($basePath . '/' . $photo) ? $photo : '',
            '出生年' => $c['出生年'],
            '性別' => $c['性別'],
            '特殊身分' => $c['特殊身分'] === '無' ? '' : $c['特殊身分'],
            '戶籍地區' => (normCity($c['戶籍城市']) !== $district ? normCity($c['戶籍城市']) : '') . $c['戶籍地區'],
            '學歷' => $c['學歷'],
            '經歷' => $c['經歷'],
            '政見' => $c['政見'],
            'votes' => $results[$key]['votes'] ?? null,
            'elected' => $results[$key]['elected'] ?? null,
            'fb' => '',
        ];
    }
    fclose($fh);
}
$elections[] = [
    'year' => '2026',
    'term' => '第四屆',
    'note' => '2026/12/19 網路投票',
    'source' => 'https://drive.google.com/drive/folders/123FBeovXuI9yNYSuvQ_XHAfFQbxnKbTv',
    'covered' => array_values(array_intersect($districtOrder, array_keys($covered))),
    'candidates' => rankList($items, $districtOrder),
];

// ---- 2024 第三屆、2022 第二屆 ----
$past = [
    ['2024', '第三屆', $basePath . '/../tpp2024/candidates.json', '../tpp2024/'],
    ['2022', '第二屆', $basePath . '/../tpp2024/2022/candidates.json', '../tpp2024/2022/'],
];
foreach ($past as list($year, $term, $file, $source)) {
    $items = [];
    $covered = [];
    foreach (json_decode(file_get_contents($file), true) as $c) {
        $district = normCity($c['選舉區']);
        $covered[$district] = true;
        $home = normCity($c['戶籍城市']);
        $items[] = [
            '選舉區' => $district,
            '號次' => $c['號次'],
            '姓名' => $c['姓名'],
            '照片' => ($year === '2024' && $c['照片'] !== '') ? '../tpp2024/photos/' . $c['照片'] : '',
            '出生年' => $c['出生年'],
            '性別' => $c['性別'],
            '特殊身分' => in_array($c['特殊身分'], ['無', ''], true) ? '' : $c['特殊身分'],
            '戶籍地區' => ($home !== '' && $home !== $district ? $home : '') . $c['戶籍地區'],
            '學歷' => clean($c['學歷']),
            '經歷' => clean($c['經歷']),
            '政見' => clean($c['政見']),
            'votes' => ($c['votes'] === '' || $c['votes'] === null) ? null : intval($c['votes']),
            // 2022 原始資料沒有當選紀錄
            'elected' => $year === '2022' ? null : (bool)$c['elected'],
            'fb' => $c['fb'] ?? '',
        ];
    }
    $elections[] = [
        'year' => $year,
        'term' => $term,
        'note' => '',
        'source' => $source,
        'covered' => array_values(array_intersect($districtOrder, array_keys($covered))),
        'candidates' => rankList($items, $districtOrder),
    ];
}

// ---- 跨屆對照（以姓名歸戶）----
$people = [];
foreach ($elections as $e) {
    foreach ($e['candidates'] as $c) {
        $name = $c['姓名'];
        $people[$name]['name'] = $name;
        $people[$name]['records'][$e['year']] = [
            'd' => $c['選舉區'],
            'no' => $c['號次'],
            'votes' => $c['votes'],
            'rank' => $c['rank'],
            'total' => $c['total'],
            'elected' => $c['elected'],
        ];
    }
}
$people = array_values($people);
foreach ($people as &$p) {
    // 主要選舉區：最近一屆
    foreach (['2026', '2024', '2022'] as $y) {
        if (isset($p['records'][$y])) {
            $p['d'] = $p['records'][$y]['d'];
            break;
        }
    }
}
unset($p);
usort($people, function ($a, $b) use ($districtOrder) {
    $d = array_search($a['d'], $districtOrder) - array_search($b['d'], $districtOrder);
    if ($d !== 0) {
        return $d;
    }
    $cnt = count($b['records']) - count($a['records']);
    if ($cnt !== 0) {
        return $cnt;
    }
    foreach (['2026', '2024', '2022'] as $y) {
        $ra = $a['records'][$y] ?? null;
        $rb = $b['records'][$y] ?? null;
        if (($ra === null) !== ($rb === null)) {
            return $rb === null ? -1 : 1;
        }
        if ($ra !== null) {
            if ($ra['votes'] !== null || $rb['votes'] !== null) {
                return ($rb['votes'] ?? -1) - ($ra['votes'] ?? -1);
            }
            return noOf($ra['no']) - noOf($rb['no']);
        }
    }
    return 0;
});

file_put_contents($basePath . '/data.json', json_encode([
    'updated' => date('Y-m-d'),
    'districts' => $districtOrder,
    'elections' => $elections,
    'people' => $people,
], JSON_UNESCAPED_UNICODE));

foreach ($elections as $e) {
    echo $e['year'] . ': ' . count($e['candidates']) . ' candidates in ' . count($e['covered']) . " districts\n";
}
echo count($people) . " people\n";
