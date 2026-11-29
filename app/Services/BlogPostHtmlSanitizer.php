<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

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
}
