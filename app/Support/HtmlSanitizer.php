<?php

namespace App\Support;

/**
 * Minimal allow-list HTML sanitizer for instructor-authored lesson content shown in the mobile WebView.
 */
class HtmlSanitizer
{
    private const TAGS = ['p','br','b','strong','i','em','u','ul','ol','li','h1','h2','h3','h4','h5','h6','blockquote','table','thead','tbody','tr','th','td','a','img','span','div','hr','pre','code','sub','sup'];
    private const ATTRS = ['href','src','alt','title','colspan','rowspan'];

    public static function clean(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $dom->getElementById('root');
        if (!$root) {
            return e(strip_tags($html));
        }
        self::walk($root);
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }
        return $out;
    }

    private static function walk(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);
                if (!in_array($tag, self::TAGS, true)) {
                    // drop dangerous containers entirely, unwrap the rest
                    if (in_array($tag, ['script','style','iframe','object','embed','form','link','meta','svg','math'], true)) {
                        $node->removeChild($child);
                        continue;
                    }
                    self::walk($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                foreach (iterator_to_array($child->attributes) as $attr) {
                    $name = strtolower($attr->name);
                    $val  = trim(preg_replace('/[\x00-\x20]+/', '', $attr->value));
                    $bad  = !in_array($name, self::ATTRS, true)
                        || (in_array($name, ['href','src'], true) && !preg_match('#^(https?:|/|mailto:)#i', $val));
                    if ($bad) {
                        $child->removeAttribute($attr->name);
                    }
                }
                if ($tag === 'a') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                    $child->setAttribute('target', '_blank');
                }
                self::walk($child);
            }
        }
    }
}
