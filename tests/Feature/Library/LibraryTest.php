<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Document\Services\OwnerResolvers;
use RefactorCircus\Almanac\Domains\Library\Enums\CollectionKind;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;

it('reads collections, their fields and the default collection from config', function (): void {
    $library = app(Library::class);
    $manuals = $library->collection('manuals');

    expect(array_keys($library->collections()))->toBe(['manuals', 'policies', 'notes'])
        ->and($manuals->defaultLanguage())->toBe('en')
        ->and($manuals->allowedHosts)->toBe(['docs.example.com'])
        ->and(array_keys($library->fieldsOf($manuals)))->toBe(['manufacturer', 'product_line', 'type', 'topic'])
        ->and($library->collection('notes')->kind)->toBe(CollectionKind::Directory)
        ->and($library->collection('notes')->publicOnly())->toBeTrue()
        ->and($library->collection('policies')->publicOnly())->toBeFalse();
});

it('refuses an unknown collection as a validation error on the field asked', function (): void {
    expect(fn () => app(Library::class)->collection('nope', 'filters.collection'))
        ->toThrow(fn (ValidationException $exception) => expect($exception->errors())->toHaveKey('filters.collection'));
});

it('resolves owners from config and from a model', function (): void {
    config()->set('almanac.owners.author', ['resolver' => 'model', 'model' => User::class, 'key_column' => 'email']);
    user('Ada Lovelace');
    $resolvers = app(OwnerResolvers::class);

    expect($resolvers->resolve('manufacturer', 'Acme')?->label)->toBe('Acme')
        ->and($resolvers->resolve('author', 'ada-lovelace@example.com')?->label)->toBe('Ada Lovelace')
        ->and($resolvers->resolve('author', 'nobody@example.com'))->toBeNull();

    config()->set('almanac.owners.author.model', 'NotAModel');
    expect(fn () => $resolvers->resolve('author', 'x'))->toThrow(ConfigurationException::class);
});
