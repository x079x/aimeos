<?php
namespace App\Support;

/**
 * Minimal, safe formatting for merchant pages: everything is escaped first, then
 * "## heading", "- list item", **bold** and blank-line paragraphs become HTML.
 * No raw HTML from merchants is ever output.
 */
final class PageText
{
    public static function render(string $text): string
    {
        $html = '';
        $list = false;
        foreach (preg_split('/\r?\n/', trim($text)) as $line) {
            $line = trim($line);
            $safe = preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', e($line));
            if (str_starts_with($line, '- ') || str_starts_with($line, '• ')) {
                if (!$list) { $html .= '<ul>'; $list = true; }
                $html .= '<li>'.mb_substr($safe, 2).'</li>';
                continue;
            }
            if ($list) { $html .= '</ul>'; $list = false; }
            if ($line === '') { continue; }
            $html .= str_starts_with($line, '## ') ? '<h2>'.mb_substr($safe, 3).'</h2>' : '<p>'.$safe.'</p>';
        }
        return $html.($list ? '</ul>' : '');
    }
}
