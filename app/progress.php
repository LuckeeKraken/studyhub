<?php
declare(strict_types=1);

function get_progress(int $uid, string $course): array
{
    $st = db()->prepare('SELECT * FROM progress WHERE user_id = ? AND course = ?');
    $st->execute([$uid, $course]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $out[$r['chapter']] = $r;
    }
    return $out;
}

function save_scroll(int $uid, string $course, string $chapter, int $pct, ?string $anchor): void
{
    $pct = max(0, min(100, $pct));
    $anchor = $anchor !== null ? substr(preg_replace('/[^a-z0-9-]/i', '', $anchor), 0, 80) : null;
    db()->prepare(
        'INSERT INTO progress (user_id, course, chapter, scroll_pct, anchor, updated_at)
         VALUES (?,?,?,?,?,CURRENT_TIMESTAMP)
         ON CONFLICT(user_id, course, chapter) DO UPDATE SET
           scroll_pct = excluded.scroll_pct, anchor = excluded.anchor, updated_at = CURRENT_TIMESTAMP'
    )->execute([$uid, $course, $chapter, $pct, $anchor]);
}

/** Mark complete; returns events for the UI (xp, badges). */
function complete_chapter(int $uid, array $course, string $chapter): array
{
    $slug = $course['slug'];
    $pdo = db();
    $already = $pdo->prepare('SELECT completed FROM progress WHERE user_id=? AND course=? AND chapter=?');
    $already->execute([$uid, $slug, $chapter]);
    $row = $already->fetch();
    if ($row && (int)$row['completed'] === 1) {
        return ['xp' => 0, 'badges' => [], 'already' => true];
    }
    $pdo->prepare(
        'INSERT INTO progress (user_id, course, chapter, scroll_pct, completed, completed_at, updated_at)
         VALUES (?,?,?,100,1,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
         ON CONFLICT(user_id, course, chapter) DO UPDATE SET
           completed = 1, completed_at = CURRENT_TIMESTAMP, scroll_pct = 100, updated_at = CURRENT_TIMESTAMP'
    )->execute([$uid, $slug, $chapter]);

    $badges = touch_streak($uid);
    $xp = award_xp($uid, "chapter:$slug:$chapter", XP_CHAPTER);

    $done = get_progress($uid, $slug);
    $doneIds = array_keys(array_filter($done, fn($r) => (int)$r['completed'] === 1));
    $count = $pdo->prepare('SELECT COUNT(*) FROM progress WHERE user_id=? AND completed=1');
    $count->execute([$uid]);
    $total = (int)$count->fetchColumn();
    if ($b = award_badge($uid, 'first_steps')) {
        $badges[] = $b;
    }
    if ($total >= 5 && ($b = award_badge($uid, 'five_chapters'))) {
        $badges[] = $b;
    }
    foreach ($course['sections'] as $sec) {
        $ids = array_column($sec['chapters'], 'id');
        if ($ids && !array_diff($ids, $doneIds) && ($b = award_badge($uid, 'section_done'))) {
            $badges[] = $b;
        }
    }
    if (($r = readiness_for($uid, $course)) && $r['ready'] && ($b = award_badge($uid, 'ready'))) {
        $badges[] = $b;
    }
    return ['xp' => $xp, 'badges' => $badges, 'already' => false];
}

function uncomplete_chapter(int $uid, string $course, string $chapter): void
{
    db()->prepare('UPDATE progress SET completed = 0, completed_at = NULL WHERE user_id=? AND course=? AND chapter=?')
        ->execute([$uid, $course, $chapter]);
}

/** Latest answer per question: chapter => [question_id => 0|1] */
function latest_answers(int $uid, string $course): array
{
    $st = db()->prepare(
        'SELECT a.chapter, a.question_id, a.correct FROM attempts a
         JOIN (SELECT MAX(id) mid FROM attempts WHERE user_id=? AND course=? GROUP BY chapter, question_id) m ON m.mid = a.id'
    );
    $st->execute([$uid, $course]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $out[$r['chapter']][$r['question_id']] = (int)$r['correct'];
    }
    return $out;
}

/** Grade a submission server-side and record it. */
function grade_and_record(int $uid, array $course, array $ch, array $answers): array
{
    $questions = load_questions($course, $ch);
    $results = [];
    $score = 0;
    $newlyCorrectXp = 0;
    $pdo = db();
    $ins = $pdo->prepare('INSERT INTO attempts (user_id, course, chapter, question_id, correct) VALUES (?,?,?,?,?)');
    $pdo->beginTransaction();
    foreach ($questions as $q) {
        $given = $answers[$q['id']] ?? [];
        $given = array_values(array_unique(array_map('intval', (array)$given)));
        sort($given);
        $right = array_map('intval', $q['answer']);
        sort($right);
        $ok = ($given === $right);
        if ($ok) {
            $score++;
            $newlyCorrectXp += award_xp($uid, 'q:' . $course['slug'] . ':' . $ch['id'] . ':' . $q['id'], XP_CORRECT);
        }
        $ins->execute([$uid, $course['slug'], $ch['id'], $q['id'], $ok ? 1 : 0]);
        $results[] = [
            'id' => $q['id'],
            'correct' => $ok,
            'answer' => $right,
            'explain' => $q['explain'] ?? '',
        ];
    }
    $total = count($questions);
    $pdo->prepare('INSERT INTO quiz_runs (user_id, course, chapter, score, total) VALUES (?,?,?,?,?)')
        ->execute([$uid, $course['slug'], $ch['id'], $score, $total]);
    $pdo->commit();

    $badges = touch_streak($uid);
    $xp = $newlyCorrectXp;
    if ($b = award_badge($uid, 'quiz_taker')) {
        $badges[] = $b;
    }
    if ($total > 0 && $score === $total) {
        $xp += award_xp($uid, 'perfect:' . $course['slug'] . ':' . $ch['id'], XP_PERFECT);
        if ($b = award_badge($uid, 'perfect')) {
            $badges[] = $b;
        }
    }
    $cnt = $pdo->prepare('SELECT COUNT(DISTINCT course || chapter || question_id) FROM attempts WHERE user_id=? AND correct=1');
    $cnt->execute([$uid]);
    if ((int)$cnt->fetchColumn() >= 50 && ($b = award_badge($uid, 'sharp_50'))) {
        $badges[] = $b;
    }
    if (($r = readiness_for($uid, $course)) && $r['ready'] && ($b = award_badge($uid, 'ready'))) {
        $badges[] = $b;
    }
    return ['score' => $score, 'total' => $total, 'results' => $results, 'xp' => $xp, 'badges' => $badges];
}

/** Where should "Continue studying" go? Most recently touched unfinished chapter, else next unfinished. */
function resume_target(int $uid): ?array
{
    $st = db()->prepare('SELECT course, chapter, scroll_pct, anchor FROM progress WHERE user_id=? AND completed=0 ORDER BY updated_at DESC LIMIT 1');
    $st->execute([$uid]);
    $row = $st->fetch();
    if ($row && ($c = course($row['course'])) && find_chapter($c, $row['chapter'])) {
        return ['course' => $c, 'chapter' => find_chapter($c, $row['chapter']), 'pct' => (int)$row['scroll_pct'], 'anchor' => $row['anchor'], 'state' => 'resume'];
    }
    // otherwise first unfinished chapter of the most recently active course, or the first course
    $st = db()->prepare('SELECT course FROM progress WHERE user_id=? ORDER BY updated_at DESC LIMIT 1');
    $st->execute([$uid]);
    $slug = $st->fetchColumn();
    $c = $slug ? course((string)$slug) : (array_values(courses())[0] ?? null);
    if (!$c) {
        return null;
    }
    $prog = get_progress($uid, $c['slug']);
    foreach (course_chapters($c) as $ch) {
        if (empty($prog[$ch['id']]['completed'])) {
            return ['course' => $c, 'chapter' => $ch, 'pct' => 0, 'anchor' => null, 'state' => $prog ? 'next' : 'start'];
        }
    }
    return ['course' => $c, 'chapter' => null, 'pct' => 0, 'anchor' => null, 'state' => 'finished'];
}
