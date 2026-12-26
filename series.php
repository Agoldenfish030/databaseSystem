<?php
$live = ($_SERVER['HTTP_X_G3_SEARCH'] ?? '') === '1';
if (!$live) session_start();
// 支援先前放在 htdocs 外的 .env，以及組員目前使用的同層 .env。
if (!is_file(__DIR__.'/.env')) {
    require_once __DIR__.'/load_env.php';
    loadEnv(dirname($_SERVER['DOCUMENT_ROOT']).'/g3-watchlist/.env');
}
require_once __DIR__.'/load_db.php';
require_once __DIR__.'/series_db_compat.php';
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

if (!$live) {
$message = $_SESSION['series_message'] ?? '';
unset($_SESSION['series_message']);
$saveError = $_SESSION['series_error'] ?? '';
unset($_SESSION['series_error']);
session_write_close();
}
$error = '';
$rows = [];
// 從網址讀取條件。排序限定在固定清單，所有搜尋值透過 參數綁定 傳入。
function queryText($key) {
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
function selectedIds($key) {
    $ids = [];
    foreach ((array)($_GET[$key] ?? []) as $id) {
        if (is_string($id) && preg_match('/^[1-9][0-9]{0,18}$/D', $id)) $ids[$id] = $id;
    }
    return array_values($ids);
}
$sorts = [
    'new' => '最新加入',
    'old' => '最早加入',
    'high' => '評分由高到低',
    'low' => '評分由低到高',
    'az' => '名稱升冪',
    'za' => '名稱降冪',
];
$sort = queryText('sort');
if (!isset($sorts[$sort])) $sort = 'new';
$q = queryText('q');
$status = queryText('status');
$states = ['尚未觀看','觀看中','已觀看'];
if (!in_array($status, $states, true)) $status = '';
$rating = queryText('rating');
$ratings = ['none'=>'未評分', '5'=>'5 星', '4'=>'4 星以上', '3'=>'3 星以上', '2'=>'2 星以上', '1'=>'1 星以上'];
if (!isset($ratings[$rating])) $rating = '';
$cats = selectedIds('cat');
$genres = selectedIds('genre');
$choices = [];
$filtered = $q !== '' || $cats || $genres || $status !== '' || $rating !== '';
// C：同一欄多選取聯集，不同欄位須同時符合。
$catList = implode(',', $cats);
$genreList = implode(',', $genres);
$minRating = $rating === 'none' ? -1 : (int)$rating;
try {
    if (!$live) {
    $choices['cat'] = ['類型', $cats, g3Rows($conn, 'SELECT CategoryID AS id, Name FROM category ORDER BY CategoryID')];
    $choices['genre'] = ['風格', $genres, g3Rows($conn, 'SELECT GenreID AS id, Name FROM genre ORDER BY GenreID')];
    }
    $rows = g3Rows($conn, 'CALL g3_search_series(?, ?, ?, ?, ?, ?)', 'ssssis',
                   [$q, $catList, $genreList, $status, $minRating, $sort]);
} catch (PDOException | mysqli_sql_exception $e) {
    $error = '無法讀取影集，請確認三張表的欄位及查詢權限。MariaDB ' . g3Errno($e);
}
if ($live) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-G3-Count: '.count($rows));
    if ($error) http_response_code(500);
}
header('Vary: X-G3-Search');
if (!$live): ?>
<!doctype html>
<html lang="zh-Hant"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>影集管理系統</title><script src="theme.js?v=<?=filemtime(__DIR__.'/theme.js')?>"></script><link rel="stylesheet" href="series.css?v=<?=filemtime(__DIR__.'/series.css')?>">
</head><body><main>
<nav><strong>影集管理系統</strong><div class="nav-actions"><a href="main.php">← 返回主頁</a><button type="button" class="theme-toggle" data-theme-toggle aria-label="切換深色模式"></button></div></nav>
<section>
<header><h1>影集一覽 <small id="count" aria-live="polite"><?= count($rows) ?> 部</small></h1>
<a class="btn" href="series_edit.php">管理影集</a></header>
<?php if ($message): ?><p role="status"><?=h($message)?></p><?php endif; ?>
<?php if ($saveError): ?><p role="alert"><?=h($saveError)?></p><?php endif; ?>
<form class="filters" method="get" action="series.php" role="search">
<div class="searchrow">
<label>影集名稱<input type="search" name="q" maxlength="255" value="<?=h($q)?>" placeholder="輸入片名關鍵字"></label>
<label>觀看狀態<select name="status"><option value="">全部狀態</option>
<?php foreach ($states as $state): ?><option <?=$status === $state ? 'selected' : ''?>><?=$state?></option><?php endforeach; ?>
</select></label>
<label>評分<select name="rating"><option value="">全部評分</option>
<?php foreach ($ratings as $value=>$label): ?><option value="<?=$value?>" <?=$rating === (string)$value ? 'selected' : ''?>><?=$label?></option><?php endforeach; ?>
</select></label>
<label>排序<select name="sort">
<?php foreach ($sorts as $value=>$item): ?><option value="<?=$value?>" <?=$sort === $value ? 'selected' : ''?>><?=$item?></option><?php endforeach; ?>
</select></label>
</div>
<?php foreach ($choices as $key=>[$label,$picked,$items]): ?>
<div class="pick" role="group" aria-label="<?=$label?>">
<strong><?=$label?> <small>可多選</small></strong>
<div class="chips">
<?php foreach ($items as $item): ?>
<label><input type="checkbox" name="<?=$key?>[]" value="<?=h($item['id'])?>" <?=in_array((string)$item['id'], $picked, true) ? 'checked' : ''?>><span><?=h($item['Name'])?></span></label>
<?php endforeach; ?>
<?php if (!$items): ?><small>尚無<?=$label?></small><?php endif; ?>
</div></div>
<?php endforeach; ?>
<div class="apply"><small>未勾選代表不限。同一欄符合任一項即可，跨欄須同時符合。</small>
<a href="series.php">清除條件</a><button type="submit">搜尋</button></div>
</form>
<p role="alert" id="searchError" hidden></p>
<div id="results">
<?php endif; ?>
<?php if ($error): ?><p role="alert"><?=h($error)?></p>
<?php elseif (!$rows && $filtered): ?><p role="status">查無符合條件的影集。請調整條件或<a href="series.php">顯示全部影集</a>。</p>
<?php elseif (!$rows): ?><p>尚未新增影集。請從「管理影集」新增第一筆資料。</p>
<?php else: ?>
<div class="scroll"><table>
<thead><tr><th>編號</th><th>影集名稱</th><th>類型</th><th>風格</th><th>觀看狀態</th><th>評分</th><th>評語</th></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr>
<td><?=h($row['SeriesID'])?></td>
<th scope="row"><?=h($row['Title'])?></th>
<td><?=h($row['Category'])?></td><td><?=h($row['Genre'])?></td>
<td><span class="badge"><?=h($row['Status'])?></span></td>
<td class="score"><?=$row['Rating'] === null ? '未評分' : '★ '.h($row['Rating'])?></td>
<td class="note"><?=h($row['Comment'] ?? '—')?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php if (!$live): ?>
</div></section></main>
<script>
(() => {
  if (!window.fetch || !window.AbortController || !window.URLSearchParams) return;
  const form = document.querySelector('form.filters');
  const input = form.elements.q;
  const out = document.getElementById('results');
  const count = document.getElementById('count');
  const error = document.getElementById('searchError');
  let timer, request, version = 0, composing = false;
  function cancel() {
    version++;
    clearTimeout(timer);
    if (request) request.abort();
    out.removeAttribute('aria-busy');
  }
  function search(delay = 0, reset = false) {
    cancel();
    const current = version;
    const url = new URL(form.action);
    if (!reset) url.search = new URLSearchParams(new FormData(form));
    error.hidden = true;
    out.setAttribute('aria-busy','true');
    timer = setTimeout(async () => {
      request = new AbortController();
      const timeout = setTimeout(() => { if (current === version) request.abort(); }, 10000);
      try {
        const response = await fetch(url, {
          headers: {'X-G3-Search':'1'}, signal:request.signal, cache:'no-store'
        });
        const n = response.headers.get('X-G3-Count');
        if (!response.ok || n === null) throw new Error();
        const html = await response.text();
        if (current !== version) return;
        out.innerHTML = html;
        count.textContent = n + ' 部';
        history.replaceState(null, '', url.href);
      } catch (e) {
        if (current !== version) return;
        error.textContent = '即時搜尋失敗，目前保留上次結果。請按「搜尋」重新載入。';
        error.hidden = false;
      } finally {
        clearTimeout(timeout);
        if (current === version) out.removeAttribute('aria-busy');
      }
    }, delay);
  }
  input.addEventListener('compositionstart', () => { composing = true; cancel(); });
  input.addEventListener('compositionend', () => { composing = false; search(300); });
  input.addEventListener('input', e => { if (!composing && !e.isComposing) search(300); });
  form.addEventListener('change', e => {
    if (e.target !== input && !composing) search();
  });
  form.addEventListener('submit', e => {
    if (!error.hidden) return;
    e.preventDefault();
    if (!composing) search();
  });
  function clear(e) {
    if (!e.target.closest('a[href="series.php"]') || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    input.value = '';
    form.elements.status.value = '';
    form.elements.rating.value = '';
    form.elements.sort.value = 'new';
    form.querySelectorAll('[type=checkbox]').forEach(box => box.checked = false);
    search(0, true);
  }
  form.addEventListener('click', clear);
  out.addEventListener('click', clear);
})();
</script>
</body></html>
<?php endif; ?>
