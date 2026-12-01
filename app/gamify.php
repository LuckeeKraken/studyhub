<?php
declare(strict_types=1);

const XP_CHAPTER = 50;
const XP_CORRECT = 5;
const XP_PERFECT = 20;

function badge_catalog(): array
{
    return [
        'first_steps'  => ['icon' => '👣', 'name' => 'First Steps',   'desc' => 'Complete your first chapter'],
        'quiz_taker'   => ['icon' => '📝', 'name' => 'Quiz Taker',    'desc' => 'Submit your first review quiz'],
        'perfect'      => ['icon' => '🎯', 'name' => 'Bullseye',      'desc' => 'Score 100% on a chapter review'],
        'streak_3'     => ['icon' => '🔥', 'name' => 'On a Roll',     'desc' => 'Study 3 days in a row'],
        'streak_7'     => ['icon' => '⚡', 'name' => 'Week Warrior',  'desc' => 'Study 7 days in a row'],
        'five_chapters'=> ['icon' => '📚', 'name' => 'Bookworm',      'desc' => 'Complete 5 chapters'],
        'section_done' => ['icon' => '🏅', 'name' => 'Section Master','desc' => 'Finish every chapter in a section'],
        'sharp_50'     => ['icon' => '🧠', 'name' => 'Sharp Mind',    'desc' => 'Answer 50 review questions correctly'],
        'ready'        => ['icon' => '🚀', 'name' => 'Exam Ready',    'desc' => 'Reach the readiness target on a course'],
    ];
}

function level_for_xp(int $xp): array
{
    $level = 1;
    $need = 100;           // XP needed to go from level n to n+1 grows by 50 each level
    $floor = 0;
    while ($xp >= $floor + $need) {
        $floor += $need;
        $need += 50;
        $level++;
    }
    return ['level' => $level, 'into' => $xp - $floor, 'need' => $need, 'pct' => (int)floor((($xp - $floor) / $need) * 100)];
}

/** Award XP once per event key. Returns XP actually awarded. */
function award_xp(int $uid, string $key, int $amount): int
{
    $st = db()->prepare('INSERT OR IGNORE INTO xp_log (user_id, event_key, amount) VALUES (?,?,?)');
    $st->execute([$uid, $key, $amount]);
    if ($st->rowCount() === 0) {
        return 0;
    }
    db()->prepare('UPDATE users SET xp = xp + ? WHERE id = ?')->execute([$amount, $uid]);
    return $amount;
}

function award_badge(int $uid, string $badge): ?array
{
    $cat = badge_catalog();
    if (!isset($cat[$badge])) {
        return null;
    }
    $st = db()->prepare('INSERT OR IGNORE INTO badges (user_id, badge) VALUES (?,?)');
    $st->execute([$uid, $badge]);
    return $st->rowCount() ? ['key' => $badge] + $cat[$badge] : null;
}

/** Update the daily study streak. Call on any meaningful activity. */
function touch_streak(int $uid): array
{
    $st = db()->prepare('SELECT streak, best_streak, last_active FROM users WHERE id = ?');
    $st->execute([$uid]);
    $u = $st->fetch();
    $today = date('Y-m-d');
    $new = [];
    if ($u['last_active'] === $today) {
        return $new;
    }
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $streak = ($u['last_active'] === $yesterday) ? (int)$u['streak'] + 1 : 1;
    $best = max((int)$u['best_streak'], $streak);
    db()->prepare('UPDATE users SET streak = ?, best_streak = ?, last_active = ? WHERE id = ?')
        ->execute([$streak, $best, $today, $uid]);
    if ($streak >= 3 && ($b = award_badge($uid, 'streak_3'))) {
        $new[] = $b;
    }
    if ($streak >= 7 && ($b = award_badge($uid, 'streak_7'))) {
        $new[] = $b;
    }
    return $new;
}

function user_badges(int $uid): array
{
    $st = db()->prepare('SELECT badge, earned_at FROM badges WHERE user_id = ?');
    $st->execute([$uid]);
    $have = [];
    foreach ($st->fetchAll() as $r) {
        $have[$r['badge']] = $r['earned_at'];
    }
    return $have;
}

/** Streak shown to the user: if they missed yesterday it reads as 0 until they study again. */
function display_streak(array $u): int
{
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    return in_array($u['last_active'], [$today, $yesterday], true) ? (int)$u['streak'] : 0;
}
