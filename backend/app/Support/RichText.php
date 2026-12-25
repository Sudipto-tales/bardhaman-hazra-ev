<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

/**
 * Server-side cleaner for article bodies written in the admin editor (18h §5): Blog, News, Careers.
 * Keeps only the markup the website's .prose styles know (site.css / blog-single.css) and drops the rest:
 * disallowed tags are unwrapped (text kept); script/style/iframe/object are removed with their content;
 * attributes are allow-listed; links must be http(s)/mailto/tel/relative; every h2 gets a unique id
 * (article.js builds the "On this page" menu from them).
 */
class RichText
{
    /** tag => allowed attributes */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [],
        'h2' => ['id'], 'h3' => ['id'],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'figure' => ['class'], 'figcaption' => [],
        'div' => ['class'],          // only class="fact" (callout box) survives, see CLASSES
    ];

    /** tag => classes allowed on it */
    private const CLASSES = ['div' => ['fact'], 'figure' => ['wide', 'left', 'right']];

    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'noscript', 'template', 'svg', 'math', 'head', 'title', 'meta', 'link'];

    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__rt">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__rt') ?? $doc->documentElement;
        self::walk($root);
        self::headingIds($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        $out = trim(preg_replace('/(<p>\s*(&nbsp;|\x{00A0})?\s*<\/p>\s*)+$/u', '', $out));   // trailing empty paragraphs

        return $out === '' ? null : $out;
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }
            self::walk($child);
            if (! array_key_exists($tag, self::ALLOWED)) {
                // unwrap: keep the children, lose the tag (span, font, section, h1/h4… → their text)
                $replacement = in_array($tag, ['h1', 'h4', 'h5', 'h6'], true) ? $child->ownerDocument->createElement('h3') : null;
                $target = $replacement ?? $child->ownerDocument->createDocumentFragment();
                while ($child->firstChild) {
                    $target->appendChild($child->firstChild);
                }
                $node->replaceChild($target, $child);

                continue;
            }
            self::attributes($child, $tag);
            if ($tag === 'div' && ! $child->hasAttribute('class')) {
                // plain div (from pasting) → paragraph
                $p = $child->ownerDocument->createElement('p');
                while ($child->firstChild) {
                    $p->appendChild($child->firstChild);
                }
                $node->replaceChild($p, $child);
            }
        }
    }

    private static function attributes(DOMElement $el, string $tag): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            if (! in_array($name, self::ALLOWED[$tag], true)) {
                $el->removeAttribute($attr->name);
            }
        }
        if ($el->hasAttribute('class')) {
            $keep = array_intersect(preg_split('/\s+/', $el->getAttribute('class')), self::CLASSES[$tag] ?? []);
            $keep ? $el->setAttribute('class', implode(' ', $keep)) : $el->removeAttribute('class');
        }
        foreach (['href', 'src'] as $urlAttr) {
            if ($el->hasAttribute($urlAttr) && ! self::safeUrl($el->getAttribute($urlAttr), $urlAttr === 'src')) {
                $el->removeAttribute($urlAttr);
            }
        }
        if ($tag === 'img' && ! $el->hasAttribute('src')) {
            $el->parentNode?->removeChild($el);

            return;
        }
        if ($tag === 'img') {
            $el->setAttribute('loading', 'lazy');
            if (! $el->hasAttribute('alt')) {
                $el->setAttribute('alt', '');
            }
        }
        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener');
        } elseif ($tag === 'a') {
            $el->removeAttribute('target');
            $el->removeAttribute('rel');
        }
        if (in_array($tag, ['h2', 'h3'], true) && $el->hasAttribute('id')) {
            $el->setAttribute('id', Str::slug($el->getAttribute('id')) ?: 'section');
        }
    }

    private static function safeUrl(string $url, bool $image): bool
    {
        $url = trim(html_entity_decode($url));
        if ($url === '') {
            return false;
        }
        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            $scheme = strtolower(strstr($url, ':', true));

            return $image ? in_array($scheme, ['http', 'https'], true) : in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
        }

        return ! str_starts_with($url, '//') || $image;   // relative, /path, #anchor, ?q; protocol-relative only for images
    }

    /** Unique slug ids on h2 (existing ones kept). */
    private static function headingIds(DOMElement $root): void
    {
        $seen = [];
        foreach ($root->getElementsByTagName('h2') as $h) {
            $id = $h->getAttribute('id') ?: (Str::slug($h->textContent) ?: 'section');
            $base = $id;
            for ($i = 2; isset($seen[$id]); $i++) {
                $id = "$base-$i";
            }
            $seen[$id] = true;
            $h->setAttribute('id', $id);
        }
    }
}
