<?php

namespace App\Support;

use RuntimeException;

final class BobuxTerminology
{
    public static function replaceRobuxWithBobux(string $text): string
    {
        $convertedText = preg_replace(
            '/(?<![\p{L}\p{N}_])robux(?![\p{L}\p{N}_])/iu',
            'Bobux',
            $text,
        );

        if ($convertedText === null) {
            throw new RuntimeException('Unable to convert Robux terminology.');
        }

        return $convertedText;
    }
}
