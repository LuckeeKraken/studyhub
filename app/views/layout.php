<?php
/** @var string $content */
/** @var ?array $user */
$theme = $user['theme'] ?? 'light';
$bare = !empty($bare);
$lvl = $user ? level_for_xp((int)$user['xp']) : null;
$streak = $user ? display_streak($user) : 0;
$pageKey = $_GET['p'] ?? 'home';
$flash = flash();
?><!doctype html>
<html lang="en" data-theme="<?= h($theme) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf" content="<?= h(csrf_token()) ?>">
<meta name="base" content="<?= h(base_path()) ?>">
<meta name="theme-color" content="#4f46e5">
<title><?= h(($title ?? '') ? $title . ' · ' . APP_NAME : APP_NAME) ?></title>
<script>
try{var t=localStorage.getItem('sh-theme');if(t&&!<?= $user ? 'true' : 'false' ?>){document.documentElement.dataset.theme=t;}
var fs=localStorage.getItem('sh-font');if(fs){document.documentElement.style.setProperty('--fs',fs+'px');}}catch(e){}
</script>
<link rel="stylesheet" href="<?= h(asset('css/app.css')) ?>">
</head>
<body class="page-<?= h($pageKey) ?>">
<?php if (!$bare && $user): ?>
<header class="topbar">
  <a class="brand" href="<?= h(url()) ?>"><span class="brand-mark">🎓</span><span class="brand-name"><?= h(APP_NAME) ?></span></a>
  <nav class="topnav" aria-label="Main">
    <a href="<?= h(url()) ?>" class="<?= $pageKey === 'home' ? 'on' : '' ?>">Dashboard</a>
    <?php foreach (courses() as $c): ?>
      <a href="<?= h(url('course', ['c' => $c['slug']])) ?>" class="<?= ($_GET['c'] ?? '') === $c['slug'] ? 'on' : '' ?>"><?= h($c['short'] ?? $c['title']) ?></a>
    <?php endforeach; ?>
    <a href="<?= h(url('readiness')) ?>" class="<?= $pageKey === 'readiness' ? 'on' : '' ?>">Readiness</a>
  </nav>
  <div class="topright">
    <span class="chip chip-streak" title="Daily study streak"><?= $streak > 0 ? '🔥' : '💤' ?> <b><?= $streak ?></b></span>
    <a class="chip chip-xp" href="<?= h(url('profile')) ?>" title="Level <?= $lvl['level'] ?> · <?= (int)$user['xp'] ?> XP">⭐ <b>Lv <?= $lvl['level'] ?></b></a>
    <div class="theme-pick" id="themePick">
      <button class="icon-btn" id="themeBtn" aria-label="Change theme" aria-haspopup="true">🎨</button>
      <div class="theme-menu" id="themeMenu" hidden>
        <?php foreach (['light' => 'Light', 'dark' => 'Dark', 'ocean' => 'Ocean', 'sunset' => 'Sunset'] as $k => $label): ?>
          <button data-theme-set="<?= $k ?>" class="<?= $theme === $k ? 'on' : '' ?>"><span class="sw sw-<?= $k ?>"></span><?= $label ?></button>
        <?php endforeach; ?>
      </div>
    </div>
    <a class="icon-btn" href="<?= h(url('profile')) ?>" aria-label="Profile">👤</a>
  </div>
</header>
<?php endif; ?>

<main class="<?= $bare ? 'bare' : 'wrap' ?>">
  <?php if ($flash): ?><div class="flash flash-<?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div><?php endif; ?>
  <?= $content ?>
</main>

<?php if (!$bare && $user): ?>
<nav class="bottomnav" aria-label="Mobile">
  <a href="<?= h(url()) ?>" class="<?= $pageKey === 'home' ? 'on' : '' ?>"><span>🏠</span>Home</a>
  <?php $first = array_values(courses())[0] ?? null; if ($first): ?>
  <a href="<?= h(url('course', ['c' => $first['slug']])) ?>" class="<?= in_array($pageKey, ['course', 'chapter'], true) ? 'on' : '' ?>"><span>📖</span>Study</a>
  <?php endif; ?>
  <a href="<?= h(url('readiness')) ?>" class="<?= $pageKey === 'readiness' ? 'on' : '' ?>"><span>🎯</span>Ready?</a>
  <a href="<?= h(url('profile')) ?>" class="<?= $pageKey === 'profile' ? 'on' : '' ?>"><span>🏆</span>Me</a>
</nav>
<?php endif; ?>

<div id="toasts" class="toasts" aria-live="polite"></div>
<canvas id="confetti" aria-hidden="true"></canvas>
<script src="<?= h(asset('js/app.js')) ?>" defer></script>
</body>
</html>
