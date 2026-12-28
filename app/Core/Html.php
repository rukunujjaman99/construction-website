<?php
namespace App\Core;

/** Allow-list cleaner so editors cannot store scripts in content. */
final class Html
{
    private const TAGS = ['p','h2','h3','h4','ul','ol','li','a','strong','b','em','i','u','br','hr','table','thead','tbody','tr','th','td','img','div','span','blockquote','details','summary','figure','figcaption','small'];
    private const ATTRS = ['a' => ['href','target','rel'], 'img' => ['src','alt','width','height'], '*' => ['class','id']];

    public static function clean(string $html): string
    {
        if (trim($html) === '') return '';
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $doc->getElementsByTagName('div')->item(0);
        if (!$root) return '';
        self::walk($root);
        $out = '';
        foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
        return trim($out);
    }
    private static function walk(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $c) {
            if ($c instanceof \DOMText) continue;
            if (!$c instanceof \DOMElement) { $node->removeChild($c); continue; }
            $tag = strtolower($c->tagName);
            if (in_array($tag, ['script','style','iframe','object','embed','template','svg','math'], true)) { $node->removeChild($c); continue; }
            self::walk($c);
            if (!in_array($tag, self::TAGS, true)) {
                while ($c->firstChild) $node->insertBefore($c->firstChild, $c);
                $node->removeChild($c);
                continue;
            }
            foreach (iterator_to_array($c->attributes) as $a) {
                $name = strtolower($a->name);
                $ok = in_array($name, self::ATTRS['*'], true) || in_array($name, self::ATTRS[$tag] ?? [], true);
                if ($ok && in_array($name, ['href','src'], true)) {
                    $v = preg_replace('/[\x00-\x20]+/', '', $a->value);
                    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $v) && !preg_match('#^(https?|mailto|tel):#i', $v)) $ok = false;
                }
                if (!$ok) $c->removeAttribute($a->name);
            }
            if ($tag === 'a' && $c->getAttribute('target') === '_blank') $c->setAttribute('rel', 'noopener');
        }
    }
}
