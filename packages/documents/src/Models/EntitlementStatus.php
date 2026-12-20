<?php

declare(strict_types=1);

namespace AiNostra\Documents\Models;

enum EntitlementStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Revoked = 'revoked';
    case Expired = 'expired';
}
