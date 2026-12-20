<?php

declare(strict_types=1);

namespace AiNostra\Documents\States;

final class Expired extends DocumentState
{
    public static string $name = 'expired';

    public function isInForce(): bool
    {
        return false;
    }
}
