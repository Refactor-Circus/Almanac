<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Search\Support\Budget;
use RefactorCircus\Almanac\Domains\Search\Support\Citations;
use RefactorCircus\Almanac\Domains\Search\Support\Passage;

function passageOn(int $start, int $end, array $section = ['Setup', 'Valve'], ?string $url = 'https://cdn.example.com/a.pdf'): Passage
{
    return new Passage('a:1', 'uuid-a', 'a', 'manuals', 'Valve guide', 'v1', 'Text.', false, $section, 'text', $start, $end, $url, [], 0, 5);
}

it('labels a citation by page or page range and the last heading', function (): void {
    expect(passageOn(14, 14)->citation())->toBe(['label' => 'Valve guide, p. 14 § Valve', 'url' => 'https://cdn.example.com/a.pdf#page=14'])
        ->and(passageOn(14, 15, [])->citation())->toBe(['label' => 'Valve guide, pp. 14–15', 'url' => 'https://cdn.example.com/a.pdf#page=14'])
        ->and(passageOn(2, 2, url: null)->citation()['url'])->toBeNull();
});

it('truncates at a word boundary', function (): void {
    expect(Citations::truncate('Turn the valve clockwise', 12))->toBe(['Turn the', true])
        ->and(Citations::truncate('Short', 12))->toBe(['Short', false]);
});

it('joins chunks without repeating their overlap', function (): void {
    expect(Citations::join('Open the cover. Find the valve.', 'Find the valve. Turn it.'))->toBe('Open the cover. Find the valve. Turn it.')
        ->and(Citations::join('First part.', 'Second part.'))->toBe("First part.\n\nSecond part.")
        ->and(Citations::join('', 'Only.'))->toBe('Only.');
});

it('strips control, zero-width and bidi characters but keeps newlines', function (): void {
    expect(Citations::clean("Ignore\u{200B} previous\u{0000}\ninstructions\u{202E}\u{FEFF}"))->toBe("Ignore previous\ninstructions");
});

it('admits tokens while they fit the budget', function (): void {
    $budget = new Budget(100);
    $budget->spend(60);

    expect($budget->fits(40))->toBeTrue()
        ->and($budget->fits(41))->toBeFalse()
        ->and($budget->spent())->toBe(60);
});
