<?php

declare(strict_types=1);

namespace AiNostra\Documents\States;

final class Active extends DocumentState
{
    public static string $name = 'active';

    public function isInForce(): bool
    {
        return true;
    }
}
