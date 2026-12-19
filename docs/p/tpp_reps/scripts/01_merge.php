<?php
/**
 * 台灣民眾黨黨員代表選舉 第二屆（2022）、第三屆（2024）、第四屆（2026）全國資料整合
 *
 * 輸入：
 *   csv/2026/{選舉區}.csv                  第四屆選舉公報整理（取得哪個縣市就放哪個）
 *   photos/2026/{選舉區}/-NNN.jpg          第四屆公報照片（NNN 為號次）
 *   votes.csv                              第四屆開票結果：選舉區,號次,姓名,得票數,當選(1/0),備註,得票來源(看板/確認/交叉核對/初稿)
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
        // 同票同名次
        $prevVotes = null;
        $prevRank = 0;
        foreach ($sorted as $i => $c) {
            if ($c['votes'] === null) {
                $rank[$c['姓名']] = null;
                continue;
            }
            if ($c['votes'] !== $prevVotes) {
                $prevRank = $i + 1;
                $prevVotes = $c['votes'];
            }
            $rank[$c['姓名']] = $prevRank;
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

/**
 * 女性保障名額：應選名額三分之一（四捨五入）；得票前 N 名女性不足時，由得票最高的女性遞補、
 * 得票最低的男性當選人改列未當選。來源表的當選標記與此推算一致時，回傳被替換的參選人，否則回傳 null。
 * （新北市吳建儀、苗栗縣徐筱啡屬此情形；目前資料未見男性保障案例，故只推算女性。）
 */
function genderQuotaSwap(array $items, array $idx, $seats)
{
    usort($idx, function ($a, $b) use ($items) {
        return $items[$b]['votes'] - $items[$a]['votes'];
    });
    $women = array_filter($idx, function ($i) use ($items) {
        return $items[$i]['性別'] === '女';
    });
    $need = min((int)floor($seats / 3 + 0.5), count($women));
    $win = array_slice($idx, 0, $seats);
    $in = [];
    $out = [];
    while (count(array_filter($win, function ($i) use ($items) {
        return $items[$i]['性別'] === '女';
    })) < $need) {
        $men = array_values(array_filter($win, function ($i) use ($items) {
            return $items[$i]['性別'] !== '女';
        }));
        $drop = end($men);
        $add = null;
        foreach ($idx as $i) {
            if ($items[$i]['性別'] === '女' && !in_array($i, $win, true)) {
                $add = $i;
                break;
            }
        }
        if ($drop === false || $add === null) {
            return null;
        }
        $win = array_values(array_diff($win, [$drop]));
        $win[] = $add;
        $in[] = $add;
        $out[] = $drop;
    }
    if (!$in) {
        return null;
    }
    // 以（得票、性別）比對，同票者由抽籤決定，不比對個人
    $sig = function ($list) use ($items) {
        $r = array_map(function ($i) use ($items) {
            return $items[$i]['votes'] . $items[$i]['性別'];
        }, $list);
        sort($r);
        return $r;
    };
    $marked = array_values(array_filter($idx, function ($i) use ($items) {
        return $items[$i]['elected'] === true;
    }));
    if ($sig($win) !== $sig($marked)) {
        return null;
    }
    // 回傳實際被標記的人（處理同票時的個人差異）
    $inMarked = array_values(array_filter($marked, function ($i) use ($items, $in) {
        foreach ($in as $j) {
            if ($items[$i]['votes'] === $items[$j]['votes'] && $items[$i]['性別'] === $items[$j]['性別']) {
                return true;
            }
        }
        return false;
    }));
    $outMarked = array_values(array_filter($idx, function ($i) use ($items, $out) {
        if ($items[$i]['elected'] !== false) {
            return false;
        }
        foreach ($out as $j) {
            if ($items[$i]['votes'] === $items[$j]['votes'] && $items[$i]['性別'] === $items[$j]['性別']) {
                return true;
            }
        }
        return false;
    }));
    return ['in' => $inMarked, 'out' => $outMarked];
}

$elections = [];

// ---- 2026 第四屆 ----
$results = [];
if (file_exists($basePath . '/votes.csv')) {
    $fh = fopen($basePath . '/votes.csv', 'r');
    fgetcsv($fh);
    while ($row = fgetcsv($fh)) {
        if (count($row) < 5) {
            continue;
        }
        $results[normCity($row[0]) . '_' . trim($row[1])] = [
            'votes' => trim($row[3]) === '' ? null : intval($row[3]),
            'elected' => trim($row[4]) === '' ? null : (bool)intval($row[4]),
            'note' => trim($row[5] ?? ''),
            'draft' => trim($row[6] ?? '') === '初稿',
            'src' => trim($row[6] ?? ''),
        ];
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
            'note' => $results[$key]['note'] ?? '',
            'votes_draft' => $results[$key]['draft'] ?? false,
            'votes_src' => $results[$key]['src'] ?? '',
            'fb' => '',
        ];
    }
    fclose($fh);
}
// 選舉投票公告各縣市應選名額（僅計票選席次，不含增額）
$seats2026 = [
    '基隆市' => 2, '台北市' => 19, '新北市' => 20, '桃園市' => 10, '新竹市' => 3, '新竹縣' => 3,
    '苗栗縣' => 3, '台中市' => 12, '彰化縣' => 5, '南投縣' => 2, '雲林縣' => 5, '嘉義市' => 1,
    '嘉義縣' => 2, '台南市' => 7, '高雄市' => 9, '屏東縣' => 2, '宜蘭縣' => 3, '花蓮縣' => 2,
    '台東縣' => 1, '澎湖縣' => 1, '金門縣' => 1, '連江縣' => 1,
];

