<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage.php');
    exit;
}

require_once __DIR__ . '/load_db.php';

function redirectWithFlash(string $tab, string $type, string $message): never
{
    $_SESSION['manage_flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
    header('Location: manage.php?mode=edit&tab=' . $tab);
    exit;
}

$action = $_POST['action'] ?? '';
$redirectTab = match ($action) {
    'add_category', 'add_genre'       => 'add',
    'update_category', 'update_genre' => 'edit',
    'delete_category', 'delete_genre' => 'delete',
    default                           => 'add',
};

try {
    switch ($action) {
        case 'add_category':
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '') {
                redirectWithFlash('add', 'error', '請輸入要新增的類型名稱。');
            }
            $stmt = $conn->prepare('INSERT INTO category (CategoryID, Name) VALUES (NULL, ?)');
            $stmt->bind_param('s', $name);
            $stmt->execute();
            $stmt->close();
            redirectWithFlash('add', 'success', '已成功新增類型！');

        case 'add_genre':
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '') {
                redirectWithFlash('add', 'error', '請輸入要新增的風格名稱。');
            }
            $stmt = $conn->prepare('INSERT INTO genre (GenreID, Name) VALUES (NULL, ?)');
            $stmt->bind_param('s', $name);
            $stmt->execute();
            $stmt->close();
            redirectWithFlash('add', 'success', '已成功新增風格！');

        case 'update_category':
            $id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
            $name = trim((string)($_POST['name'] ?? ''));
            if ($id === false || $id === null || $id <= 0) {
                redirectWithFlash('edit', 'error', '請選擇要修改的類型。');
            }
            if ($name === '') {
                redirectWithFlash('edit', 'error', '請輸入修改後的類型名稱。');
            }
            $stmt = $conn->prepare('UPDATE category SET Name = ? WHERE CategoryID = ?');
            $stmt->bind_param('si', $name, $id);
            $stmt->execute();
            $stmt->close();
            redirectWithFlash('edit', 'success', '已成功修改類型！');

        case 'update_genre':
            $id = filter_input(INPUT_POST, 'genre_id', FILTER_VALIDATE_INT);
            $name = trim((string)($_POST['name'] ?? ''));
            if ($id === false || $id === null || $id <= 0) {
                redirectWithFlash('edit', 'error', '請選擇要修改的風格。');
            }
            if ($name === '') {
                redirectWithFlash('edit', 'error', '請輸入修改後的風格名稱。');
            }
            $stmt = $conn->prepare('UPDATE genre SET Name = ? WHERE GenreID = ?');
            $stmt->bind_param('si', $name, $id);
            $stmt->execute();
            $stmt->close();
            redirectWithFlash('edit', 'success', '已成功修改風格！');

        case 'delete_category':
            $id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id <= 0) {
                redirectWithFlash('delete', 'error', '請選擇要刪除的類型。');
            }
            $stmt = $conn->prepare('DELETE FROM category WHERE CategoryID = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            redirectWithFlash('delete', 'success', '已成功刪除類型（並連帶刪除該類型下所有作品）！');

        case 'delete_genre':
            $id = filter_input(INPUT_POST, 'genre_id', FILTER_VALIDATE_INT);
            if ($id === false || $id === null || $id <= 0) {
                redirectWithFlash('delete', 'error', '請選擇要刪除的風格。');
            }
            $stmt = $conn->prepare('DELETE FROM genre WHERE GenreID = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            redirectWithFlash('delete', 'success', '已成功刪除風格（並連帶刪除該風格下所有作品）！');

        default:
            redirectWithFlash('add', 'error', '不支援的操作類型。');
    }
} catch (mysqli_sql_exception $e) {
    redirectWithFlash($redirectTab, 'error', '資料庫操作失敗：' . $e->getMessage());
}
