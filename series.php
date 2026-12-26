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
$error = '';
$rows = [];
try {
    // 用外鍵找出對應的類型和風格名稱。
    $sql = 'SELECT s.SeriesID, s.Title, c.Name AS Category, g.Name AS Genre,
                   s.Status, s.Rating, s.Comment
            FROM series s
            JOIN category c ON s.CategoryID = c.CategoryID
            JOIN genre g ON s.GenreID = g.GenreID
            ORDER BY s.SeriesID DESC';
    $rows = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $e) {
    $error = '無法讀取影集，請確認三張表的欄位及查詢權限。MariaDB ' . $e->getCode();
}
?>
<!doctype html>
<html lang="zh-Hant"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>影集管理系統</title><link rel="stylesheet" href="series.css?v=1">
</head><body><main>
<nav><strong>影集管理系統</strong><a href="main.php">← 返回主頁</a></nav>
<section>
<header><h1>影集一覽 <small><?= count($rows) ?> 部</small></h1>
<a class="btn" href="series_edit.php">＋ 新增影集</a></header>
<?php if ($message): ?><p role="status"><?=h($message)?></p><?php endif; ?>
<?php if ($error): ?><p role="alert"><?=h($error)?></p>
<?php elseif (!$rows): ?><p>尚未新增影集。點選「新增影集」建立第一筆資料。</p>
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
