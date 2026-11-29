<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use HTMLPurifier;
use HTMLPurifier_Config;
use RuntimeException;

class BlogPostHtmlSanitizer
{
    private HTMLPurifier $purifier;

    public function __construct(private BlogPostMarkdownRenderer $markdownRenderer)
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set(
            'HTML.Allowed',
            'p[class|style],br,h1[class|style],h2[class|style],h3[class|style],h4[class|style],h5[class|style],h6[class|style],'.
            'strong,b,em,i,u,s,del,ol[class|style],ul[class|style],li[data-list|class|style],'.
            'blockquote[class|style],a[href|title],img[src|alt|width|height|class|style],'.
            'span[class|style],pre,code',
        );
        $config->set('CSS.AllowedProperties', array_fill_keys([
            'font-size',
            'text-align',
            'list-style-type',
        ], true));
        $config->set('Attr.AllowedClasses', array_fill_keys([
            'ql-align-center',
            'ql-align-right',
            'ql-align-justify',
            'ql-ui',
            ...array_map(fn (int $level): string => 'ql-indent-'.$level, range(1, 8)),
        ], true));
        $config->set('URI.AllowedSchemes', [
            'http' => true,
            'https' => true,
        ]);
        $config->getHTMLDefinition(true)->addAttribute(
            'li',
            'data-list',
            'Enum#ordered,bullet,alpha,checked,unchecked',
        );

        $this->purifier = new HTMLPurifier($config);
    }

    public function sanitize(string $html): string
    {
        return str_replace(["\r\n", "\r"], "\n", $this->purifier->purify($html));
    }

    public function forEditor(string $content): string
    {
        if (preg_match('/^\s*<(?:p|h[1-6]|ul|ol|blockquote|pre|div|img|hr)\b/i', $content) === 1) {
            return $this->sanitize($content);
        }

        return $this->sanitize($this->markdownRenderer->render($content));
    }

    public function forDisplay(string $content): string
    {
        $html = $this->forEditor($content);
        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorSetting = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><div id="blog-content-root">'.$html.'</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }

        if (! $loaded) {
            throw new RuntimeException('Unable to parse sanitized blog article HTML.');
        }

        $root = $document->getElementById('blog-content-root');

        if (! $root instanceof \DOMElement) {
            throw new RuntimeException('Unable to locate sanitized blog article content.');
        }

        $textNodes = (new DOMXPath($document))->query(
            './/text()[not(ancestor::a) and not(ancestor::code) and not(ancestor::pre)]',
            $root,
        );

        if ($textNodes === false) {
            throw new RuntimeException('Unable to inspect sanitized blog article text.');
        }

        foreach ($textNodes as $textNode) {
            $text = $textNode->nodeValue;
            preg_match_all('~https?://[^\s<>\x22\x27]+~iu', $text, $matches, PREG_OFFSET_CAPTURE);

            if ($matches[0] === []) {
                continue;
            }

            $fragment = $document->createDocumentFragment();
            $cursor = 0;
            $hasLinks = false;

            foreach ($matches[0] as [$candidate, $offset]) {
                $url = rtrim($candidate, '.,!?;:');
                $urlParts = parse_url($url);

                if (
                    $url === ''
                    || ! is_array($urlParts)
                    || ! isset($urlParts['host'])
                    || ! in_array(strtolower($urlParts['scheme'] ?? ''), ['http', 'https'], true)
                ) {
                    continue;
                }

                $fragment->appendChild($document->createTextNode(substr($text, $cursor, $offset - $cursor)));

                $link = $document->createElement('a');
                $link->setAttribute('href', $url);
                $link->appendChild($document->createTextNode($url));
                $fragment->appendChild($link);

                $punctuation = substr($candidate, strlen($url));

                if ($punctuation !== '') {
                    $fragment->appendChild($document->createTextNode($punctuation));
                }

                $cursor = $offset + strlen($candidate);
                $hasLinks = true;
            }

            if (! $hasLinks) {
                continue;
            }

            $fragment->appendChild($document->createTextNode(substr($text, $cursor)));
            $textNode->parentNode->replaceChild($fragment, $textNode);
        }

        $result = '';

        foreach ($root->childNodes as $childNode) {
            $result .= $document->saveHTML($childNode);
        }

        return $result;
    }
}
