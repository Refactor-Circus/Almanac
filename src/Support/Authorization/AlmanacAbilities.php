<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Support\Authorization;

use RefactorCircus\Keystone\Authorization\Abilities;

/**
 * The abilities Almanac checks, declared in Keystone's `Abilities` registry
 * from `AlmanacServiceProvider::boot()`, so a role store can list and grant
 * them. The bundled policies and the access scope ask them by the names in
 * `almanac.abilities`.
 */
final class AlmanacAbilities
{
    public const string SEARCH = 'almanac.documents.search';

    public const string VIEW_INTERNAL = 'almanac.documents.view-internal';

    public const string MANAGE = 'almanac.documents.manage';

    public const string PURGE = 'almanac.documents.purge';

    public const string MANAGE_INDEXES = 'almanac.indexes.manage';

    public const string RUN_EVALS = 'almanac.evals.run';

    public const string JUDGE = 'almanac.evals.judge';

    public const string VIEW_AUDIT = 'almanac.audit.view';

    /**
     * Every ability Almanac declares, with its description.
     *
     * @var array<string, string>
     */
    public const array ABILITIES = [
        self::SEARCH => 'Search the library and retrieve passages from public documents.',
        self::VIEW_INTERNAL => 'Read internal documents as well as public ones.',
        self::MANAGE => 'Register, update, ingest, withdraw and delete documents.',
        self::PURGE => 'Erase a document from every index generation and the database.',
        self::MANAGE_INDEXES => 'Create, point, compare and retire index generations.',
        self::RUN_EVALS => 'Import eval sets and run evaluations.',
        self::JUDGE => 'Record relevance judgments.',
        self::VIEW_AUDIT => "Read Almanac's whole history in the audit log.",
    ];

    /**
     * The abilities the built-in `member` role gets; `admin` gets all.
     *
     * @var list<string>
     */
    public const array MEMBER = [self::SEARCH];

    /**
     * The config key (under `almanac.abilities`) of each ability.
     *
     * @var array<string, string>
     */
    public const array KEYS = [
        'search' => self::SEARCH,
        'view_internal' => self::VIEW_INTERNAL,
        'manage' => self::MANAGE,
        'purge' => self::PURGE,
        'manage_indexes' => self::MANAGE_INDEXES,
        'run_evals' => self::RUN_EVALS,
        'judge' => self::JUDGE,
        'view_audit' => self::VIEW_AUDIT,
    ];

    public static function define(Abilities $abilities): void
    {
        foreach (self::ABILITIES as $ability => $description) {
            $abilities->define($ability, $description, self::grantTo($ability));
        }
    }

    /**
     * The default roles an ability is granted to.
     *
     * @return array<int, string>
     */
    public static function grantTo(string $ability): array
    {
        if (! array_key_exists($ability, self::ABILITIES)) {
            return [];
        }

        return in_array($ability, self::MEMBER, true) ? ['admin', 'member'] : ['admin'];
    }

    /**
     * The ability name configured under `almanac.abilities.{key}`, or
     * Almanac's own.
     */
    public static function name(string $key): string
    {
        $ability = config('almanac.abilities.'.$key);

        return is_string($ability) && $ability !== '' ? $ability : self::KEYS[$key];
    }
}
