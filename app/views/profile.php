<?php
$lvl = level_for_xp((int)$user['xp']);
$cat = badge_catalog();
?>
<section class="page-head"><h1>🏆 <?= h($user['username']) ?></h1>
  <p class="muted"><?= h($user['email']) ?><?= $user['is_admin'] ? ' · <span class="pill">Admin</span>' : '' ?></p></section>

<div class="grid stats">
  <div class="card stat"><small>Level</small><b><?= $lvl['level'] ?></b><div class="meter"><div class="meter-fill" style="width:<?= $lvl['pct'] ?>%"></div></div><small><?= (int)$user['xp'] ?> XP total</small></div>
  <div class="card stat"><small>Current streak</small><b><?= display_streak($user) ?> 🔥</b><small>Best: <?= (int)$user['best_streak'] ?> days</small></div>
  <div class="card stat"><small>Badges</small><b><?= count($badges) ?>/<?= count($cat) ?></b><small>Keep collecting</small></div>
</div>

<h2 class="section-h">Badges</h2>
<div class="badges big">
<?php foreach ($cat as $k => $b): $got = isset($badges[$k]); ?>
  <div class="badge <?= $got ? 'got' : 'locked' ?>">
    <span class="badge-ic"><?= $got ? $b['icon'] : '🔒' ?></span>
    <span class="badge-nm"><?= h($b['name']) ?></span>
    <span class="badge-ds"><?= h($b['desc']) ?></span>
  </div>
<?php endforeach; ?>
</div>

<h2 class="section-h">Appearance</h2>
<div class="card theme-cards">
  <?php foreach (['light' => 'Light', 'dark' => 'Dark', 'ocean' => 'Ocean', 'sunset' => 'Sunset'] as $k => $label): ?>
    <button class="theme-card <?= $user['theme'] === $k ? 'on' : '' ?>" data-theme-set="<?= $k ?>"><span class="sw sw-<?= $k ?>"></span><?= $label ?></button>
  <?php endforeach; ?>
</div>

<h2 class="section-h">Change password</h2>
<form class="card form-narrow" method="post">
  <?php if ($msg): ?><div class="flash flash-<?= $msg[0] === 'ok' ? 'success' : 'error' ?>"><?= h($msg[1]) ?></div><?php endif; ?>
  <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
  <label>Current password<input name="current" type="password" required autocomplete="current-password"></label>
  <label>New password<input name="new" type="password" required minlength="8" autocomplete="new-password"></label>
  <button class="btn btn-primary" type="submit">Update password</button>
</form>

<p class="center" style="margin-top:2rem"><a class="btn btn-ghost" href="<?= h(url('logout')) ?>">Sign out</a></p>
