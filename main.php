<?php
// 沿用組員的資料庫連線，支援兩種 .env 位置。
if (!is_file(__DIR__.'/.env')) {
    require_once __DIR__.'/load_env.php';
    loadEnv(dirname($_SERVER['DOCUMENT_ROOT']).'/g3-watchlist/.env');
}
require_once __DIR__.'/load_db.php';

// 首頁只顯示片單概況，完整分類統計在 series_stats.php。
$counts = ['尚未觀看'=>0, '觀看中'=>0, '已觀看'=>0];
$ready = true;
try {
    $result = $conn->query('SELECT Status, COUNT(*) AS total FROM series GROUP BY Status');
    while ($row = $result->fetch()) {
        if (isset($counts[$row['Status']])) $counts[$row['Status']] = (int)$row['total'];
    }
} catch (PDOException $e) {
    $ready = false;
}
?>
<!doctype html>
<html lang="zh-Hant">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>首頁｜影集追蹤清單</title>
<script src="theme.js?v=<?=filemtime(__DIR__.'/theme.js')?>"></script>
<link rel="stylesheet" href="main_home.css?v=<?=filemtime(__DIR__.'/main_home.css')?>">
</head>
<body>
<header><div class="wrap">
<div class="brand"><svg viewBox="0 0 40 40" aria-hidden="true"><rect width="40" height="40" rx="11" fill="#036c9e"/><path fill="white" d="M16 10L32 20 16 30Z"/><path stroke="#80e1fa" stroke-width="3" stroke-linecap="round" d="M10 12V28"/></svg>影集管理系統</div>
<button type="button" class="theme-toggle" data-theme-toggle aria-label="切換深色模式"></button>
</div></header>
<main class="wrap">
<section class="hero">
<div class="copy">
<div class="intro">
<h1>影集追蹤清單</h1>
</div>
<?php if ($ready): ?>
<dl>
<?php foreach (['全部影集'=>array_sum($counts)] + $counts as $label=>$n): ?>
<div><dt><?=$label?></dt><dd><?=$n?><span> 部</span></dd></div>
<?php endforeach; ?>
</dl>
<?php else: ?><p role="alert">暫時無法讀取影集數量。</p><?php endif; ?>
</div>
</section>
<h2>片單管理</h2>
<nav aria-label="主要功能">
<a href="series.php">
<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M7 4v16M17 4v16M2 9h5m10 0h5M2 15h5m10 0h5"/><path fill="currentColor" stroke="none" d="M10 8.5v7l5-3.5z"/></svg>
<div><h3>影集一覽</h3><p>搜尋影集、新增作品與更新評分。</p></div>
</a>
<a href="series_stats.php">
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path stroke-width="2.8" d="M8 16v-5m5 5V5m5 11V8"/></svg>
<div><h3>觀看統計</h3><p>查看觀看進度、類型與風格分布。</p></div>
</a>
<a href="manage.php">
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4v7l10 10a2 2 0 0 0 3 0l5-5a2 2 0 0 0 0-3L11 3H4a1 1 0 0 0-1 1Z"/><circle cx="8" cy="8" r="1.5"/></svg>
<div><h3>類型與風格管理</h3><p>新增、重新命名或刪除分類。</p></div>
</a>
</nav>
</main>
</body>
</html>
