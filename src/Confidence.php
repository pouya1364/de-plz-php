<?php

declare(strict_types=1);

namespace Pouya1364\DePlz;

enum Confidence: string
{
    /** Every PLZ in the range belongs to the state. */
    case Exact = 'exact';

    /** Most PLZs in the range belong to the state, with known exceptions. */
    case Majority = 'majority';
}
