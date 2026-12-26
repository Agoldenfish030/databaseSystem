<?php
session_start();
if (!is_file(__DIR__.'/.env')) {
    require_once __DIR__.'/load_env.php';
    loadEnv(dirname($_SERVER['DOCUMENT_ROOT']).'/g3-watchlist/.env');
}
require_once __DIR__.'/load_db.php';
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function field($key) { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
function validId($value) {
    return filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
}
function done($msg) {
    $_SESSION['series_message'] = $msg;
    header('Location: series.php', true, 303);
    exit;
}

// 不帶 id 是新增，帶 id 是修改。刪除連結只開確認畫面。
$id = isset($_GET['id']) ? validId($_GET['id']) : null;
$delete = ($_GET['action'] ?? '') === 'delete';
$heading = $delete ? '刪除影集' : ($id ? '修改影集' : '新增影集');
$states = ['尚未觀看', '觀看中', '已觀看'];
$_SESSION['series_key'] = $_SESSION['series_key'] ?? bin2hex(random_bytes(32));
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$record = ['Title'=>'', 'CategoryID'=>'', 'GenreID'=>'', 'Status'=>$states[0], 'Rating'=>null, 'Comment'=>''];
$categories = $genres = [];
$error = '';
$blocked = false;
$transaction = false;

try {
    if ($id === false || ($delete && !$id)) throw new RuntimeException('影集編號無效。');
    if ($post) {
        $conn->begin_transaction();
        $transaction = true;
    }
    if ($id) {
        $sql = 'SELECT * FROM series WHERE SeriesID = ?' . ($post ? ' FOR UPDATE' : '');
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $record = $stmt->get_result()->fetch_assoc();
        if (!$record) throw new RuntimeException('找不到影集，可能已被刪除。');
    }
    // 表單綁定操作、影集與讀取時的資料，避免覆蓋組員剛剛修改的內容。
    $token = hash_hmac('sha256', serialize([$heading, $id, $record]), $_SESSION['series_key']);
    if ($post && !hash_equals($token, field('token'))) {
        throw new RuntimeException('資料已變更或表單已過期，請回列表重新操作。');
    }
    if (!$delete) {
        $categories = $conn->query('SELECT CategoryID, Name FROM category ORDER BY Name')->fetch_all(MYSQLI_ASSOC);
        $genres = $conn->query('SELECT GenreID, Name FROM genre ORDER BY Name')->fetch_all(MYSQLI_ASSOC);
    }
    if ($post) {
        if ($delete) {
            $stmt = $conn->prepare('DELETE FROM series WHERE SeriesID = ?');
            $stmt->bind_param('i', $id);
            $message = '已刪除「'.$record['Title'].'」。';
        } else {
            foreach (array_keys($record) as $key) {
                if ($key !== 'SeriesID') $record[$key] = field($key);
            }
            $title = field('Title');
            $cat = validId(field('CategoryID'));
            $genre = validId(field('GenreID'));
            $status = field('Status');
            $stars = field('Rating');
            $rating = $stars === '' ? null : (int)$stars;
            $comment = field('Comment') === '' ? null : field('Comment');
            if ($title === '' || mb_strlen($title,'UTF-8') > 255) throw new InvalidArgumentException('影集名稱請填 1 至 255 字。');
            if (!$cat || !$genre) throw new InvalidArgumentException('請選擇類型與風格。');
            if (!in_array($status, $states, true)) throw new InvalidArgumentException('請選擇觀看狀態。');
            if ($stars !== '' && !preg_match('/^[1-5]$/', $stars)) throw new InvalidArgumentException('請選 1 到 5 星或未評分。');
            if ($status === '尚未觀看' && $rating !== null) throw new InvalidArgumentException('尚未觀看請選「未評分」，或更改觀看狀態。');
            if (mb_strlen($comment ?? '', 'UTF-8') > 511) throw new InvalidArgumentException('評語最多 511 字。');

            if ($id) {
                $stmt = $conn->prepare('UPDATE series SET Title=?, CategoryID=?, GenreID=?, Status=?, Rating=?, Comment=? WHERE SeriesID=?');
                $stmt->bind_param('siisisi', $title, $cat, $genre, $status, $rating, $comment, $id);
                $message = '已更新「'.$title.'」。';
            } else {
                $stmt = $conn->prepare('INSERT INTO series (Title, CategoryID, GenreID, Status, Rating, Comment) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('siisis', $title, $cat, $genre, $status, $rating, $comment);
                $message = '已新增「'.$title.'」。';
            }
        }
        $stmt->execute();
        $conn->commit();
        done($message);
    }
} catch (mysqli_sql_exception $e) {
    $error = $e->getCode() === 1452 ? '類型或風格已被刪除，請回列表重新操作。' : '資料庫操作失敗，請確認欄位與權限。MariaDB '.$e->getCode();
    $blocked = true;
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
} catch (RuntimeException $e) {
    $error = $e->getMessage();
    $blocked = true;
}
if ($transaction) $conn->rollback();
?>
<!doctype html>
<html lang="zh-Hant"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $heading ?></title><link rel="stylesheet" href="series.css?v=1">
</head><body><main class="editor">
<nav><strong>影集管理系統</strong><a href="series.php">← 返回影集列表</a></nav>
<section><h1><?= $heading ?></h1>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif; ?>
<?php if (!$blocked && !$delete && (!$categories || !$genres)): ?>
<p>請先建立至少一個類型與一個風格，才能儲存影集。</p>
<a href="manage.php?mode=edit&amp;tab=add">前往風格、類型管理 →</a>
<?php elseif (!$blocked): ?>
<form method="post">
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
<footer><a href="series.php">取消</a><button class="<?= $delete ? 'danger' : '' ?>"><?= $delete ? '確認刪除' : ($id ? '儲存修改' : '新增影集') ?></button></footer>
</form>
<?php endif; ?>
</section></main></body></html>
