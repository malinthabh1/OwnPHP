<?php
declare(strict_types=1);

// Loads every module file (modules/NN-name.php returns an array) and hands the
// whole curriculum to the browser as JSON. All rendering happens in app.js.
$modules = [];
foreach (glob(__DIR__ . '/modules/*.php') ?: [] as $file) {
    $modules[] = require $file;
}

$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
$json  = json_encode($modules, $flags);
$v = static fn(string $f): int => (int) @filemtime(__DIR__ . '/assets/' . $f);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PHP from Zero to Advanced — Interactive Training</title>
<link rel="stylesheet" href="assets/app.css?v=<?= $v('app.css') ?>">
<script>
  // Apply the saved theme before first paint.
  document.documentElement.dataset.theme = localStorage.getItem('phptrain.theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
</script>
</head>
<body>
<header class="topbar">
  <button class="icon-btn" id="menuBtn" aria-label="Toggle menu">☰</button>
  <a class="brand" href="#/">
    <span class="brand-mark">&lt;?php</span>
    <span class="brand-text">PHP Training <small>Zero → Advanced</small></span>
  </a>
  <div class="search">
    <input id="search" type="search" placeholder="Search lessons…  ( / )" autocomplete="off">
    <div id="searchResults" class="search-results" hidden></div>
  </div>
  <div class="progress-wrap" title="Lessons completed">
    <div class="progress"><div id="progressBar"></div></div>
    <span id="progressText">0%</span>
  </div>
  <div class="menu-wrap">
    <button class="btn btn-ghost" id="progressBtn" type="button" aria-haspopup="true" aria-expanded="false">⇅ Progress</button>
    <div class="menu" id="progressMenu" hidden>
      <button type="button" id="exportBtn">⬇ Export progress…<small>Save a .json file with your completed lessons, exercises and code</small></button>
      <button type="button" id="importBtn">⬆ Import progress…<small>Load a file exported from this or another computer</small></button>
      <button type="button" id="resetBtn" class="danger">✕ Reset all progress<small>Start again from zero in this browser</small></button>
    </div>
    <input type="file" id="importFile" accept=".json,application/json" hidden>
  </div>
  <a class="btn btn-ghost" href="#/playground">Playground</a>
  <a class="btn btn-ghost" href="#/cheatsheet">Cheat sheet</a>
  <button class="icon-btn" id="themeBtn" aria-label="Toggle dark mode">◐</button>
</header>

<div class="shell">
  <nav id="sidebar" class="sidebar" aria-label="Course outline"></nav>
  <main id="main" class="main" tabindex="-1"></main>
</div>

<script>
window.CURRICULUM = <?= $json ?>;
window.CHEATSHEET = <?= json_encode(require __DIR__ . '/data/cheatsheet.php', $flags) ?>;
window.SEEDS = <?= json_encode(array_map('basename', glob(__DIR__ . '/seed/*') ?: []), $flags) ?>;
window.PHP_VERSION = <?= json_encode(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?>;
</script>
<script src="assets/app.js?v=<?= $v('app.js') ?>"></script>
</body>
</html>
