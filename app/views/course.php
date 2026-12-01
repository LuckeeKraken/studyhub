<?php
$th = $ready['thresholds'];
$first = null;
foreach (course_chapters($course) as $c0) {
    if (empty($progress[$c0['id']]['completed'])) { $first = $c0; break; }
}
?>
<nav class="crumbs"><a href="<?= h(url()) ?>">Dashboard</a> › <span><?= h($course['title']) ?></span></nav>

<section class="card course-head">
  <div class="course-head-main">
    <div class="course-emoji lg"><?= h($course['emoji'] ?? '📚') ?></div>
    <div>
      <h1><?= h($course['title']) ?></h1>
      <p class="muted"><?= h($course['description'] ?? '') ?></p>
      <?php if ($first): ?>
        <a class="btn btn-primary" href="<?= h(url('chapter', ['c' => $course['slug'], 'id' => $first['id']])) ?>"><?= !empty($progress) ? 'Continue' : 'Start' ?> studying →</a>
      <?php endif; ?>
      <a class="btn btn-ghost" href="<?= h(url('readiness')) ?>">Readiness tracker</a>
    </div>
  </div>
  <div class="course-head-rings">
    <?= ring($ready['material'], $th['material'], pct($ready['material']) . '%', 'Material') ?>
    <?= ring($ready['practice'], $th['practice'], pct($ready['practice']) . '%', 'Practice') ?>
  </div>
</section>

<?php if (!empty($course['exam'])): ?>
<section class="facts">
  <?php foreach ($course['exam'] as $k => $v): ?>
    <div class="fact"><small><?= h((string)$k) ?></small><b><?= h((string)$v) ?></b></div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php foreach ($course['sections'] as $si => $sec):
    $sr = $ready['sections'][$si]; ?>
<section class="card sec">
  <header class="sec-head">
    <div class="sec-num"><?= $si + 1 ?></div>
    <div class="sec-title">
      <h2><?= h($sec['title']) ?></h2>
      <p class="muted small"><?= !empty($sec['weight']) ? 'Exam weight ' . h($sec['weight']) . ' · ' : '' ?><?= $sr['done'] ?>/<?= $sr['chapters'] ?> chapters done · <?= $sr['mastered'] ?>/<?= $sr['questions'] ?> questions mastered</p>
    </div>
    <div class="sec-meter"><?= meter($sr['material'], $th['material'], 'Section material') ?></div>
  </header>
  <?php if (!empty($sec['summary'])): ?><p class="muted"><?= h($sec['summary']) ?></p><?php endif; ?>
  <ol class="chapters">
  <?php foreach ($sec['chapters'] as $ch):
      $p = $progress[$ch['id']] ?? null;
      $done = $p && (int)$p['completed'] === 1;
      $started = $p && !$done && ((int)$p['scroll_pct'] > 0);
      $qs = load_questions($course, $ch);
      $ans = $answers[$ch['id']] ?? [];
      $ok = array_sum($ans);
      ?>
    <li>
      <a class="chapter-row <?= $done ? 'is-done' : ($started ? 'is-started' : '') ?>" href="<?= h(url('chapter', ['c' => $course['slug'], 'id' => $ch['id']])) ?>">
        <span class="ch-state" aria-hidden="true"><?= $done ? '✓' : ($started ? '◐' : '○') ?></span>
        <span class="ch-info">
          <b><?= h($ch['id']) ?> · <?= h($ch['title']) ?></b>
          <small><?= (int)$ch['minutes'] ?> min<?= $started ? ' · ' . (int)$p['scroll_pct'] . '% read' : '' ?></small>
        </span>
        <span class="ch-quiz <?= count($qs) && $ok === count($qs) ? 'perfect' : '' ?>">
          <?= count($qs) ? ($ans ? '📝 ' . $ok . '/' . count($qs) : '📝 ' . count($qs) . ' Qs') : '' ?>
        </span>
      </a>
    </li>
  <?php endforeach; ?>
  </ol>
</section>
<?php endforeach; ?>

<?php if (!empty($course['resources'])): ?>
<section class="card">
  <h2>Official resources</h2>
  <ul class="links">
    <?php foreach ($course['resources'] as $r): ?>
      <li><a href="<?= h($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($r['title']) ?></a><?php if (!empty($r['note'])): ?> <span class="muted small">— <?= h($r['note']) ?></span><?php endif; ?></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php foreach (($course['extra_groups'] ?? []) as $g): if (empty($g['items'])) continue; ?>
<section class="card">
  <h2><?= h($g['title'] ?? 'More resources') ?></h2>
  <?php if (!empty($g['note'])): ?><p class="muted small"><?= h($g['note']) ?></p><?php endif; ?>
  <ul class="links">
    <?php foreach ($g['items'] as $r): if (empty($r['title'])) continue; ?>
      <li><?= res_icon($r) ?> <a href="<?= h(res_url($r)) ?>" target="_blank" rel="noopener noreferrer"><?= h($r['title']) ?></a><?php if (!empty($r['note'])): ?> <span class="muted small">— <?= h($r['note']) ?></span><?php endif; ?></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endforeach; ?>
