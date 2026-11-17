<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Tiny, strict Markdown-to-HTML renderer for release notes (no dependency, no raw HTML).
 *
 * The text comes from the vendor's license server, so the admin's browser must never trust it: EVERYTHING
 * is HTML-escaped first, and only the tags created here exist in the output:
 *   h3 h4 h5 p ul ol li strong em code pre a
 * Supported syntax: `#`..`####` headings (rendered as h3..h5), `-`/`*`/`+` and `1.` lists (flat),
 * ``` fenced code, paragraphs, **bold**, *emphasis*, `code`, and [label](https://...) links. Links accept
 * only http(s) and open in a new tab with rel="noopener noreferrer nofollow". Anything else stays plain text.
 */
final class MarkdownLite
{
    private const MAX_INPUT_BYTES = 200000;
    private const PLACEHOLDER = "\x00";

    public static function toHtml(string $markdown): string
    {
        $markdown = str_replace(["\r\n", "\r", self::PLACEHOLDER], ["\n", "\n", ''], $markdown);
        if (strlen($markdown) > self::MAX_INPUT_BYTES) {
            $markdown = mb_strcut($markdown, 0, self::MAX_INPUT_BYTES, 'UTF-8');
        }

        $out = [];
        $paragraph = [];
        $list = ['type' => null, 'items' => []];
        $code = null;

        foreach (explode("\n", $markdown) as $line) {
            if ($code !== null) {
                if (trim($line) === '```') {
                    $out[] = '<pre><code>' . htmlspecialchars(implode("\n", $code), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
                    $code = null;
                } else {
                    $code[] = $line;
                }

                continue;
            }

            if (str_starts_with(ltrim($line), '```')) {
                self::flushParagraph($out, $paragraph);
                self::flushList($out, $list);
                $code = [];

                continue;
            }

            if (trim($line) === '') {
                self::flushParagraph($out, $paragraph);
                self::flushList($out, $list);

                continue;
            }

            if (preg_match('/^(#{1,6})\s+(.+?)\s*#*\s*$/u', $line, $m) === 1) {
                self::flushParagraph($out, $paragraph);
                self::flushList($out, $list);
                $level = min(max(strlen($m[1]), 2) + 1, 5);
                $out[] = '<h' . $level . '>' . self::inline($m[2]) . '</h' . $level . '>';

                continue;
            }

            if (preg_match('/^\s{0,3}[-*+]\s+(.*)$/u', $line, $m) === 1) {
                self::flushParagraph($out, $paragraph);
                if ($list['type'] !== 'ul') {
                    self::flushList($out, $list);
                    $list['type'] = 'ul';
                }
                $list['items'][] = $m[1];

                continue;
            }

            if (preg_match('/^\s{0,3}\d{1,3}[.)]\s+(.*)$/u', $line, $m) === 1) {
                self::flushParagraph($out, $paragraph);
                if ($list['type'] !== 'ol') {
                    self::flushList($out, $list);
                    $list['type'] = 'ol';
                }
                $list['items'][] = $m[1];

                continue;
            }

            self::flushList($out, $list);
            $paragraph[] = trim($line);
        }

        // An unterminated fence still renders as code rather than leaking into the page as raw text.
        if ($code !== null) {
            $out[] = '<pre><code>' . htmlspecialchars(implode("\n", $code), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }
        self::flushParagraph($out, $paragraph);
        self::flushList($out, $list);

        return implode("\n", $out);
    }

    /**
     * @param list<string> $out
     * @param list<string> $paragraph
     */
    private static function flushParagraph(array &$out, array &$paragraph): void
    {
        if ($paragraph !== []) {
            $out[] = '<p>' . self::inline(implode(' ', $paragraph)) . '</p>';
            $paragraph = [];
        }
    }

    /**
     * @param list<string> $out
     * @param array{type: ?string, items: list<string>} $list
     */
    private static function flushList(array &$out, array &$list): void
    {
        if ($list['type'] !== null && $list['items'] !== []) {
            $items = array_map(static fn (string $i): string => '<li>' . self::inline($i) . '</li>', $list['items']);
            $out[] = '<' . $list['type'] . '>' . implode('', $items) . '</' . $list['type'] . '>';
        }
        $list = ['type' => null, 'items' => []];
    }

    /** Escapes first, then adds the few inline tags; code spans and links are protected from further parsing. */
    private static function inline(string $text): string
    {
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $stash = [];
        $keep = static function (string $html) use (&$stash): string {
            $stash[] = $html;

            return self::PLACEHOLDER . (count($stash) - 1) . self::PLACEHOLDER;
        };

        $text = (string) preg_replace_callback('/`([^`]+)`/u', static fn (array $m): string => $keep('<code>' . $m[1] . '</code>'), $text);

        $text = (string) preg_replace_callback(
            '/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/iu',
            static fn (array $m): string => $keep('<a href="' . $m[2] . '" target="_blank" rel="noopener noreferrer nofollow">' . $m[1] . '</a>'),
            $text,
        );

        $text = (string) preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $text);
        $text = (string) preg_replace('/(?<![*\w])\*([^*\s][^*]*?)\*(?![*\w])/u', '<em>$1</em>', $text);

        return (string) preg_replace_callback(
            '/' . self::PLACEHOLDER . '(\d+)' . self::PLACEHOLDER . '/',
            static fn (array $m): string => $stash[(int) $m[1]] ?? '',
            $text,
        );
    }
}
