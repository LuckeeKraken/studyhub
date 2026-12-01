<?php
declare(strict_types=1);

/**
 * READINESS TRACKER  (kept in one file so the rules are easy to change later)
 *
 *  material % = chapters marked complete  /  total chapters
 *  practice % = review questions whose LATEST answer is correct  /  total review questions
 *               (unanswered questions count as not yet mastered)
 *
 *  A course is "ready" when BOTH are at or above the thresholds in course.json
 *  ("readiness": {"material": 0.85, "practice": 0.85}).
 *
 *  Future: swap practice % for exam-simulator results by adding them here.
 */
function readiness_for(int $uid, array $course): array
{
    $prog = get_progress($uid, $course['slug']);
    $answers = latest_answers($uid, $course['slug']);
    $th = $course['readiness'];

    $sections = [];
    $tCh = $dCh = $tQ = $mQ = $aQ = 0;
    $weak = [];

    foreach ($course['sections'] as $sec) {
        $sCh = $sDone = $sQ = $sOk = $sAnswered = 0;
        foreach ($sec['chapters'] as $ch) {
            $sCh++;
            $isDone = !empty($prog[$ch['id']]['completed']);
            $sDone += $isDone ? 1 : 0;
            $qs = load_questions($course, $ch);
            $chOk = 0;
            $chAns = 0;
            foreach ($qs as $q) {
                $sQ++;
                if (isset($answers[$ch['id']][$q['id']])) {
                    $chAns++;
                    $sAnswered++;
                    if ($answers[$ch['id']][$q['id']] === 1) {
                        $sOk++;
                        $chOk++;
                    }
                }
            }
            $chTotal = count($qs);
            $chPct = $chTotal ? $chOk / $chTotal : 0.0;
            if (!$isDone || ($chTotal && $chPct < $th['practice'])) {
                $weak[] = [
                    'chapter' => $ch,
                    'done' => $isDone,
                    'pct' => $chPct,
                    'answered' => $chAns,
                    'total' => $chTotal,
                    'reason' => !$isDone ? 'Not finished yet' : ($chAns === 0 ? 'Review quiz not taken' : 'Review score below target'),
                ];
            }
        }
        $material = $sCh ? $sDone / $sCh : 0.0;
        $practice = $sQ ? $sOk / $sQ : 0.0;
        $sections[] = [
            'id' => $sec['id'], 'title' => $sec['title'], 'weight' => $sec['weight'] ?? null,
            'chapters' => $sCh, 'done' => $sDone, 'questions' => $sQ, 'mastered' => $sOk, 'answered' => $sAnswered,
            'material' => $material, 'practice' => $practice,
            'ready' => $material >= $th['material'] && $practice >= $th['practice'],
        ];
        $tCh += $sCh; $dCh += $sDone; $tQ += $sQ; $mQ += $sOk; $aQ += $sAnswered;
    }

    $material = $tCh ? $dCh / $tCh : 0.0;
    $practice = $tQ ? $mQ / $tQ : 0.0;
    $accuracy = $aQ ? $mQ / $aQ : 0.0;

    return [
        'material' => $material,
        'practice' => $practice,
        'accuracy' => $accuracy,
        'chapters_total' => $tCh, 'chapters_done' => $dCh,
        'questions_total' => $tQ, 'questions_mastered' => $mQ, 'questions_answered' => $aQ,
        'thresholds' => $th,
        'ready' => $tCh > 0 && $tQ > 0 && $material >= $th['material'] && $practice >= $th['practice'],
        'sections' => $sections,
        'weak' => $weak,
    ];
}

function pct(float $f): int
{
    return (int)round($f * 100);
}

/** Horizontal meter with a marker at the target (view helper). */
function meter(float $value, float $target, string $label = '', string $class = ''): string
{
    $v = pct($value);
    $t = pct($target);
    $ok = $value >= $target ? ' meter-ok' : '';
    return '<div class="meter ' . h($class) . $ok . '" role="progressbar" aria-valuenow="' . $v . '" aria-valuemin="0" aria-valuemax="100" aria-label="' . h($label) . '">'
        . '<div class="meter-fill" style="width:' . $v . '%"></div>'
        . '<span class="meter-target" style="left:' . $t . '%" title="Target ' . $t . '%"></span></div>';
}

/** SVG ring gauge (view helper). */
function ring(float $value, float $target, string $center, string $label): string
{
    $r = 42;
    $c = 2 * M_PI * $r;
    $off = $c * (1 - max(0, min(1, $value)));
    $ok = $value >= $target ? ' ring-ok' : '';
    $ang = $target * 2 * M_PI - M_PI / 2;
    $tx = 50 + ($r + 0) * cos($ang);
    $ty = 50 + ($r + 0) * sin($ang);
    return '<div class="ring' . $ok . '"><svg viewBox="0 0 100 100" role="img" aria-label="' . h($label) . ' ' . pct($value) . ' percent">'
        . '<circle class="ring-bg" cx="50" cy="50" r="' . $r . '"/>'
        . '<circle class="ring-fg" cx="50" cy="50" r="' . $r . '" stroke-dasharray="' . round($c, 2) . '" stroke-dashoffset="' . round($off, 2) . '" transform="rotate(-90 50 50)"/>'
        . '<circle class="ring-tick" cx="' . round($tx, 2) . '" cy="' . round($ty, 2) . '" r="3.2"/>'
        . '</svg><div class="ring-center"><b>' . h($center) . '</b><small>' . h($label) . '</small></div></div>';
}
