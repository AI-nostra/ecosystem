<?php

declare(strict_types=1);

namespace AiNostra\Documents\States;

final class Cancelled extends DocumentState
{
    public static string $name = 'cancelled';

    public function isInForce(): bool
    {
        return false;
    }

    public function isFinal(): bool
    {
        return true;
    }
}
