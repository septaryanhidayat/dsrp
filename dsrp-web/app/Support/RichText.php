<?php

namespace App\Support;

use Illuminate\Support\Str;

class RichText
{
    private const ALLOWED_TAGS = '<p><br><b><strong><i><em><u><s><ul><ol><li><h1><h2><h3><h4><blockquote><div><span>';

    /**
     * Sanitizes rich HTML saved from the Admin WYSIWYG editor while preserving formatting & text alignment.
     */
    public static function sanitizeHtml(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        // Remove dangerous scripts/styles completely before strip_tags
        $raw = preg_replace('/<(script|style|iframe|object|embed)\b[^>]*>.*?<\/\1>/is', '', $raw) ?? $raw;
        $clean = strip_tags($raw, self::ALLOWED_TAGS);

        // Strip all attributes except safe text-align CSS on block/inline tags
        $clean = preg_replace_callback(
            '/<([a-z0-9]+)\b([^>]*)>/i',
            static function (array $m): string {
                $tag = strtolower($m[1]);
                $attrs = $m[2] ?? '';
                if (preg_match('/style\s*=\s*(["\'])(.*?)\1/is', $attrs, $styleMatch)) {
                    $styleVal = $styleMatch[2];
                    if (preg_match('/text-align\s*:\s*(left|center|right|justify)\b/i', $styleVal, $alignMatch)) {
                        $align = strtolower($alignMatch[1]);

                        return "<{$tag} style=\"text-align: {$align};\">";
                    }
                }

                return "<{$tag}>";
            },
            $clean
        ) ?? $clean;

        return trim($clean);
    }

    /**
     * Renders Article / Campaign / Package content safely, supporting both HTML editor output and plain/markdown text.
     */
    public static function renderRichContent(?string $content): string
    {
        $raw = trim((string) $content);
        if ($raw === '') {
            return '';
        }

        if (preg_match('/<(p|div|b|strong|i|em|u|s|ul|ol|li|h[1-4]|blockquote|br)\b/i', $raw) === 1) {
            return self::sanitizeHtml($raw);
        }

        return self::renderAiMarkdown($raw);
    }

    /**
     * Converts Markdown/AI output (#, ##, ###, **bold**, *italic*, - / * bullets, 1. lists)
     * into clean semantic HTML without raw markdown symbols.
     */
    public static function renderAiMarkdown(?string $text): string
    {
        $raw = str_replace(["\r\n", "\r"], "\n", trim((string) $text));
        if ($raw === '') {
            return '';
        }

        $lines = explode("\n", $raw);
        $html = [];
        $listType = null;

        $closeList = static function () use (&$html, &$listType): void {
            if ($listType !== null) {
                $html[] = "</{$listType}>";
                $listType = null;
            }
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                $closeList();
                continue;
            }

            if (preg_match('/^[-*_]{3,}$/', $trimmed)) {
                $closeList();
                $html[] = '<hr class="my-3 border-slate-200">';
                continue;
            }

            if (preg_match('/^(#{1,4})\s+(.+)$/', $trimmed, $m)) {
                $closeList();
                $level = min(4, max(2, strlen($m[1])));
                $title = self::formatInlineMarkdown(trim($m[2]));
                $html[] = "<h{$level}>{$title}</h{$level}>";
                continue;
            }

            if (preg_match('/^>\s*(.+)$/', $trimmed, $m)) {
                $closeList();
                $html[] = '<blockquote>' . self::formatInlineMarkdown($m[1]) . '</blockquote>';
                continue;
            }

            if (preg_match('/^[\*\-\•]\s+(.+)$/u', $trimmed, $m)) {
                if ($listType !== 'ul') {
                    $closeList();
                    $html[] = '<ul>';
                    $listType = 'ul';
                }
                $html[] = '<li>' . self::formatInlineMarkdown($m[1]) . '</li>';
                continue;
            }

            if (preg_match('/^\d+[.)]\s+(.+)$/', $trimmed, $m)) {
                if ($listType !== 'ol') {
                    $closeList();
                    $html[] = '<ol>';
                    $listType = 'ol';
                }
                $html[] = '<li>' . self::formatInlineMarkdown($m[1]) . '</li>';
                continue;
            }

            $closeList();
            $html[] = '<p>' . self::formatInlineMarkdown($trimmed) . '</p>';
        }

        $closeList();

        return implode("\n", $html);
    }

    /**
     * Produces a clean plain-text excerpt free of HTML tags or Markdown symbols.
     */
    public static function plainSummary(?string $content, int $limit = 160): string
    {
        $text = strip_tags((string) $content);
        $text = preg_replace('/^#{1,6}\s*/m', '', $text) ?? $text;
        $text = str_replace(['**', '__', '~~', '`'], '', $text);
        $text = preg_replace('/(?<!\S)\*([^*\n]+)\*(?!\S)/', '$1', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? $text;

        return Str::limit(trim($text), $limit);
    }

    private static function formatInlineMarkdown(string $text): string
    {
        $escaped = e($text);
        // Strip unmatched standalone bold/heading hashes if Gemini doubled them
        $escaped = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escaped) ?? $escaped;
        $escaped = preg_replace('/__(.+?)__/s', '<u>$1</u>', $escaped) ?? $escaped;
        $escaped = preg_replace('/(?<!\*)\*([^*\n]+?)\*(?!\*)/', '<em>$1</em>', $escaped) ?? $escaped;
        $escaped = preg_replace('/`([^`\n]+?)`/', '<code class="px-1.5 py-0.5 rounded bg-slate-100 text-[#144d17] text-[12px] font-mono">$1</code>', $escaped) ?? $escaped;

        return trim(str_replace(['**', '##'], '', $escaped));
    }
}
