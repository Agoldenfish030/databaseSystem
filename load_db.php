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