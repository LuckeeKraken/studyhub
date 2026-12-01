<section class="page-head">
  <h1>🎯 Readiness tracker</h1>
  <p class="muted">You're ready when <b>both</b> numbers reach the target: material you've finished <i>and</i> review questions you've answered correctly.</p>
</section>

<?php foreach ($list as $item):
    $c = $item['course']; $r = $item['r']; $th = $r['thresholds']; ?>
<section class="card ready-card <?= $r['ready'] ? 'is-ready' : '' ?>">
  <header class="ready-head">
    <div>
      <h2><?= h($c['emoji'] ?? '📚') ?> <?= h($c['title']) ?></h2>
      <p class="muted small"><?= $r['chapters_done'] ?>/<?= $r['chapters_total'] ?> chapters · <?= $r['questions_mastered'] ?>/<?= $r['questions_total'] ?> questions mastered · <?= $r['questions_answered'] ?> answered<?= $r['questions_answered'] ? ' (' . pct($r['accuracy']) . '% accuracy)' : '' ?></p>
    </div>
    <span class="pill <?= $r['ready'] ? 'pill-ok' : 'pill-warn' ?>"><?= $r['ready'] ? 'Exam ready ✓' : 'Keep going' ?></span>
  </header>

  <div class="ready-rings">
    <?= ring($r['material'], $th['material'], pct($r['material']) . '%', 'Material') ?>
    <?= ring($r['practice'], $th['practice'], pct($r['practice']) . '%', 'Practice') ?>
    <div class="ready-legend">
      <p><b>Target: <?= pct($th['material']) ?>% material · <?= pct($th['practice']) ?>% practice</b></p>
      <p class="muted small">The dot on each ring marks the target.
        <?php if (!$r['ready']): ?>
          <?php $needCh = max(0, (int)ceil($th['material'] * $r['chapters_total']) - $r['chapters_done']);
                $needQ = max(0, (int)ceil($th['practice'] * $r['questions_total']) - $r['questions_mastered']); ?>
          You need about <b><?= $needCh ?></b> more chapter<?= $needCh === 1 ? '' : 's' ?> and <b><?= $needQ ?></b> more correct review answers.
        <?php else: ?>Nice work. Keep reviewing to stay sharp.<?php endif; ?>
      </p>
      <p class="muted small">Practice counts each question's <i>latest</i> answer; unanswered questions count as not yet mastered.</p>
    </div>
  </div>

  <h3>By skill area</h3>
  <div class="table-wrap"><table class="ready-table">
    <thead><tr><th>Skill area</th><th>Material</th><th>Practice</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($r['sections'] as $s): ?>
      <tr>
        <td><b><?= h($s['title']) ?></b><?= $s['weight'] ? '<br><small class="muted">Exam weight ' . h($s['weight']) . '</small>' : '' ?></td>
        <td><div class="meter-row"><b><?= pct($s['material']) ?>%</b></div><?= meter($s['material'], $th['material'], 'Material') ?></td>
        <td><div class="meter-row"><b><?= pct($s['practice']) ?>%</b></div><?= meter($s['practice'], $th['practice'], 'Practice') ?></td>
        <td><?= $s['ready'] ? '<span class="pill pill-ok">✓</span>' : '' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>

  <?php if ($r['weak']): ?>
  <h3>What to do next</h3>
  <ul class="todo">
    <?php foreach (array_slice($r['weak'], 0, 8) as $w): ?>
      <li><a href="<?= h(url('chapter', ['c' => $c['slug'], 'id' => $w['chapter']['id']])) ?>">
        <b><?= h($w['chapter']['id']) ?> · <?= h($w['chapter']['title']) ?></b>
        <span class="muted small"><?= h($w['reason']) ?><?= $w['total'] && $w['answered'] ? ' (' . pct($w['pct']) . '%)' : '' ?></span></a></li>
    <?php endforeach; ?>
  </ul>
  <?php if (count($r['weak']) > 8): ?><p class="muted small">…and <?= count($r['weak']) - 8 ?> more.</p><?php endif; ?>
  <?php endif; ?>

  <p class="muted small sim-note">🧪 An exam simulator will be added later as a separate module and will feed into this tracker.</p>
</section>
<?php endforeach; ?>
