<?php

declare(strict_types=1);

namespace AiNostra\Documents\States;

final class Revoked extends DocumentState
{
    public static string $name = 'revoked';

    public function isInForce(): bool
    {
        return false;
    }

    public function isFinal(): bool
    {
        return true;
    }
}
