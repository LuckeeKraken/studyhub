<?php
declare(strict_types=1);

/** JSON API used by the chapter page (progress, quiz, theme, videos). POST only, CSRF-protected. */

$u = current_user();
if (!$u) {
    json_out(['ok' => false, 'error' => 'Not signed in'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST required'], 405);
}
csrf_check();

$in = json_decode((string)file_get_contents('php://input'), true);
$in = is_array($in) ? $in : [];
$action = (string)($_GET['a'] ?? '');
$uid = (int)$u['id'];

$c = isset($in['course']) ? course((string)$in['course']) : null;
$ch = ($c && isset($in['chapter'])) ? find_chapter($c, (string)$in['chapter']) : null;

switch ($action) {
    case 'scroll':
        if (!$c || !$ch) {
            json_out(['ok' => false, 'error' => 'Unknown chapter'], 400);
        }
        save_scroll($uid, $c['slug'], $ch['id'], (int)($in['pct'] ?? 0), isset($in['anchor']) ? (string)$in['anchor'] : null);
        touch_streak($uid);
        json_out(['ok' => true]);

    case 'complete':
        if (!$c || !$ch) {
            json_out(['ok' => false, 'error' => 'Unknown chapter'], 400);
        }
        $ev = complete_chapter($uid, $c, $ch['id']);
        $r = readiness_for($uid, $c);
        json_out(['ok' => true] + $ev + ['material' => pct($r['material']), 'practice' => pct($r['practice'])]);

    case 'uncomplete':
        if (!$c || !$ch) {
            json_out(['ok' => false, 'error' => 'Unknown chapter'], 400);
        }
        uncomplete_chapter($uid, $c['slug'], $ch['id']);
        json_out(['ok' => true]);

    case 'quiz':
        if (!$c || !$ch) {
            json_out(['ok' => false, 'error' => 'Unknown chapter'], 400);
        }
        $answers = is_array($in['answers'] ?? null) ? $in['answers'] : [];
        $res = grade_and_record($uid, $c, $ch, $answers);
        $r = readiness_for($uid, $c);
        json_out(['ok' => true] + $res + ['material' => pct($r['material']), 'practice' => pct($r['practice'])]);

    case 'theme':
        $t = (string)($in['theme'] ?? 'light');
        if (!in_array($t, ['light', 'dark', 'ocean', 'sunset'], true)) {
            json_out(['ok' => false, 'error' => 'Bad theme'], 400);
        }
        db()->prepare('UPDATE users SET theme=? WHERE id=?')->execute([$t, $uid]);
        json_out(['ok' => true]);

    case 'video':
        if (!(int)$u['is_admin']) {
            json_out(['ok' => false, 'error' => 'Admins only'], 403);
        }
        if (!$c || !$ch) {
            json_out(['ok' => false, 'error' => 'Unknown chapter'], 400);
        }
        $vurl = trim((string)($in['url'] ?? ''));
        $vtitle = trim((string)($in['title'] ?? ''));
        if ($vurl === '') {
            db()->prepare('DELETE FROM video_links WHERE course=? AND chapter=?')->execute([$c['slug'], $ch['id']]);
            json_out(['ok' => true, 'removed' => true]);
        }
        if (!preg_match('#^https?://#i', $vurl) || strlen($vurl) > 500) {
            json_out(['ok' => false, 'error' => 'Enter a full http(s) link.'], 400);
        }
        db()->prepare('INSERT INTO video_links (course, chapter, title, url) VALUES (?,?,?,?)
            ON CONFLICT(course, chapter) DO UPDATE SET title=excluded.title, url=excluded.url')
            ->execute([$c['slug'], $ch['id'], substr($vtitle, 0, 120), $vurl]);
        json_out(['ok' => true]);

    default:
        json_out(['ok' => false, 'error' => 'Unknown action'], 404);
}
