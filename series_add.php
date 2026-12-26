<?php
session_start();
if (!is_file(__DIR__.'/.env')) {
    require_once __DIR__.'/load_env.php';
    loadEnv(dirname($_SERVER['DOCUMENT_ROOT']).'/g3-watchlist/.env');
}
require_once __DIR__.'/load_db.php';
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$states = ['尚未觀看', '觀看中', '已觀看'];
$_SESSION['series_key'] = $_SESSION['series_key'] ?? bin2hex(random_bytes(32));
$error = '';
$blocked = false;
$heading = '新增影集';
$record = ['Title'=>'', 'CategoryID'=>'', 'GenreID'=>'', 'Status'=>$states[0], 'Rating'=>null, 'Comment'=>''];
$token = hash_hmac('sha256', 'add', $_SESSION['series_key']);
try {
    $categories = $conn->query('SELECT CategoryID, Name FROM category ORDER BY Name')->fetchAll();
    $genres = $conn->query('SELECT GenreID, Name FROM genre ORDER BY Name')->fetchAll();
} catch (PDOException $e) {
    $error = formatDbError($e, '讀取資料失敗');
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
<title><?= $heading ?></title><script src="theme.js?v=<?=filemtime(__DIR__.'/theme.js')?>"></script><link rel="stylesheet" href="series.css?v=<?=filemtime(__DIR__.'/series.css')?>">
</head><body><main class="editor">
<nav><strong>影集管理系統</strong><div class="nav-actions"><a href="series_edit.php">← 返回管理影集</a><button type="button" class="theme-toggle" data-theme-toggle aria-label="切換深色模式"></button></div></nav>
<section><h1>新增影集</h1>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif; ?>
<?php if (!$blocked && (!$categories || !$genres)): ?>
<p>請先建立至少一個類型與一個風格，才能儲存影集。</p>
<a href="manage.php?mode=edit&amp;tab=add">前往風格、類型管理 →</a>
<?php elseif (!$blocked): ?>
<form method="post" action="series_addsave.php">
<input type="hidden" name="token" value="<?=h($token)?>">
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
<footer><a href="series_edit.php">取消</a><button>新增影集</button></footer>
</form>
<?php endif; ?>
</section></main></body></html>
