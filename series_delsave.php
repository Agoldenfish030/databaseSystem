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
function field($key) { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
function validId($value) {
    return filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
}

try {
    if (!isset($_SESSION['series_key'])) throw new RuntimeException('表單已過期，請重新操作。');
    $conn->beginTransaction();
    // 在交易中鎖住該筆，比對原始表單，避免覆蓋組員的變更。
    $id = validId(field('id'));
    if (!$id) throw new RuntimeException('影集編號無效。');
    $sql = 'SELECT * FROM series WHERE SeriesID = ? FOR UPDATE';
    $stmt = $conn->prepare($sql);
    $stmt->execute([$id]);
    $record = $stmt->fetch();
    if (!$record) throw new RuntimeException('找不到影集，可能已被刪除。');
    $heading = '刪除影集';
    $token = hash_hmac('sha256', serialize([$heading, $id, $record]), $_SESSION['series_key']);
    if (!hash_equals($token, field('token'))) {
        throw new RuntimeException('資料已變更或表單已過期，請回列表重新操作。');
    }
    $stmt = $conn->prepare('DELETE FROM series WHERE SeriesID = ?');
    $message = '已刪除「'.$record['Title'].'」。';
    $stmt->execute([$id]);
    $conn->commit();
    $_SESSION['series_message'] = $message;
} catch (PDOException $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    $_SESSION['series_error'] = ($e->errorInfo[1] ?? null) === 1452 ? '類型或風格已刪除，請重新選擇。' : '資料庫操作失敗，請確認資料及權限。MariaDB '.($e->errorInfo[1] ?? $e->getCode());
} catch (RuntimeException $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    $_SESSION['series_error'] = $e->getMessage();
}
header('Location: series.php', true, 303);
exit;
