<?php

namespace App\Support;

/**
 * Allow-list serializer for rich-editor articles. Only the tags and attributes
 * named here are ever written out; everything else is unwrapped or dropped.
 */
class ArticleHtml
{
    private const TAGS = ['p', 'br', 'hr', 'h2', 'h3', 'h4', 'strong', 'em', 'u', 's', 'sup', 'sub', 'code', 'pre', 'blockquote', 'ul', 'ol', 'li', 'a', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td'];

    private const ALIASES = ['h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'b' => 'strong', 'i' => 'em', 'strike' => 's', 'del' => 's', 'div' => 'p'];

    private const DISCARD = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'template', 'noscript', 'svg', 'math', 'video', 'audio', 'img', 'picture', 'source', 'link', 'meta', 'base', 'title'];

    private const VOID = ['br', 'hr'];

    private const BLOCKS = ['p', 'hr', 'h2', 'h3', 'h4', 'pre', 'blockquote', 'ul', 'ol', 'li', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td'];

    public static function sanitize(string $html): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $body = $dom->getElementsByTagName('body')->item(0);

        return $body ? trim(self::children($body)) : '';
    }

    public static function text(string $html): string
    {
        $text = html_entity_decode(strip_tags(self::sanitize($html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? '');
    }

    private static function children(\DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMText) {
                $out .= self::escape($child->data);
            } elseif ($child instanceof \DOMElement) {
                $out .= self::element($child);
            }
        }

        return $out;
    }

    private static function element(\DOMElement $el): string
    {
        $tag = strtolower($el->nodeName);
        if (in_array($tag, self::DISCARD, true)) {
            return '';
        }
        $tag = self::ALIASES[$tag] ?? $tag;
        if (! in_array($tag, self::TAGS, true)) {
            return self::children($el);
        }
        $attributes = '';
        if ($tag === 'a') {
            $href = trim($el->getAttribute('href'));
            if (self::safeUrl($href)) {
                $attributes .= ' href="'.self::escape($href).'"';
            }
            $attributes .= ' rel="nofollow ugc noopener noreferrer"';
        }
        if (in_array($tag, ['td', 'th'], true)) {
            foreach (['colspan', 'rowspan'] as $name) {
                if (preg_match('/^[1-9][0-9]?$/D', $el->getAttribute($name))) {
                    $attributes .= ' '.$name.'="'.$el->getAttribute($name).'"';
                }
            }
        }
        // The only inline styles kept are the editor's alignment and underline.
        $style = $el->getAttribute('style');
        if (preg_match('/(?:^|;)\s*text-align\s*:\s*(left|center|right|justify)\s*(?:;|$)/i', $style, $m)) {
            $attributes .= ' style="text-align: '.strtolower($m[1]).';"';
        }
        $underline = preg_match('/(?:^|;)\s*text-decoration\s*:\s*underline\s*(?:;|$)/i', $style) === 1;
        if (in_array($tag, self::VOID, true)) {
            return '<'.$tag.$attributes.'>'.($tag === 'hr' ? "\n" : '');
        }
        $inner = self::children($el);
        if ($underline) {
            $inner = '<u>'.$inner.'</u>';
        }

        return '<'.$tag.$attributes.'>'.$inner.'</'.$tag.'>'.(in_array($tag, self::BLOCKS, true) ? "\n" : '');
    }

    private static function safeUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7F\\\\]/', $url)) {
            return false;
        }

        return preg_match('~^(?:https?://|mailto:|tel:|#|/(?!/))~i', $url) === 1;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
