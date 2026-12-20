<?php

declare(strict_types=1);

namespace AiNostra\Documents\States;

final class Replaced extends DocumentState
{
    public static string $name = 'replaced';

    public function isInForce(): bool
    {
        return false;
    }

    public function isFinal(): bool
    {
        return true;
    }
}
