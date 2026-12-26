<?php
require_once __DIR__ . '/load_db.php';

$allowedTabs = ['add', 'edit', 'delete'];
$activeTab = in_array($_GET['tab'] ?? '', $allowedTabs, true) ? $_GET['tab'] : 'add';

$statusMessages = [
    'added_category'   => '已成功新增類型！',
    'added_genre'      => '已成功新增風格！',
    'updated_category' => '已成功修改類型！',
    'updated_genre'    => '已成功修改風格！',
    'deleted_category' => '已成功刪除類型（並連帶刪除該類型下所有作品）！',
    'deleted_genre'    => '已成功刪除風格（並連帶刪除該風格下所有作品）！',
];

$statusKey = $_GET['status'] ?? '';
$successMsg = $statusMessages[$statusKey] ?? '';
$errorMsg = '';
$categoryList = [];
$genreList = [];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'add_category':
                $activeTab = 'add';
                $name = trim((string)($_POST['name'] ?? ''));
                if ($name === '') {
                    $errorMsg = '請輸入要新增的類型名稱。';
                } else {
                    $stmt = $conn->prepare('INSERT INTO category (CategoryID, Name) VALUES (NULL, ?)');
                    $stmt->bind_param('s', $name);
                    $stmt->execute();
                    $stmt->close();
                    header('Location: manage-save.php?tab=add&status=added_category');
                    exit;
                }
                break;

            case 'add_genre':
                $activeTab = 'add';
                $name = trim((string)($_POST['name'] ?? ''));
                if ($name === '') {
                    $errorMsg = '請輸入要新增的風格名稱。';
                } else {
                    $stmt = $conn->prepare('INSERT INTO genre (GenreID, Name) VALUES (NULL, ?)');
                    $stmt->bind_param('s', $name);
                    $stmt->execute();
                    $stmt->close();
                    header('Location: manage-save.php?tab=add&status=added_genre');
                    exit;
                }
                break;

            case 'update_category':
                $activeTab = 'edit';
                $id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
                $name = trim((string)($_POST['name'] ?? ''));
                if ($id === false || $id === null || $id <= 0) {
                    $errorMsg = '請選擇要修改的類型。';
                } elseif ($name === '') {
                    $errorMsg = '請輸入修改後的類型名稱。';
                } else {
                    $stmt = $conn->prepare('UPDATE category SET Name = ? WHERE CategoryID = ?');
                    $stmt->bind_param('si', $name, $id);
                    $stmt->execute();
                    $stmt->close();
                    header('Location: manage-save.php?tab=edit&status=updated_category');
                    exit;
                }
                break;

            case 'update_genre':
                $activeTab = 'edit';
                $id = filter_input(INPUT_POST, 'genre_id', FILTER_VALIDATE_INT);
                $name = trim((string)($_POST['name'] ?? ''));
                if ($id === false || $id === null || $id <= 0) {
                    $errorMsg = '請選擇要修改的風格。';
                } elseif ($name === '') {
                    $errorMsg = '請輸入修改後的風格名稱。';
                } else {
                    $stmt = $conn->prepare('UPDATE genre SET Name = ? WHERE GenreID = ?');
                    $stmt->bind_param('si', $name, $id);
                    $stmt->execute();
                    $stmt->close();
                    header('Location: manage-save.php?tab=edit&status=updated_genre');
                    exit;
                }
                break;

            case 'delete_category':
                $activeTab = 'delete';
                $id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
                if ($id === false || $id === null || $id <= 0) {
                    $errorMsg = '請選擇要刪除的類型。';
                } else {
                    $stmt = $conn->prepare('DELETE FROM category WHERE CategoryID = ?');
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    header('Location: manage-save.php?tab=delete&status=deleted_category');
                    exit;
                }
                break;

            case 'delete_genre':
                $activeTab = 'delete';
                $id = filter_input(INPUT_POST, 'genre_id', FILTER_VALIDATE_INT);
                if ($id === false || $id === null || $id <= 0) {
                    $errorMsg = '請選擇要刪除的風格。';
                } else {
                    $stmt = $conn->prepare('DELETE FROM genre WHERE GenreID = ?');
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                    header('Location: manage-save.php?tab=delete&status=deleted_genre');
                    exit;
                }
                break;

            default:
                $errorMsg = '不支援的操作類型。';
                break;
        }
    }

    if (in_array($activeTab, ['edit', 'delete'], true)) {
        $resCat = $conn->query('SELECT CategoryID, Name FROM category ORDER BY CategoryID ASC');
        $categoryList = $resCat->fetch_all(MYSQLI_ASSOC);

        $resGen = $conn->query('SELECT GenreID, Name FROM genre ORDER BY GenreID ASC');
        $genreList = $resGen->fetch_all(MYSQLI_ASSOC);
    }
} catch (mysqli_sql_exception $e) {
    $errorMsg = '資料庫操作失敗：' . $e->getMessage();
}