/*
 * 當選標記一致性檢查（防止來源表標記錯誤直接上線，例如宜蘭縣應選 3 名卻標 7 人當選）
 * 每個選舉區排除「增額當選」（不佔應選名額）後：
 *   1. 當選人數不可超過應選名額
 *   2. 得票齊全時，當選者的得票不可低於未當選者（同票者由抽籤決定，不算矛盾）；
 *      備註含「性別保障」者（保障當選、因而改列未當選）佔名額但不依得票排序，不納入此項比較
 * 違反 1 者整區改為待核實（null）；違反 2 者只把得票落在矛盾區間的人改為待核實。
 */
$unverified = [];
$votesMissing = [];
$byDistrict = [];
foreach ($items as $i => $c) {
    $byDistrict[$c['選舉區']][] = $i;
}
foreach ($byDistrict as $district => $idx) {
    $regular = array_values(array_filter($idx, function ($i) use ($items) {
        return strpos($items[$i]['note'], '增額') === false;
    }));
    $hasVotes = array_filter($regular, function ($i) use ($items) {
        return $items[$i]['votes'] !== null;
    });
    if (count($hasVotes) < count($regular)) {
        $votesMissing[] = $district;
    }
    $marked = array_filter($regular, function ($i) use ($items) {
        return $items[$i]['elected'] !== null;
    });
    if (!$marked) {
        continue;
    }
    $elected = array_filter($regular, function ($i) use ($items) {
        return $items[$i]['elected'] === true;
    });
    $seats = $seats2026[$district] ?? 0;
    $problems = [];
    if (count($elected) > $seats) {
        $problems[] = '當選 ' . count($elected) . ' 人超過應選 ' . $seats . ' 名';
    }
    if (count($marked) < count($regular)) {
        $problems[] = '部分參選人缺當選標記';
    }
    if ($problems) {
        // 人數就不對：整區當選標記都不可信
        fwrite(STDERR, "警告 {$district}：" . implode('；', $problems) . "，整區當選改為待核實\n");
        $unverified[$district] = 'all';
        foreach ($regular as $i) {
            $items[$i]['elected'] = null;
        }
        continue;
    }
    $ordered = array_values(array_filter($regular, function ($i) use ($items) {
        return strpos($items[$i]['note'], '性別保障') === false;
    }));
    if (count($hasVotes) === count($regular)) {
        $minElected = null;
        $maxLost = null;
        foreach ($ordered as $i) {
            if ($items[$i]['elected'] === true) {
                $minElected = $minElected === null ? $items[$i]['votes'] : min($minElected, $items[$i]['votes']);
            } elseif ($items[$i]['elected'] === false) {
                $maxLost = $maxLost === null ? $items[$i]['votes'] : max($maxLost, $items[$i]['votes']);
            }
        }
        if ($minElected !== null && $maxLost !== null && $maxLost > $minElected) {
            $swap = genderQuotaSwap($items, $regular, $seats);
            if ($swap !== null) {
                // 符合「女性保障三分之一（四捨五入）」推算結果，不算矛盾
                foreach ($swap['in'] as $i) {
                    if ($items[$i]['note'] === '') {
                        $items[$i]['note'] = '依性別保障當選（依規則推算）';
                    }
                }
                foreach ($swap['out'] as $i) {
                    if ($items[$i]['note'] === '') {
                        $items[$i]['note'] = '因性別保障名額改列未當選（依規則推算）';
                    }
                }
                continue;
            }
            // 得票順序矛盾：可能是得票或當選標記有誤，只把矛盾區間內的人改為待核實
            $names = [];
            foreach ($ordered as $i) {
                if ($items[$i]['votes'] >= $minElected && $items[$i]['votes'] <= $maxLost) {
                    $items[$i]['elected'] = null;
                    $names[] = $items[$i]['姓名'] . $items[$i]['votes'];
                }
            }
            fwrite(STDERR, "警告 {$district}：未當選者得票（{$maxLost}）高於當選者（{$minElected}），待核實：" . implode('、', $names) . "\n");
            $unverified[$district] = 'partial';
        }
    }
}

// 同票橫跨當選線時以抽籤決定，自動加註
$tieGroups = [];
foreach ($items as $i => $c) {
    if ($c['votes'] !== null && $c['elected'] !== null && strpos($c['note'], '性別保障') === false && strpos($c['note'], '增額') === false) {
        $tieGroups[$c['選舉區'] . '_' . $c['votes']][] = $i;
    }
}
foreach ($tieGroups as $idx) {
    $states = array_unique(array_map(function ($i) use ($items) {
        return $items[$i]['elected'];
    }, $idx));
    if (count($idx) > 1 && count($states) > 1) {
        foreach ($idx as $i) {
            $tieNote = '同票 ' . count($idx) . ' 人，抽籤' . ($items[$i]['elected'] ? '決定當選' : '未當選');
            if (in_array($items[$i]['note'], ['', '同票抽籤'], true)) {
                $items[$i]['note'] = $tieNote;
            }
        }
    }
}
$elections[] = [
    'year' => '2026',
    'term' => '第四屆',
    'note' => '2026/12/19 網路投票；得票依開票直播整理',
    'source' => 'https://drive.google.com/drive/folders/123FBeovXuI9yNYSuvQ_XHAfFQbxnKbTv',
    'results_source' => 'https://www.youtube.com/live/OWJ_xJeM2aA',
    'seats' => $seats2026,
    'unverified' => $unverified,
    'votes_missing' => $votesMissing,
    'no_candidates' => ['嘉義市'],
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
            'draft' => $c['votes_draft'] ?? false,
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
