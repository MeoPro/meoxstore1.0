<?php

namespace App\Services;

use Illuminate\Support\Str;

class BlogPostMarkdownRenderer
{
    public function render(string $body): string
    {
        $markerPrefix = 'BLOGFORMAT'.Str::random(24).'TOKEN';
        $fontSizeMarkers = [];
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $body));
        $listMarkers = [];
        $renderedLines = [];
        $activeListStyle = null;
        $previousListStyle = null;
        $previousListTag = null;
        $codeFenceCharacter = null;
        $codeFenceLength = 0;
        $listSeparator = "{$markerPrefix}LISTSEPARATOR";

        foreach ($lines as $line) {
            if (preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $fenceMatch) === 1) {
                $fence = $fenceMatch[1];

                if ($codeFenceCharacter === null) {
                    $codeFenceCharacter = $fence[0];
                    $codeFenceLength = strlen($fence);
                } elseif ($fence[0] === $codeFenceCharacter && strlen($fence) >= $codeFenceLength) {
                    $codeFenceCharacter = null;
                    $codeFenceLength = 0;
                }

                $activeListStyle = null;
                $previousListStyle = null;
                $previousListTag = null;
                $renderedLines[] = $line;

                continue;
            }

            if ($codeFenceCharacter !== null) {
                $renderedLines[] = $line;

                continue;
            }

            $line = preg_replace_callback(
                '/\{size:(12|14|16|18|20|24|28|32|36|48)\}(.*?)\{\/size\}/',
                function (array $matches) use (&$fontSizeMarkers, $markerPrefix): string {
                    $index = intdiv(count($fontSizeMarkers), 2);
                    $openingMarker = "{$markerPrefix}FONTOPEN{$index}TOKEN";
                    $closingMarker = "{$markerPrefix}FONTCLOSE{$index}TOKEN";
                    $fontSizeMarkers[$openingMarker] = '<span style="font-size: '.$matches[1].'px">';
                    $fontSizeMarkers[$closingMarker] = '</span>';

                    return $openingMarker.$matches[2].$closingMarker;
                },
                $line,
            );

            $listStyle = null;
            $listTag = null;

            if (preg_match('/^([A-Za-z]+)\.\s+(.*)$/', $line, $alphaListMatch) === 1) {
                $listStyle = ctype_lower($alphaListMatch[1]) ? 'lower-alpha' : 'upper-alpha';
                $listTag = 'ol';
                $lineContent = $alphaListMatch[2];
            } elseif (preg_match('/^([-*+])\s+(.*)$/', $line, $bulletListMatch) === 1) {
                $listStyle = match ($bulletListMatch[1]) {
                    '+' => 'circle',
                    '*' => 'square',
                    default => 'disc',
                };
                $listTag = 'ul';
                $lineContent = $bulletListMatch[2];
            } elseif (preg_match('/^\d+\.\s+/', $line) === 1) {
                $listStyle = 'decimal';
                $listTag = 'ol';
            }

            if ($listStyle === null) {
                $activeListStyle = null;
                $renderedLines[] = $line;

                if (trim($line) !== '') {
                    $previousListStyle = null;
                    $previousListTag = null;
                }

                continue;
            }

            if ($previousListStyle !== null
                && $previousListStyle !== $listStyle
                && $previousListTag === $listTag) {
                $renderedLines[] = '';
                $renderedLines[] = $listSeparator;
                $renderedLines[] = '';
            }

            if (isset($lineContent)) {
                $marker = '';

                if ($activeListStyle !== $listStyle) {
                    $marker = "{$markerPrefix}LIST".count($listMarkers).'TOKEN';
                    $listMarkers[$marker] = [
                        'tag' => $listTag,
                        'style' => $listStyle,
                    ];
                }

                $line = ($listTag === 'ol' ? '1. ' : '- ').$marker.$lineContent;
                unset($lineContent);
            }

            $renderedLines[] = $line;
            $activeListStyle = $listStyle;
            $previousListStyle = $listStyle;
            $previousListTag = $listTag;
        }

        $html = Str::markdown(implode("\n", $renderedLines), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        foreach ($listMarkers as $marker => $list) {
            $tag = $list['tag'];
            $listStyle = $list['style'];
            $openingTag = '<'.$tag.' style="list-style-type: '.$listStyle.'">';
            $html = preg_replace(
                '/<'.$tag.'>\s*<li>(\s*<p>)?'.preg_quote($marker, '/').'/',
                $openingTag.'<li>$1',
                $html,
                1,
            );
            $html = str_replace($marker, '', $html);
        }

        $html = str_replace('<p>'.$listSeparator.'</p>', '', $html);
        $html = str_replace(array_keys($fontSizeMarkers), array_values($fontSizeMarkers), $html);

        return preg_replace_callback(
            '/<a href="([^"]+)"([^>]*)>/',
            function (array $matches): string {
                $attributes = preg_replace('/\s+(?:title|style)="[^"]*"/', '', $matches[2]);
                $attributes = trim($attributes);
                $attributes = $attributes === '' ? '' : ' '.$attributes;

                return '<a href="'.$matches[1].'" style="color: #0d6efd" title="'.$matches[1].'"'.$attributes.'>';
            },
            $html,
        );
    }
}
