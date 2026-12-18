<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Enums;

/**
 * Who graded a judgment. `model` judgments stay out of the alias gate
 * unless `eval.gate_on_model_judgments` is on (AC 74).
 */
enum JudgmentSource: string
{
    case Human = 'human';
    case Imported = 'imported';
    case Model = 'model';
}
