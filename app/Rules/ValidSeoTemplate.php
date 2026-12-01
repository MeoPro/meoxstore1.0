<?php

namespace App\Rules;

use App\Services\SeoTemplateRenderer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidSeoTemplate implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        preg_match_all('/\{([^{}]*)\}/', $value, $matches);
        $unknownPlaceholders = array_diff($matches[1], array_keys(SeoTemplateRenderer::PLACEHOLDERS));
        $unmatchedBraces = preg_replace('/\{[^{}]*\}/', '', $value);

        if (
            $unknownPlaceholders !== []
            || str_contains((string) $unmatchedBraces, '{')
            || str_contains((string) $unmatchedBraces, '}')
        ) {
            $fail('The SEO template contains an unknown or malformed placeholder.');
        }
    }
}
