<?php
require_once __DIR__ . '/load_env.php';
loadEnv(__DIR__ . '/.env'); // 若 .env 放在上一層，請改成 __DIR__ . '/../.env'

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('DB_PORT') ?: 3306);
$username = getenv('DB_USER') ?: '';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbname  = getenv('DB_NAME') ?: '';

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        // 若雲端平台強制要求 SSL/TLS，請取消註解以下這行：
        // PDO::MYSQL_ATTR_SSL_CA    => '/path/to/ca-cert.pem',
    ];

    $conn = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // 本機開發可印出詳細錯誤方便除錯；正式上線建議改寫入 log
    http_response_code(500);
    die('資料庫連線失敗：' . $e->getMessage());
}

function formatDbError(PDOException $e, string $defaultPrefix = '資料庫操作失敗'): string {
    $errorInfo = is_array($e->errorInfo) ? $e->errorInfo : [];
    $sqlState = (string)($errorInfo[0] ?? $e->getCode());
    $driverCode = isset($errorInfo[1]) ? (int)$errorInfo[1] : null;
    $driverMsg = (string)($errorInfo[2] ?? $e->getMessage());

    $detail = sprintf('[SQLSTATE %s / Error %s] %s', $sqlState, $driverCode !== null ? (string)$driverCode : 'N/A', $driverMsg);

    if ($driverCode === 1062) {
        $isPrimary = stripos($driverMsg, "'PRIMARY'") !== false;
        $label = $isPrimary ? '主鍵（Primary Key）錯誤' : '唯一鍵（Unique / Primary Key）衝突錯誤';
        return "{$label}：資料鍵值重複，無法完成操作。";
    }

    if ($driverCode === 1452 || $driverCode === 1216) {
        return "外鍵（Foreign Key）錯誤：參照的類型或風格不存在，無法新增或修改資料。";
    }

    if ($driverCode === 1451 || $driverCode === 1217) {
        return "外鍵（Foreign Key）錯誤：此資料仍被其他資料表參照，無法刪除或修改。";
    }

    return "{$defaultPrefix}。API 錯誤訊息：{$detail}";
}