<?php
session_start();
if (!is_file(__DIR__.'/.env')) {
    require_once __DIR__.'/load_env.php';
    loadEnv(dirname($_SERVER['DOCUMENT_ROOT']).'/g3-watchlist/.env');
}
require_once __DIR__.'/load_db.php';
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function validId($value) {
    return filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
}
$states = ['尚未觀看', '觀看中', '已觀看'];
$_SESSION['series_key'] = $_SESSION['series_key'] ?? bin2hex(random_bytes(32));
$error = '';
$blocked = false;
// 未指定編號時提供管理入口，指定編號後顯示修改或刪除確認表單。
$id = isset($_GET['id']) ? validId($_GET['id']) : null;
$delete = ($_GET['action'] ?? '') === 'delete';
$heading = !$id ? '管理影集' : ($delete ? '刪除影集' : '修改影集');
try {
    if ($id === false || ($delete && !$id)) throw new RuntimeException('影集編號無效。');
    if (!$id) {
        $sql = 'SELECT s.SeriesID, s.Title, c.Name AS Category, g.Name AS Genre,
                       s.Status, s.Rating, s.Comment
                FROM series s
                JOIN category c ON s.CategoryID = c.CategoryID
                JOIN genre g ON s.GenreID = g.GenreID ORDER BY s.SeriesID DESC';
        $rows = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
    } else {
        $sql = 'SELECT * FROM series WHERE SeriesID = ?';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $record = $stmt->get_result()->fetch_assoc();
        if (!$record) throw new RuntimeException('找不到影集，可能已被刪除。');
        $token = hash_hmac('sha256', serialize([$heading, $id, $record]), $_SESSION['series_key']);
        if (!$delete) {
            $categories = $conn->query('SELECT CategoryID, Name FROM category ORDER BY Name')->fetch_all(MYSQLI_ASSOC);
            $genres = $conn->query('SELECT GenreID, Name FROM genre ORDER BY Name')->fetch_all(MYSQLI_ASSOC);
        }
    }
} catch (mysqli_sql_exception $e) {
    $error = '讀取資料失敗，請確認資料表及權限。MariaDB '.$e->getCode();
    $blocked = true;
} catch (RuntimeException $e) {
    $error = $e->getMessage();
    $blocked = true;
}
// 驗證失敗時保留剛才的輸入，只還原到同一筆且版本相同的表單。
if (isset($token, $_SESSION['series_retry'][$token])) {
    [$error, $input] = $_SESSION['series_retry'][$token];
    unset($_SESSION['series_retry'][$token]);
    $record = array_replace($record, $input);
}
?>
<!doctype html>
<html lang="zh-Hant"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $heading ?></title><link rel="stylesheet" href="series.css?v=1">
</head><body><main class="<?= $id ? 'editor' : '' ?>">
<nav><strong>影集管理系統</strong><a href="series.php">← 返回影集列表</a></nav>
<section>
<header><h1><?=h($heading)?></h1>
<?php if (!$id): ?><a class="btn" href="series_add.php">＋ 新增影集</a><?php endif; ?></header>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif; ?>
<?php if (!$blocked && !$id): ?>
<?php if (!$rows): ?><p>尚無影集，請點「新增影集」。</p>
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
</div></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php elseif (!$blocked && !$delete && (!$categories || !$genres)): ?>
<p>請先建立至少一個類型與一個風格，才能儲存影集。</p>
<a href="manage.php?mode=edit&amp;tab=add">前往風格、類型管理 →</a>
<?php elseif (!$blocked): ?>
<form method="post" action="<?= $delete ? 'series_delsave.php' : 'series_mdysave.php' ?>">
<input type="hidden" name="id" value="<?=h($id)?>">
<input type="hidden" name="token" value="<?=h($token)?>">
<?php if ($delete): ?>
<p>確定刪除編號 <?=h($id)?> 的影集「<strong><?=h($record['Title'])?></strong>」嗎？評分與評語也會一併刪除，無法復原。</p>
<?php else: ?>
<label>影集名稱<input name="Title" maxlength="255" required value="<?=h($record['Title'])?>" placeholder="輸入作品名稱"></label>
<div class="pair">
<?php foreach (['CategoryID'=>['類型',$categories], 'GenreID'=>['風格',$genres]] as $key=>[$label,$choices]): ?>
<label><?=$label?><select name="<?=$key?>" required>
<option value="">請選擇<?=$label?></option>
<?php foreach ($choices as $choice): ?>
<option value="<?=h($choice[$key])?>" <?= (string)$choice[$key] === (string)$record[$key] ? 'selected' : '' ?>><?=h($choice['Name'])?></option>
<?php endforeach; ?>
</select></label>
<?php endforeach; ?>
</div>
<div class="pair">
<label>觀看狀態<select name="Status">
<?php foreach ($states as $state): ?><option <?=$record['Status'] === $state ? 'selected' : ''?>><?=$state?></option><?php endforeach; ?>
</select></label>
<label>評分<select name="Rating"><option value="">未評分</option>
<?php for ($i=1; $i<=5; $i++): ?><option value="<?=$i?>" <?=$i === (int)$record['Rating'] ? 'selected' : ''?>><?=$i?> 星</option><?php endfor; ?>
</select></label>
</div>
<label>評語 <small>選填，最多 511 字</small><textarea name="Comment" rows="4" maxlength="511"><?=h($record['Comment'])?></textarea></label>
<?php endif; ?>
<footer><a href="series_edit.php">取消</a><button class="<?= $delete ? 'danger' : '' ?>"><?= $delete ? '確認刪除' : '儲存修改' ?></button></footer>
</form>
<?php endif; ?>
</section></main></body></html>
