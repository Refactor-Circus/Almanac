<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Eval\Support\TrecFormat;

it('reads topics and qrels', function (): void {
    expect(TrecFormat::topics("# topics\nq1\tdoor closer install\nq2\tpanic bar\n"))->toBe(['q1' => 'door closer install', 'q2' => 'panic bar'])
        ->and(TrecFormat::qrels("q1 0 install-guide 3\nq1 0 brochure 0\nq2 0 panic 9\n"))->toBe(['q1' => ['install-guide' => 3, 'brochure' => 0], 'q2' => ['panic' => 3]]);
});

it('round-trips a run file by rank', function (): void {
    $run = ['q1' => [['target' => 'a', 'score' => 2.5], ['target' => 'b', 'score' => 1.25]], 'q2' => [['target' => 'c', 'score' => 1.0]]];
    $file = TrecFormat::writeRun($run, 'hybrid run');

    expect($file)->toBe("q1 Q0 a 1 2.5 hybrid_run\nq1 Q0 b 2 1.25 hybrid_run\nq2 Q0 c 1 1 hybrid_run\n")
        ->and(TrecFormat::run($file))->toBe($run);
});

it('refuses malformed lines with the line number', function (): void {
    expect(fn () => TrecFormat::qrels("q1 0 a\n"))->toThrow(InvalidArgumentException::class, 'Line 1');
});
