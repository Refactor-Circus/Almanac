<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Support;

/**
 * BCP 47 primary tags to Elasticsearch's built-in language analyzers (AC 38).
 * An unknown tag falls back to `standard`.
 */
final class LanguageAnalyzers
{
    private const array ANALYZERS = [
        'ar' => 'arabic', 'hy' => 'armenian', 'eu' => 'basque', 'bn' => 'bengali', 'pt-br' => 'brazilian',
        'bg' => 'bulgarian', 'ca' => 'catalan', 'cs' => 'czech', 'da' => 'danish', 'nl' => 'dutch',
        'en' => 'english', 'et' => 'estonian', 'fi' => 'finnish', 'fr' => 'french', 'gl' => 'galician',
        'de' => 'german', 'el' => 'greek', 'hi' => 'hindi', 'hu' => 'hungarian', 'id' => 'indonesian',
        'ga' => 'irish', 'it' => 'italian', 'lv' => 'latvian', 'lt' => 'lithuanian', 'no' => 'norwegian',
        'nb' => 'norwegian', 'fa' => 'persian', 'pt' => 'portuguese', 'ro' => 'romanian', 'ru' => 'russian',
        'sr' => 'serbian', 'ckb' => 'sorani', 'es' => 'spanish', 'sv' => 'swedish', 'tr' => 'turkish', 'th' => 'thai',
    ];

    public static function for(string $language): string
    {
        $language = strtolower($language);

        return self::ANALYZERS[$language] ?? self::ANALYZERS[explode('-', $language)[0]] ?? 'standard';
    }
}
