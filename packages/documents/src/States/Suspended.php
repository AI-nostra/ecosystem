<?php

declare(strict_types=1);

namespace AiNostra\Documents\States;

final class Suspended extends DocumentState
{
    public static string $name = 'suspended';

    public function isInForce(): bool
    {
        return false;
    }
}
