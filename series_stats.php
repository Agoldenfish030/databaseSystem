<?php
session_start();
// 支援先前放在 htdocs 外的 .env，以及組員目前使用的同層 .env。
if (!is_file(__DIR__.'/.env')) {
    require_once __DIR__.'/load_env.php';
    loadEnv(dirname($_SERVER['DOCUMENT_ROOT']).'/g3-watchlist/.env');
}
require_once __DIR__.'/load_db.php';
require_once __DIR__.'/series_db_compat.php';
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// 固定三個狀態，讓沒有作品的狀態也能顯示 0。
$counts = ['已觀看'=>0, '觀看中'=>0, '尚未觀看'=>0];
$error = '';
try {
    // 同一個讀取交易，避免同時有人編輯時三區的總數不一致。
    if ($conn instanceof PDO) $conn->beginTransaction();
    else $conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);

    // 1. 各觀看狀態的作品數量。
    $result = g3Rows($conn, "SELECT Status, COUNT(*) AS total FROM series GROUP BY Status");
    foreach ($result as $row) {
        $counts[$row['Status']] = (int)$row['total'];
    }

    // 2. 類型。LEFT JOIN 保留空類型，COUNT(SeriesID) 只計算實際作品。
    $categories = g3Rows($conn, "
        SELECT c.CategoryID AS id, c.Name,
               COUNT(s.SeriesID) AS total,
               SUM(CASE WHEN s.Status = '已觀看' THEN 1 ELSE 0 END) AS watched,
               getCategoryAvgRating(c.CategoryID) AS score
        FROM category c LEFT JOIN series s ON c.CategoryID = s.CategoryID
        GROUP BY c.CategoryID, c.Name
        ORDER BY total DESC, c.CategoryID ASC
    ");

    // 3. 風格。AVG 會略過未評分的 NULL。
    $genres = g3Rows($conn, "
        SELECT g.GenreID AS id, g.Name,
               COUNT(s.SeriesID) AS total,
               SUM(CASE WHEN s.Status = '已觀看' THEN 1 ELSE 0 END) AS watched,
               ROUND(AVG(s.Rating), 2) AS score
        FROM genre g LEFT JOIN series s ON g.GenreID = s.GenreID
        GROUP BY g.GenreID, g.Name
        ORDER BY total DESC, g.GenreID ASC
    ");
    $conn->commit();
} catch (PDOException | mysqli_sql_exception $e) {
    if (!($conn instanceof PDO) || $conn->inTransaction()) $conn->rollback();
    $error = '無法讀取統計資料，請確認三張表的欄位與讀取權限。MariaDB '.g3Errno($e);
}
$total = array_sum($counts);
function percent($n, $total) {
    return $total ? round(100 * $n / $total, 1) : 0;
}
$finished = percent($counts['已觀看'], $total);
$second = percent($counts['已觀看'] + $counts['觀看中'], $total);

// 使用列表現有的 GET 篩選欄位，點擊名稱即可查看對應作品。
function groupTable($label, $key, $rows, $total) {
?>
<section class="group <?=h($key)?>">
<h2>各<?=$label?>統計 <small><?=count($rows)?> 種</small></h2>
<?php if (!$rows): ?><p>尚未建立<?=$label?>。</p>
<?php else: ?>
<table aria-label="各<?=$label?>統計">
<thead><tr><th><?=$label?></th><th>作品數</th><th>已觀看</th><th>平均評分</th></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr>
<th scope="row"><a href="series.php?<?=h(http_build_query([$key=>[$row['id']]]))?>"><?=h($row['Name'])?></a></th>
<td><div class="number"><div class="track" aria-hidden="true"><div style="width:<?=percent($row['total'], $total)?>%"></div></div><?= (int)$row['total'] ?></div></td>
<td><?= (int)$row['watched'] ?></td>
<td><?= $row['score'] === null ? '—' : '<span class="star">★</span> '.number_format((float)$row['score'], 2) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</section>
<?php } ?>
<!doctype html>
<html lang="zh-Hant"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>觀看統計｜影集管理系統</title>
<script src="theme.js?v=<?=filemtime(__DIR__.'/theme.js')?>"></script>
<link rel="stylesheet" href="series.css?v=<?=filemtime(__DIR__.'/series.css')?>">
<link rel="stylesheet" href="series_stats.css?v=<?=filemtime(__DIR__.'/series_stats.css')?>">
</head><body><main>
<nav><strong>影集管理系統</strong><div class="nav-actions"><a href="main.php">← 返回主頁</a><button type="button" class="theme-toggle" data-theme-toggle aria-label="切換深色模式"></button></div></nav>
<header><h1>觀看統計</h1><small>統計範圍為全部影集</small></header>
<?php if ($error): ?><p role="alert"><?=h($error)?></p>
<?php else: ?>
<section class="overview">
<div class="ring" style="--first:<?=$finished?>%;--second:<?=$second?>%">
<div><strong><?=$total ? $finished.'%' : '—'?></strong>觀看完成率</div>
</div>
<div class="summary">
<h2>觀看狀態 <small>共 <?=$total?> 部</small></h2>
<?php if (!$total): ?><p>尚無影集，新增後即可查看完成率。</p><?php endif; ?>
<div class="statuses">
<?php foreach ($counts as $state=>$count): ?>
<a href="series.php?<?=h(http_build_query(['status'=>$state]))?>">
<span class="label"><?=h($state)?></span>
<span><strong><?=$count?></strong> 部</span>
<small><?=$total ? percent($count,$total).'%' : '—'?></small>
</a>
<?php endforeach; ?>
</div>
</div>
</section>
<div class="tables">
<?php groupTable('類型','cat',$categories,$total); groupTable('風格','genre',$genres,$total); ?>
</div>
<p class="hint">點選狀態、類型或風格可查看作品。長條表示占全部作品的比例，平均評分只計入已評分作品，無評分時顯示「—」。</p>
<?php endif; ?>
</main></body></html>
