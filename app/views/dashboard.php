<?php
$uid = (int)$user['id'];
$lvl = level_for_xp((int)$user['xp']);
$streak = display_streak($user);
$have = user_badges($uid);
$cat = badge_catalog();
?>
<section class="hello">
  <div>
    <h1>Hi, <?= h($user['username']) ?> 👋</h1>
    <p class="muted"><?= $streak > 0 ? "You're on a <b>$streak-day</b> streak. Keep it going!" : 'Study a little today to start a streak.' ?></p>
  </div>
  <div class="xp-card">
    <div class="xp-top"><span>⭐ Level <b><?= $lvl['level'] ?></b></span><span class="muted small"><?= $lvl['into'] ?> / <?= $lvl['need'] ?> XP</span></div>
    <div class="meter meter-xp"><div class="meter-fill" style="width:<?= $lvl['pct'] ?>%"></div></div>
  </div>
</section>

<?php if ($resume): $rc = $resume['course']; $rch = $resume['chapter']; ?>
<section class="card hero-card">
  <div class="hero-text">
    <span class="eyebrow"><?= $resume['state'] === 'resume' ? 'Continue where you left off' : ($resume['state'] === 'finished' ? 'All chapters complete' : ($resume['state'] === 'start' ? 'Start here' : 'Up next')) ?></span>
    <?php if ($rch): ?>
      <h2><?= h($rch['title']) ?></h2>
      <p class="muted"><?= h($rc['title']) ?> · <?= h($rch['section_title']) ?> · ~<?= (int)$rch['minutes'] ?> min<?= $resume['state'] === 'resume' && $resume['pct'] > 0 ? ' · you were ' . (int)$resume['pct'] . '% through' : '' ?></p>
      <a class="btn btn-primary btn-lg" href="<?= h(url('chapter', ['c' => $rc['slug'], 'id' => $rch['id']])) ?>"><?= $resume['state'] === 'resume' ? 'Resume chapter' : 'Start chapter' ?> →</a>
    <?php else: ?>
      <h2>You've finished every chapter 🎉</h2>
      <p class="muted">Head to the readiness tracker to see which review quizzes could use another pass.</p>
      <a class="btn btn-primary btn-lg" href="<?= h(url('readiness')) ?>">Open readiness tracker →</a>
    <?php endif; ?>
  </div>
  <div class="hero-art" aria-hidden="true">📘</div>
</section>
<?php endif; ?>

<h2 class="section-h">Your courses</h2>
<div class="grid courses">
<?php foreach (courses() as $c):
    $r = readiness_for($uid, $c); ?>
  <a class="card course-card" href="<?= h(url('course', ['c' => $c['slug']])) ?>">
    <div class="course-top">
      <div class="course-emoji"><?= h($c['emoji'] ?? '📚') ?></div>
      <div>
        <h3><?= h($c['title']) ?></h3>
        <p class="muted small"><?= h($c['code'] ?? '') ?> · <?= $r['chapters_total'] ?> chapters · <?= $r['questions_total'] ?> review questions</p>
      </div>
      <?php if ($r['ready']): ?><span class="pill pill-ok">Ready ✓</span><?php endif; ?>
    </div>
    <div class="dual">
      <div><div class="meter-row"><span>Material</span><b><?= pct($r['material']) ?>%</b></div><?= meter($r['material'], $r['thresholds']['material'], 'Material completed') ?></div>
      <div><div class="meter-row"><span>Practice</span><b><?= pct($r['practice']) ?>%</b></div><?= meter($r['practice'], $r['thresholds']['practice'], 'Review questions mastered') ?></div>
    </div>
  </a>
<?php endforeach; ?>
  <div class="card course-card course-soon">
    <div class="course-emoji">➕</div>
    <h3>More study guides coming</h3>
    <p class="muted small">Drop a new folder into <code>content/</code> and it appears here automatically.</p>
  </div>
</div>

<h2 class="section-h">Badges</h2>
<div class="badges">
<?php foreach ($cat as $k => $b): $got = isset($have[$k]); ?>
  <div class="badge <?= $got ? 'got' : 'locked' ?>" title="<?= h($b['desc']) ?>">
    <span class="badge-ic"><?= $got ? $b['icon'] : '🔒' ?></span><span class="badge-nm"><?= h($b['name']) ?></span>
  </div>
<?php endforeach; ?>
</div>
