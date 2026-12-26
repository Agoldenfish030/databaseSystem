<?php
session_start();
// 支援先前放在 htdocs 外的 .env，以及組員目前使用的同層 .env。
if (!is_file(__DIR__.'/.env')) {
    require_once __DIR__.'/load_env.php';
    loadEnv(dirname($_SERVER['DOCUMENT_ROOT']).'/g3-watchlist/.env');
}
require_once __DIR__.'/load_db.php';
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$message = $_SESSION['series_message'] ?? '';
unset($_SESSION['series_message']);
$saveError = $_SESSION['series_error'] ?? '';
unset($_SESSION['series_error']);
$error = '';
$rows = [];
// 從網址讀取條件。排序限定在固定清單，所有搜尋值透過 bind_param 傳入。
function queryText($key) {
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
function selectedIds($key) {
    $ids = [];
    foreach ((array)($_GET[$key] ?? []) as $id) {
        if (is_string($id) && preg_match('/^[1-9][0-9]{0,18}$/D', $id)) $ids[$id] = $id;
    }
    return array_values($ids);
}
$sorts = [
    'new' => ['最新加入', 's.SeriesID DESC'],
    'old' => ['最早加入', 's.SeriesID ASC'],
    'high' => ['評分由高到低', 's.Rating IS NULL, s.Rating DESC, s.SeriesID DESC'],
    'low' => ['評分由低到高', 's.Rating IS NULL, s.Rating ASC, s.SeriesID DESC'],
    'az' => ['名稱升冪', 's.Title ASC, s.SeriesID DESC'],
    'za' => ['名稱降冪', 's.Title DESC, s.SeriesID DESC'],
];
$sort = queryText('sort');
if (!isset($sorts[$sort])) $sort = 'new';
$q = queryText('q');
$status = queryText('status');
$states = ['尚未觀看','觀看中','已觀看'];
if (!in_array($status, $states, true)) $status = '';
$rating = queryText('rating');
$ratings = ['none'=>'未評分', '5'=>'5 星', '4'=>'4 星以上', '3'=>'3 星以上', '2'=>'2 星以上', '1'=>'1 星以上'];
if (!isset($ratings[$rating])) $rating = '';
$cats = selectedIds('cat');
$genres = selectedIds('genre');
$choices = [];
$where = [];
$params = [];
if ($q !== '') {
    // LOCATE 讓 % 和 _ 也能當作一般字元搜尋。
    $where[] = 'LOCATE(?, s.Title) > 0';
    $params[] = $q;
}
// 同一欄的多個選項用 IN 表示「或」，不同欄位用 AND 串起來。
foreach (['s.CategoryID'=>$cats, 's.GenreID'=>$genres] as $column=>$ids) {
    if (!$ids) continue;
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $where[] = "$column IN ($marks)";
    array_push($params, ...$ids);
}
if ($status !== '') {
    $where[] = 's.Status = ?';
    $params[] = $status;
}
if ($rating === 'none') {
    $where[] = 's.Rating IS NULL';
} elseif ($rating !== '') {
    $where[] = 's.Rating >= ?';
    $params[] = $rating;
}
try {
    $choices['cat'] = ['類型', $cats, $conn->query('SELECT CategoryID AS id, Name FROM category ORDER BY CategoryID')->fetch_all(MYSQLI_ASSOC)];
    $choices['genre'] = ['風格', $genres, $conn->query('SELECT GenreID AS id, Name FROM genre ORDER BY GenreID')->fetch_all(MYSQLI_ASSOC)];
    $sql = 'SELECT s.SeriesID, s.Title, c.Name AS Category, g.Name AS Genre,
                   s.Status, s.Rating, s.Comment
            FROM series s
            JOIN category c ON s.CategoryID = c.CategoryID
            JOIN genre g ON s.GenreID = g.GenreID';
    if ($where) $sql .= ' WHERE '.implode(' AND ', $where);
    $sql .= ' ORDER BY '.$sorts[$sort][1];
    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    $error = '無法讀取影集，請確認三張表的欄位及查詢權限。MariaDB ' . $e->getCode();
}
?>
<!doctype html>
<html lang="zh-Hant"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>影集管理系統</title><link rel="stylesheet" href="series.css?v=<?=filemtime(__DIR__.'/series.css')?>">
</head><body><main>
<nav><strong>影集管理系統</strong><a href="main.php">← 返回主頁</a></nav>
<section>
<header><h1>影集一覽 <small><?= count($rows) ?> 部</small></h1>
<a class="btn" href="series_edit.php">管理影集</a></header>
<?php if ($message): ?><p role="status"><?=h($message)?></p><?php endif; ?>
<?php if ($saveError): ?><p role="alert"><?=h($saveError)?></p><?php endif; ?>
<form class="filters" method="get" action="series.php" role="search">
<div class="searchrow">
<label>影集名稱<input type="search" name="q" maxlength="255" value="<?=h($q)?>" placeholder="輸入片名關鍵字"></label>
<label>觀看狀態<select name="status"><option value="">全部狀態</option>
<?php foreach ($states as $state): ?><option <?=$status === $state ? 'selected' : ''?>><?=$state?></option><?php endforeach; ?>
</select></label>
<label>評分<select name="rating"><option value="">全部評分</option>
<?php foreach ($ratings as $value=>$label): ?><option value="<?=$value?>" <?=$rating === (string)$value ? 'selected' : ''?>><?=$label?></option><?php endforeach; ?>
</select></label>
<label>排序<select name="sort">
<?php foreach ($sorts as $value=>$item): ?><option value="<?=$value?>" <?=$sort === $value ? 'selected' : ''?>><?=$item[0]?></option><?php endforeach; ?>
</select></label>
</div>
<?php foreach ($choices as $key=>[$label,$picked,$items]): ?>
<div class="pick" role="group" aria-label="<?=$label?>">
<strong><?=$label?> <small>可多選</small></strong>
<div class="chips">
<?php foreach ($items as $item): ?>
<label><input type="checkbox" name="<?=$key?>[]" value="<?=h($item['id'])?>" <?=in_array((string)$item['id'], $picked, true) ? 'checked' : ''?>><span><?=h($item['Name'])?></span></label>
<?php endforeach; ?>
<?php if (!$items): ?><small>尚無<?=$label?></small><?php endif; ?>
</div></div>
<?php endforeach; ?>
<div class="apply"><small>未勾選代表不限。同一欄符合任一項即可，跨欄須同時符合。</small>
<a href="series.php">清除條件</a><button type="submit">搜尋</button></div>
</form>
<?php if ($error): ?><p role="alert"><?=h($error)?></p>
<?php elseif (!$rows && $where): ?><p role="status">查無符合條件的影集。請調整條件或<a href="series.php">顯示全部影集</a>。</p>
<?php elseif (!$rows): ?><p>尚未新增影集。請從「管理影集」新增第一筆資料。</p>
<?php else: ?>
<div class="scroll"><table>
<thead><tr><th>編號</th><th>影集名稱</th><th>類型</th><th>風格</th><th>觀看狀態</th><th>評分</th><th>評語</th><th>操作</th></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr>
<td><?=h($row['SeriesID'])?></td>
<th scope="row"><?=h($row['Title'])?></th>
<td><?=h($row['Category'])?></td><td><?=h($row['Genre'])?></td>
<td><span class="badge"><?=h($row['Status'])?></span></td>
<td class="score"><?=$row['Rating'] === null ? '未評分' : '★ '.h($row['Rating'])?></td>
<td class="note"><?=h($row['Comment'] ?? '—')?></td>
<td><div class="links">
<a href="series_edit.php?id=<?=(int)$row['SeriesID']?>">修改</a>
<a class="red" href="series_edit.php?id=<?=(int)$row['SeriesID']?>&amp;action=delete">刪除</a>
</div></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section></main></body></html>
