<?php
require_once __DIR__ . '/load_env.php';
loadEnv(__DIR__ . '/.env'); // 若 .env 放在上一層，請改成 __DIR__ . '/../.env'

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('DB_PORT') ?: 3306);
$username = getenv('DB_USER') ?: '';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbname  = getenv('DB_NAME') ?: '';

try {
    $conn = mysqli_init();

    // 一般未強制 SSL 的環境：
    $conn->real_connect($host, $username, $password, $dbname, $port);

    // 若雲端平台強制要求 SSL/TLS，請改用以下兩行（並註解掉上面那行）：
    // $conn->ssl_set(null, null, '/path/to/ca-cert.pem', null, null);
    // $conn->real_connect($host, $username, $password, $dbname, $port, null, MYSQLI_CLIENT_SSL);

    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // 本機開發可印出詳細錯誤方便除錯；正式上線建議改寫入 log
    http_response_code(500);
    die('資料庫連線失敗：' . $e->getMessage());
}