<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('請從影集管理頁提交表單。');
}
if (!is_file(__DIR__.'/.env')) {
    require_once __DIR__.'/load_env.php';
    loadEnv(dirname($_SERVER['DOCUMENT_ROOT']).'/g3-watchlist/.env');
}
require_once __DIR__.'/load_db.php';
require_once __DIR__.'/series_db_compat.php';

// D：一次成功或全部取消。簽章含列表載入時的資料，避免覆寫他人剛完成的編輯。
$active = false;
try {
    $target = $_POST['target'] ?? '';
    $selected = $_POST['selected'] ?? [];
    if (!isset($_SESSION['series_key']) || !is_array($selected) || !$selected ||
        (string)count($selected) !== ($_POST['expected'] ?? '')) {
        throw new RuntimeException('選取資料不完整，請重新勾選或分批送出。');
    }
    if (!in_array($target, ['尚未觀看','觀看中','已觀看'], true)) {
        throw new RuntimeException('請選擇有效的觀看狀態。');
    }
    $versions = [];
    foreach ($selected as $item) {
        if (!is_string($item) || !preg_match('/^([1-9][0-9]{0,18}):([a-f0-9]{64})$/D', $item, $m)
            || isset($versions[$m[1]])) {
            throw new RuntimeException('選取資料無效，請重新勾選。');
        }
        $versions[$m[1]] = $m[2];
    }
    $ids = array_keys($versions);
    $list = implode(',', $ids);
    if (strlen($list) > 65535) throw new RuntimeException('選取數量過多，請分批操作。');
    if ($conn instanceof PDO) $conn->beginTransaction();
    else $conn->begin_transaction();
    $active = true;
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $locked = g3Rows($conn, "SELECT s.SeriesID, s.Title, s.CategoryID, s.GenreID, c.Name AS Category, g.Name AS Genre,
                                   s.Status, s.Rating, s.Comment
                            FROM series s JOIN category c ON s.CategoryID=c.CategoryID
                            JOIN genre g ON s.GenreID=g.GenreID
                            WHERE s.SeriesID IN ($marks) ORDER BY s.SeriesID FOR UPDATE", str_repeat('s', count($ids)), $ids);
    if (count($locked) !== count($ids)) throw new RuntimeException('部分影集已刪除，整批未更新。');
    foreach ($locked as $row) {
        $current = hash_hmac('sha256', 'batch:'.serialize($row), $_SESSION['series_key']);
        if (!hash_equals($current, $versions[$row['SeriesID']])) {
            throw new RuntimeException('影集內容已有變更或表單過期，整批未更新。請重新確認。');
        }
    }
    $result = g3Rows($conn, 'CALL g3_batch_status(?, ?)', 'ss', [$list, $target]);
    $changed = (int)$result[0]['changed_count'];
    $conn->commit();
    $active = false;
    $_SESSION['batch_notice'] = ['status', '選取 '.count($ids).' 部，已將 '.$changed.' 部改為「'.$target.'」，其餘狀態相同。'];
} catch (PDOException | mysqli_sql_exception $e) {
    if ($active && (!($conn instanceof PDO) || $conn->inTransaction())) $conn->rollback();
    $msg = '批次操作失敗，請確認 SQL 已匯入及帳號具備 EXECUTE 權限。MariaDB '.g3Errno($e);
    if (g3Errno($e) === 1644 && strpos(($e->errorInfo[2] ?? $e->getMessage()), 'G3_D: ') === 0) {
        $msg = substr(($e->errorInfo[2] ?? $e->getMessage()), 6).'。整批未更新。';
    }
    $_SESSION['batch_notice'] = ['alert', $msg];
} catch (RuntimeException $e) {
    if ($active && (!($conn instanceof PDO) || $conn->inTransaction())) $conn->rollback();
    $_SESSION['batch_notice'] = ['alert', $e->getMessage()];
}
header('Location: series_edit.php', true, 303);
exit;