$hasCategory = count($categoryList) > 0;
$hasGenre = count($genreList) > 0;
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>編輯類型與風格</title>
    <link rel="stylesheet" type="text/css" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@picocss/pico@2/css/pico.min.css">
    <style>
        .danger-btn {
            background-color: var(--pico-del-color);
            border-color: var(--pico-del-color);
        }
        .danger-btn:hover {
            opacity: 0.9;
        }
        .warning-text {
            color: var(--pico-del-color);
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
        }
        .status-success {
            color: var(--pico-ins-color);
            font-weight: bold;
        }
        .status-error {
            color: var(--pico-del-color);
            font-weight: bold;
        }
    </style>
</head>
<body>
    <main class="container">
        <nav>
            <ul>
                <li><strong>編輯類型與風格 (Manage Save)</strong></li>
            </ul>
            <ul>
                <li><a href="manage.php" class="secondary">← 返回檢視</a></li>
                <li><a href="main.php" class="secondary outline">← 返回主頁</a></li>
            </ul>
        </nav>

        <div role="group" style="margin-bottom: 1.5rem;">
            <a href="manage-save.php?tab=add" role="button" class="<?= $activeTab === 'add' ? '' : 'secondary outline' ?>">新增</a>
            <a href="manage-save.php?tab=edit" role="button" class="<?= $activeTab === 'edit' ? 'contrast' : 'secondary outline' ?>">修改</a>
            <a href="manage-save.php?tab=delete" role="button" class="<?= $activeTab === 'delete' ? 'danger-btn' : 'secondary outline' ?>">刪除</a>
        </div>

        <?php if (!empty($successMsg)): ?>
            <p class="status-success"><?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if (!empty($errorMsg)): ?>
            <p class="status-error"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($activeTab === 'add'): ?>
            <div class="grid">
                <article>
                    <header>
                        <h3 style="margin-bottom: 0;">新增類型 (Category)</h3>
                    </header>
                    <form method="post" action="manage-save.php?tab=add">
                        <input type="hidden" name="action" value="add_category">
                        <label for="add-category-name">類型名稱</label>
                        <input type="text" id="add-category-name" name="name" placeholder="例如：綜藝" required>
                        <button type="submit">新增類型</button>
                    </form>
                </article>

                <article>
                    <header>
                        <h3 style="margin-bottom: 0;">新增風格 (Genre)</h3>
                    </header>
                    <form method="post" action="manage-save.php?tab=add">
                        <input type="hidden" name="action" value="add_genre">
                        <label for="add-genre-name">風格名稱</label>
                        <input type="text" id="add-genre-name" name="name" placeholder="例如：治癒" required>
                        <button type="submit">新增風格</button>
                    </form>
                </article>
            </div>

        <?php elseif ($activeTab === 'edit'): ?>
            <div class="grid">
                <article>
                    <header>
                        <h3 style="margin-bottom: 0;">修改類型 (Category)</h3>
                    </header>
                    <form method="post" action="manage-save.php?tab=edit">
                        <input type="hidden" name="action" value="update_category">
                        <label for="edit-category-select">選擇類型</label>
                        <select name="category_id" id="edit-category-select" required <?= $hasCategory ? '' : 'disabled' ?>>
                            <option value="" selected disabled>-- 請選擇要修改的類型 --</option>
                            <?php foreach ($categoryList as $cat): ?>
                                <option value="<?= (int)$cat['CategoryID'] ?>" data-name="<?= htmlspecialchars((string)$cat['Name'], ENT_QUOTES, 'UTF-8') ?>">
                                    #<?= (int)$cat['CategoryID'] ?> - <?= htmlspecialchars((string)$cat['Name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label for="edit-category-name">新類型名稱</label>
                        <input type="text" id="edit-category-name" name="name" placeholder="例如：日本動畫" required <?= $hasCategory ? '' : 'disabled' ?>>
                        <button type="submit" class="contrast" <?= $hasCategory ? '' : 'disabled' ?>>修改類型</button>
                        <?php if (!$hasCategory): ?>
                            <small>目前沒有可修改的類型資料。</small>
                        <?php endif; ?>
                    </form>
                </article>

                <article>
                    <header>
                        <h3 style="margin-bottom: 0;">修改風格 (Genre)</h3>
                    </header>
                    <form method="post" action="manage-save.php?tab=edit">
                        <input type="hidden" name="action" value="update_genre">
                        <label for="edit-genre-select">選擇風格</label>
                        <select name="genre_id" id="edit-genre-select" required <?= $hasGenre ? '' : 'disabled' ?>>
                            <option value="" selected disabled>-- 請選擇要修改的風格 --</option>
                            <?php foreach ($genreList as $gen): ?>
                                <option value="<?= (int)$gen['GenreID'] ?>" data-name="<?= htmlspecialchars((string)$gen['Name'], ENT_QUOTES, 'UTF-8') ?>">
                                    #<?= (int)$gen['GenreID'] ?> - <?= htmlspecialchars((string)$gen['Name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label for="edit-genre-name">新風格名稱</label>
                        <input type="text" id="edit-genre-name" name="name" placeholder="例如：愛情" required <?= $hasGenre ? '' : 'disabled' ?>>
                        <button type="submit" class="contrast" <?= $hasGenre ? '' : 'disabled' ?>>修改風格</button>
                        <?php if (!$hasGenre): ?>
                            <small>目前沒有可修改的風格資料。</small>
                        <?php endif; ?>
                    </form>
                </article>
            </div>

        <?php else: ?>
            <div class="grid">
                <article>
                    <header>
                        <h3 style="margin-bottom: 0;">刪除類型 (Category)</h3>
                    </header>
                    <p class="warning-text">⚠️ 注意：刪除類型會連帶刪除該類型底下的所有作品！</p>
                    <form method="post" action="manage-save.php?tab=delete" class="delete-form" data-entity="類型">
                        <input type="hidden" name="action" value="delete_category">
                        <label for="delete-category-select">選擇類型</label>
                        <select name="category_id" id="delete-category-select" required <?= $hasCategory ? '' : 'disabled' ?>>
                            <option value="" selected disabled>-- 請選擇要刪除的類型 --</option>
                            <?php foreach ($categoryList as $cat): ?>
                                <option value="<?= (int)$cat['CategoryID'] ?>">
                                    #<?= (int)$cat['CategoryID'] ?> - <?= htmlspecialchars((string)$cat['Name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="danger-btn" <?= $hasCategory ? '' : 'disabled' ?>>刪除類型</button>
                        <?php if (!$hasCategory): ?>
                            <small>目前沒有可刪除的類型資料。</small>
                        <?php endif; ?>
                    </form>
                </article>

                <article>
                    <header>
                        <h3 style="margin-bottom: 0;">刪除風格 (Genre)</h3>
                    </header>
                    <p class="warning-text">⚠️ 注意：刪除風格會連帶刪除該風格底下的所有作品！</p>
                    <form method="post" action="manage-save.php?tab=delete" class="delete-form" data-entity="風格">
                        <input type="hidden" name="action" value="delete_genre">
                        <label for="delete-genre-select">選擇風格</label>
                        <select name="genre_id" id="delete-genre-select" required <?= $hasGenre ? '' : 'disabled' ?>>
                            <option value="" selected disabled>-- 請選擇要刪除的風格 --</option>
                            <?php foreach ($genreList as $gen): ?>
                                <option value="<?= (int)$gen['GenreID'] ?>">
                                    #<?= (int)$gen['GenreID'] ?> - <?= htmlspecialchars((string)$gen['Name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="danger-btn" <?= $hasGenre ? '' : 'disabled' ?>>刪除風格</button>
                        <?php if (!$hasGenre): ?>
                            <small>目前沒有可刪除的風格資料。</small>
                        <?php endif; ?>
                    </form>
                </article>
            </div>
        <?php endif; ?>
    </main>

    <script>
        (function () {
            function bindEditSelect(selectId, inputId) {
                var select = document.getElementById(selectId);
                var input = document.getElementById(inputId);
                if (!select || !input) return;

                select.addEventListener('change', function () {
                    var selectedOption = select.options[select.selectedIndex];
                    if (selectedOption && typeof selectedOption.dataset.name === 'string') {
                        input.value = selectedOption.dataset.name;
                    }
                });
            }

            bindEditSelect('edit-category-select', 'edit-category-name');
            bindEditSelect('edit-genre-select', 'edit-genre-name');

            var deleteForms = document.querySelectorAll('.delete-form');
            deleteForms.forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    var select = form.querySelector('select');
                    var selectedOption = select ? select.options[select.selectedIndex] : null;
                    var label = selectedOption ? selectedOption.textContent.trim() : '';
                    var entity = form.dataset.entity || '項目';
                    var message = '確定要刪除「' + label + '」嗎？\n\n警告：這將會連帶刪除該' + entity + '底下的所有作品，且無法復原！';
                    if (!window.confirm(message)) {
                        e.preventDefault();
                    }
                });
            });
        })();
    </script>
</body>
</html>
