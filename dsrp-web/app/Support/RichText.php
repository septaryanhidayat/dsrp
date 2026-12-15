<?php

namespace App\Support;

use Illuminate\Support\Str;

class RichText
{
    private const ALLOWED_TAG_NAMES = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's',
        'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4',
        'blockquote', 'div', 'span', 'a',
    ];

    private const DROP_SUBTREE_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed',
        'svg', 'math', 'template', 'noscript', 'form',
    ];

    /**
     * Sanitizes rich HTML saved from the Admin WYSIWYG editor while preserving formatting & text alignment.
     */
    public static function sanitizeHtml(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prevErrors = libxml_use_internal_errors(true);
        $wrapped = '<?xml encoding="utf-8" ?><div id="__dsrp_root">' . $raw . '</div>';
        $loaded = $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        if (! $loaded) {
            return e(strip_tags($raw));
        }

        $root = $dom->getElementById('__dsrp_root');
        if (! $root) {
            return e(strip_tags($raw));
        }

        self::sanitizeDomNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeDomNode(\DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_COMMENT_NODE || $node->nodeType === XML_PI_NODE) {
                $parent->removeChild($node);
                continue;
            }

            if (! ($node instanceof \DOMElement)) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROP_SUBTREE_TAGS, true)) {
                $parent->removeChild($node);
                continue;
            }

            self::sanitizeDomNode($node);

            if (! in_array($tag, self::ALLOWED_TAG_NAMES, true)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            $safeAlign = null;
            if ($node->hasAttribute('style')) {
                $styleVal = $node->getAttribute('style');
                if (preg_match('/(?:^|;)\s*text-align\s*:\s*(left|center|right|justify)\b/i', $styleVal, $m)) {
                    $safeAlign = strtolower($m[1]);
                }
            }

            $safeHref = null;
            if ($tag === 'a' && $node->hasAttribute('href')) {
                $hrefVal = trim($node->getAttribute('href'));
                if (preg_match('#^(https?://|mailto:|/(?!/))#i', $hrefVal) === 1) {
                    $safeHref = $hrefVal;
                }
            }

            $attrNames = [];
            foreach ($node->attributes as $attr) {
                $attrNames[] = $attr->nodeName;
            }
            foreach ($attrNames as $attrName) {
                $node->removeAttribute($attrName);
            }

            if ($safeAlign !== null) {
                $node->setAttribute('style', "text-align: {$safeAlign};");
            }

            if ($safeHref !== null) {
                $node->setAttribute('href', $safeHref);
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }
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
        $text = preg_replace('/^\s*(?:[\*\-\•]|\d+[.)])\s+/mu', '', $text) ?? $text;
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
