<?php

declare(strict_types=1);

namespace AiNostra\Documents\States;

final class Draft extends DocumentState
{
    public static string $name = 'draft';

    public function isInForce(): bool
    {
        return false;
    }
}
