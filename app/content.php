<?php
declare(strict_types=1);

/**
 * Content loader. Every folder in /content with a course.json is a course ("module").
 * To add a new study guide: copy content/sc-300 to content/<new-slug>, edit course.json,
 * add chapters/*.md and chapters/*.questions.json. No code changes needed.
 */

function courses(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    foreach (glob(CONTENT_DIR . '/*/course.json') ?: [] as $file) {
        $slug = basename(dirname($file));
        if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug)) {
            continue;
        }
        $data = json_decode((string)file_get_contents($file), true);
        if (!is_array($data) || empty($data['sections'])) {
            continue;
        }
        $data['slug'] = $slug;
        // Optional, user-editable extras: content/<slug>/resources.json
        $rf = dirname($file) . '/resources.json';
        $extra = is_file($rf) ? json_decode((string)file_get_contents($rf), true) : null;
        $data['extra_groups'] = is_array($extra['groups'] ?? null) ? $extra['groups'] : [];
        $data['extra_chapters'] = is_array($extra['chapters'] ?? null) ? $extra['chapters'] : [];
        $data['readiness'] = array_merge(['material' => 0.85, 'practice' => 0.85], $data['readiness'] ?? []);
        $cache[$slug] = $data;
    }
    ksort($cache);
    return $cache;
}

function course(string $slug): ?array
{
    return courses()[$slug] ?? null;
}

/** Flat ordered list of chapters with their section info attached. */
function course_chapters(array $course): array
{
    $out = [];
    foreach ($course['sections'] as $si => $sec) {
        foreach ($sec['chapters'] as $ch) {
            $ch['section_id'] = $sec['id'];
            $ch['section_title'] = $sec['title'];
            $ch['section_index'] = $si;
            $out[] = $ch;
        }
    }
    return $out;
}

function find_chapter(array $course, string $id): ?array
{
    foreach (course_chapters($course) as $ch) {
        if ($ch['id'] === $id) {
            return $ch;
        }
    }
    return null;
}

function chapter_neighbors(array $course, string $id): array
{
    $list = course_chapters($course);
    foreach ($list as $i => $ch) {
        if ($ch['id'] === $id) {
            return ['prev' => $list[$i - 1] ?? null, 'next' => $list[$i + 1] ?? null];
        }
    }
    return ['prev' => null, 'next' => null];
}

function parse_frontmatter(string $raw): array
{
    $meta = [];
    $body = $raw;
    if (preg_match('/\A---\R(.*?)\R---\R?(.*)\z/s', $raw, $m)) {
        $body = $m[2];
        $key = null;
        foreach (preg_split('/\R/', $m[1]) as $line) {
            if (preg_match('/^([a-z_]+):\s*(.*)$/i', $line, $kv)) {
                $key = $kv[1];
                $meta[$key] = $kv[2] === '' ? [] : $kv[2];
            } elseif ($key !== null && preg_match('/^\s*-\s+(.*)$/', $line, $li)) {
                if (!is_array($meta[$key])) {
                    $meta[$key] = [];
                }
                $meta[$key][] = $li[1];
            }
        }
    }
    return [$meta, $body];
}

function load_chapter(array $course, array $ch): ?array
{
    $base = CONTENT_DIR . '/' . $course['slug'] . '/chapters/' . basename($ch['file'], '.md');
    $mdFile = $base . '.md';
    if (!is_file($mdFile)) {
        return null;
    }
    [$meta, $body] = parse_frontmatter((string)file_get_contents($mdFile));
    $rendered = md_render($body);

    $links = function ($list): array {
        $out = [];
        foreach ((array)$list as $row) {
            $parts = array_map('trim', explode('|', (string)$row, 2));
            if (count($parts) === 2 && preg_match('#^https?://#', $parts[1])) {
                $out[] = ['title' => $parts[0], 'url' => $parts[1]];
            }
        }
        return $out;
    };

    return [
        'meta' => $meta,
        'html' => $rendered['html'],
        'toc' => $rendered['toc'],
        'objectives' => (array)($meta['objectives'] ?? []),
        'sources' => $links($meta['sources'] ?? []),
        'videos' => $links($meta['videos'] ?? []),
    ];
}

/** Questions including answers (server-side only). */
function load_questions(array $course, array $ch): array
{
    $file = CONTENT_DIR . '/' . $course['slug'] . '/chapters/' . basename($ch['file'], '.md') . '.questions.json';
    if (!is_file($file)) {
        return [];
    }
    $q = json_decode((string)file_get_contents($file), true);
    return is_array($q) ? $q : [];
}

/** Questions safe to send to the browser (no answers/explanations). */
function public_questions(array $questions): array
{
    return array_map(fn($q) => [
        'id' => $q['id'],
        'type' => $q['type'] ?? 'single',
        'q' => $q['q'],
        'options' => $q['options'],
    ], $questions);
}

function course_question_count(array $course): int
{
    static $cache = [];
    $slug = $course['slug'];
    if (!isset($cache[$slug])) {
        $n = 0;
        foreach (course_chapters($course) as $ch) {
            $n += count(load_questions($course, $ch));
        }
        $cache[$slug] = $n;
    }
    return $cache[$slug];
}


/** Safe link icon by type. */
function res_icon(array $r): string
{
    return match ($r['type'] ?? 'link') { 'playlist' => '📺', 'video' => '▶️', 'book' => '📖', 'practice' => '📝', default => '🔗' };
}

/** Only http(s) URLs are rendered as links. */
function res_url(array $r): string
{
    $u = (string)($r['url'] ?? '');
    return preg_match('#^https?://#i', $u) ? $u : '#';
}
