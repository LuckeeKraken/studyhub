<?php
$done = (int)$row['completed'] === 1;
$cfg = [
    'course' => $course['slug'],
    'chapter' => $ch['id'],
    'startPct' => (int)$row['scroll_pct'],
    'anchor' => $row['anchor'],
    'done' => $done,
    'next' => $nav['next'] ? url('chapter', ['c' => $course['slug'], 'id' => $nav['next']['id']]) : url('course', ['c' => $course['slug']]),
    'questions' => public_questions($questions),
];
$total = count($questions);
$okNow = array_sum($lastAnswers);

function video_embed(string $url): string
{
    if (preg_match('#^https?://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/)([\w-]{11})#', $url, $m)) {
        return '<div class="video-frame"><iframe src="https://www.youtube-nocookie.com/embed/' . h($m[1]) . '" title="Video" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
    }
    if (preg_match('#\.(mp4|webm)(\?.*)?$#i', $url)) {
        return '<video class="video-frame" controls preload="none" src="' . h($url) . '"></video>';
    }
    return '';
}
?>
<div class="read-progress" aria-hidden="true"><div id="readBar"></div></div>

<nav class="crumbs">
  <a href="<?= h(url()) ?>">Dashboard</a> ›
  <a href="<?= h(url('course', ['c' => $course['slug']])) ?>"><?= h($course['short'] ?? $course['title']) ?></a> ›
  <span><?= h($ch['section_title']) ?></span>
</nav>

