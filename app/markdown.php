<?php
declare(strict_types=1);

/**
 * Small, safe Markdown subset renderer (all input is HTML-escaped first).
 * Supports: ## / ### headings, paragraphs, **bold**, *italic*, `code`, [links](https://..),
 * bullet / numbered lists (2-level), tables, fenced code, blockquotes,
 * callouts ( > [!TIP] / [!EXAM] / [!WARNING] / [!NOTE] / [!REMEMBER] ), horizontal rules.
 */

function md_slug(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $s) ?? '', '-'));
    return $s === '' ? 'section' : $s;
}

function md_inline(string $t): string
{
    $codes = [];
    // code spans first (protect contents)
    $t = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
        $codes[] = '<code>' . htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>';
        return "\x01" . (count($codes) - 1) . "\x02";
    }, $t) ?? $t;

    $t = htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // links: only http(s) and mailto
    $t = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', function ($m) {
        return '<a href="' . $m[2] . '" target="_blank" rel="noopener noreferrer">' . $m[1] . '</a>';
    }, $t) ?? $t;
    $t = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $t) ?? $t;
    $t = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/s', '<em>$1</em>', $t) ?? $t;

    $t = preg_replace_callback("/\x01(\d+)\x02/", fn($m) => $codes[(int)$m[1]], $t) ?? $t;
    return $t;
}

function md_render(string $src): array
{
    $src = str_replace(["\r\n", "\r"], "\n", $src);
    $lines = explode("\n", $src);
    $n = count($lines);
    $html = '';
    $toc = [];
    $i = 0;
    $usedSlugs = [];

    while ($i < $n) {
        $line = $lines[$i];

        if (trim($line) === '') {
            $i++;
            continue;
        }

        // fenced code
        if (preg_match('/^```\s*([\w+-]*)\s*$/', $line, $m)) {
            $i++;
            $code = [];
            while ($i < $n && !preg_match('/^```\s*$/', $lines[$i])) {
                $code[] = $lines[$i++];
            }
            $i++;
            $lang = $m[1] !== '' ? ' data-lang="' . h($m[1]) . '"' : '';
            $html .= '<pre class="code"' . $lang . '><code>' . h(implode("\n", $code)) . "</code></pre>\n";
            continue;
        }

        // headings
        if (preg_match('/^(#{2,4})\s+(.+?)\s*#*\s*$/', $line, $m)) {
            $level = strlen($m[1]);
            $text = $m[2];
            $slug = md_slug($text);
            $base = $slug;
            $k = 2;
            while (isset($usedSlugs[$slug])) {
                $slug = $base . '-' . $k++;
            }
            $usedSlugs[$slug] = true;
            if ($level === 2) {
                $toc[] = ['id' => $slug, 'title' => $text];
            }
            $html .= "<h$level id=\"$slug\">" . md_inline($text) . "</h$level>\n";
            $i++;
            continue;
        }

        // hr
        if (preg_match('/^\s*(-{3,}|\*{3,})\s*$/', $line)) {
            $html .= "<hr>\n";
            $i++;
            continue;
        }

        // table
        if (str_starts_with(ltrim($line), '|') && $i + 1 < $n && preg_match('/^\s*\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*\|?\s*$/', $lines[$i + 1])) {
            $rows = [];
            while ($i < $n && str_starts_with(ltrim($lines[$i]), '|')) {
                $rows[] = $lines[$i++];
            }
            $cells = function (string $r): array {
                $r = trim($r);
                $r = trim($r, '|');
                return array_map('trim', explode('|', $r));
            };
            $head = $cells(array_shift($rows));
            array_shift($rows); // separator
            $html .= '<div class="table-wrap"><table><thead><tr>';
            foreach ($head as $c) {
                $html .= '<th>' . md_inline($c) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($rows as $r) {
                $html .= '<tr>';
                foreach ($cells($r) as $c) {
                    $html .= '<td>' . md_inline($c) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= "</tbody></table></div>\n";
            continue;
        }

        // blockquote / callout
        if (str_starts_with($line, '>')) {
            $buf = [];
            while ($i < $n && str_starts_with($lines[$i], '>')) {
                $buf[] = preg_replace('/^>\s?/', '', $lines[$i]);
                $i++;
            }
            $type = 'quote';
            if (preg_match('/^\[!(TIP|EXAM|WARNING|NOTE|REMEMBER|LAB)\]\s*(.*)$/i', $buf[0], $m)) {
                $type = strtolower($m[1]);
                $buf[0] = $m[2];
            }
            $labels = ['tip' => 'Tip', 'exam' => 'Exam focus', 'warning' => 'Watch out', 'note' => 'Note', 'remember' => 'Remember', 'lab' => 'Try it', 'quote' => ''];
            $inner = md_render(implode("\n", array_filter($buf, fn($x) => true)));
            $label = $labels[$type] ?? '';
            $html .= '<aside class="callout callout-' . $type . '">' . ($label ? '<div class="callout-title">' . $label . '</div>' : '') . $inner['html'] . "</aside>\n";
            continue;
        }

        // lists (2 levels)
        if (preg_match('/^(\s*)([-*]|\d+\.)\s+(.*)$/', $line)) {
            $items = [];
            while ($i < $n && preg_match('/^(\s*)([-*]|\d+\.)\s+(.*)$/', $lines[$i], $m)) {
                $indent = intdiv(strlen(str_replace("\t", '  ', $m[1])), 2);
                $ordered = (bool)preg_match('/^\d+\.$/', $m[2]);
                $text = $m[3];
                $i++;
                // continuation lines (indented, not a list item)
                while ($i < $n && trim($lines[$i]) !== '' && preg_match('/^\s{2,}\S/', $lines[$i]) && !preg_match('/^(\s*)([-*]|\d+\.)\s+/', $lines[$i])) {
                    $text .= ' ' . trim($lines[$i]);
                    $i++;
                }
                $items[] = ['lvl' => min($indent, 1), 'ord' => $ordered, 'text' => $text];
            }
            $html .= md_list($items);
            continue;
        }

        // paragraph
        $buf = [];
        while ($i < $n && trim($lines[$i]) !== ''
            && !preg_match('/^(#{2,4}\s|```|>|\s*(-{3,}|\*{3,})\s*$|\s*([-*]|\d+\.)\s+)/', $lines[$i])
            && !str_starts_with(ltrim($lines[$i]), '|')) {
            $buf[] = trim($lines[$i]);
            $i++;
        }
        if (!$buf) {
            $buf[] = trim($lines[$i]);
            $i++;
        }
        $html .= '<p>' . md_inline(implode(' ', $buf)) . "</p>\n";
    }

    return ['html' => $html, 'toc' => $toc];
}

function md_list(array $items): string
{
    $out = '';
    $stack = [];
    foreach ($items as $idx => $it) {
        $tag = $it['ord'] ? 'ol' : 'ul';
        $lvl = $it['lvl'];
        while (count($stack) > $lvl + 1) {
            $out .= '</li></' . array_pop($stack) . '>';
        }
        if (count($stack) === $lvl + 1) {
            $out .= '</li><li>';
        } else {
            $out .= '<' . $tag . '><li>';
            $stack[] = $tag;
        }
        $out .= md_inline($it['text']);
    }
    while ($stack) {
        $out .= '</li></' . array_pop($stack) . '>';
    }
    return $out . "\n";
}
