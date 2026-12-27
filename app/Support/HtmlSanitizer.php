<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allowlist HTML sanitiser for rich text fields (built on PHP's DOM extension, no package).
 *
 * Anything not listed is removed: unknown tags are unwrapped (their text stays), script/style
 * and friends are dropped with their content, every attribute goes except a safe `href` on links.
 * The result is re-serialised from the parsed tree, so it never echoes the input's own markup.
 */
final class HtmlSanitizer
{
    private const ALLOWED = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'a', 'h2', 'h3', 'h4', 'blockquote'];

    private const DROPPED_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'form', 'textarea', 'select', 'head', 'title', 'meta', 'link', 'base'];

    private const SAFE_HREF = '/^(\/(?!\/)|#|https?:\/\/|mailto:|tel:)/i';

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="sanitize-root">'.$html.'</div></body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('sanitize-root') ?? $dom->getElementsByTagName('div')->item(0);

        if (! $root instanceof DOMElement) {
            return '';
        }

        self::walk($root);

        $out = '';

        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    private static function walk(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof DOMElement) {
                $tag = strtolower($node->tagName);

                if (in_array($tag, self::DROPPED_WITH_CONTENT, true)) {
                    $parent->removeChild($node);

                    continue;
                }

                self::walk($node);

                if (! in_array($tag, self::ALLOWED, true)) {
                    while ($node->firstChild) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);

                    continue;
                }

                self::cleanAttributes($node, $tag);
            } elseif ($node->nodeType !== XML_TEXT_NODE) {
                // Comments, processing instructions, CDATA.
                $parent->removeChild($node);
            }
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $href = $tag === 'a' ? trim(preg_replace('/[\x00-\x20]+/', '', $el->getAttribute('href')) ?? '') : '';

        foreach (iterator_to_array($el->attributes) as $attr) {
            $el->removeAttributeNode($attr);
        }

        if ($tag === 'a' && $href !== '' && preg_match(self::SAFE_HREF, $href)) {
            $el->setAttribute('href', $href);
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }
}