<div class="chapter-layout">
  <article class="chapter" id="chapter">
    <header class="chapter-head">
      <span class="eyebrow">Chapter <?= h($ch['id']) ?> · <?= h($ch['section_title']) ?></span>
      <h1><?= h($ch['title']) ?></h1>
      <div class="meta-row">
        <span class="pill">⏱ ~<?= (int)$ch['minutes'] ?> min</span>
        <?php if ($total): ?><span class="pill">📝 <?= $total ?> review questions</span><?php endif; ?>
        <?php if ($done): ?><span class="pill pill-ok">Completed ✓</span><?php endif; ?>
      </div>
      <div class="toolbar" role="toolbar" aria-label="Reading tools">
        <button class="tool tool-soon" disabled aria-disabled="true" title="Read aloud: coming soon">🔊 <span>Listen</span><em>soon</em></button>
        <button class="tool tool-soon" disabled aria-disabled="true" title="Voice answers: coming soon">🎤 <span>Speak</span><em>soon</em></button>
        <span class="tool-sep"></span>
        <button class="tool" id="fontDown" title="Smaller text" aria-label="Smaller text">A−</button>
        <button class="tool" id="fontUp" title="Larger text" aria-label="Larger text">A+</button>
        <button class="tool" id="tocToggle" title="Contents" aria-label="Contents">☰ <span>Contents</span></button>
      </div>
    </header>

    <?php if ($data['objectives']): ?>
    <section class="objectives">
      <h2>🎯 What you'll be able to do</h2>
      <ul><?php foreach ($data['objectives'] as $o): ?><li><?= md_inline($o) ?></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <?php
      $vids = $data['videos'];
      $hasVideo = $vids || $customVideo || $user['is_admin'];
      if ($hasVideo): ?>
    <details class="videos" <?= ($customVideo || $vids) ? 'open' : '' ?>>
      <summary>🎬 Watch &amp; listen</summary>
      <?php if ($customVideo):
          $emb = video_embed($customVideo['url']); ?>
        <div class="video-item">
          <?= $emb ?>
          <a class="video-link" href="<?= h($customVideo['url']) ?>" target="_blank" rel="noopener noreferrer">▶ <?= h($customVideo['title'] ?: 'Your video for this chapter') ?></a>
        </div>
      <?php endif; ?>
      <?php foreach ($vids as $v): ?>
        <div class="video-item">
          <?= video_embed($v['url']) ?>
          <a class="video-link" href="<?= h($v['url']) ?>" target="_blank" rel="noopener noreferrer">▶ <?= h($v['title']) ?></a>
        </div>
      <?php endforeach; ?>
      <?php if (!$customVideo && !$vids): ?><p class="muted small">No video added for this chapter yet.</p><?php endif; ?>
      <?php if ($user['is_admin']): ?>
        <form class="video-form" id="videoForm">
          <b>Admin: video slot</b>
          <input name="title" placeholder="Title (optional)" value="<?= h($customVideo['title'] ?? '') ?>">
          <input name="url" placeholder="https://… YouTube or .mp4 link (leave empty to remove)" value="<?= h($customVideo['url'] ?? '') ?>">
          <button class="btn btn-small" type="submit">Save</button>
        </form>
      <?php endif; ?>
    </details>
    <?php endif; ?>

    <div class="prose" id="prose"><?= $data['html'] ?></div>

    <?php if ($data['sources']): ?>
    <section class="sources">
      <h2>📚 Go deeper (official docs)</h2>
      <ul class="links"><?php foreach ($data['sources'] as $s): ?>
        <li><a href="<?= h($s['url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($s['title']) ?></a></li>
      <?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <?php $xr = $course['extra_chapters'][$ch['id']] ?? []; if ($xr): ?>
    <section class="sources">
      <h2>🎬 Extra resources</h2>
      <ul class="links"><?php foreach ($xr as $r): if (empty($r['title'])) continue; ?>
        <li><?= res_icon($r) ?> <a href="<?= h(res_url($r)) ?>" target="_blank" rel="noopener noreferrer"><?= h($r['title']) ?></a><?php if (!empty($r['note'])): ?> <span class="muted small">— <?= h($r['note']) ?></span><?php endif; ?></li>
      <?php endforeach; ?></ul>
    </section>
    <?php endif; ?>

    <?php if ($total): ?>
    <section class="quiz" id="quiz">
      <header class="quiz-head">
        <h2>✅ Chapter review</h2>
        <p class="muted"><?= $total ?> questions. Pick the best answer (or all that apply when a question says so). Your latest score feeds the readiness tracker.<?= $lastAnswers ? ' Last time: <b>' . $okNow . '/' . $total . '</b>.' : '' ?></p>
      </header>
      <div id="quizBody"></div>
      <div class="quiz-actions">
        <button class="btn btn-primary" id="quizSubmit">Check my answers</button>
        <button class="btn btn-ghost" id="quizRetry" hidden>Try again</button>
        <button class="tool tool-soon" disabled title="Voice answers: coming soon">🎤 <em>soon</em></button>
      </div>
      <div id="quizResult" class="quiz-result" hidden></div>
    </section>
    <?php endif; ?>

    <footer class="chapter-foot">
      <div class="finish">
        <button class="btn btn-primary btn-lg" id="completeBtn" <?= $done ? 'hidden' : '' ?>>Mark chapter complete ✓</button>
        <span class="done-note" id="doneNote" <?= $done ? '' : 'hidden' ?>>✓ Completed <button class="linkish" id="undoBtn">undo</button></span>
      </div>
      <div class="pager">
        <?php if ($nav['prev']): ?><a class="btn btn-ghost" href="<?= h(url('chapter', ['c' => $course['slug'], 'id' => $nav['prev']['id']])) ?>">← <?= h($nav['prev']['title']) ?></a><?php else: ?><span></span><?php endif; ?>
        <?php if ($nav['next']): ?><a class="btn btn-ghost" id="nextLink" href="<?= h(url('chapter', ['c' => $course['slug'], 'id' => $nav['next']['id']])) ?>"><?= h($nav['next']['title']) ?> →</a><?php endif; ?>
      </div>
    </footer>
  </article>

  <aside class="toc" id="toc" aria-label="Contents">
    <div class="toc-inner">
      <h3>In this chapter</h3>
      <ol>
        <?php foreach ($data['toc'] as $t): ?><li><a href="#<?= h($t['id']) ?>"><?= h($t['title']) ?></a></li><?php endforeach; ?>
        <?php if ($total): ?><li><a href="#quiz">Chapter review</a></li><?php endif; ?>
      </ol>
      <div class="toc-meter"><small>Reading</small><div class="meter"><div class="meter-fill" id="tocFill" style="width:0%"></div></div></div>
    </div>
  </aside>
</div>

<script type="application/json" id="chapterCfg"><?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
