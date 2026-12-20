<?php

declare(strict_types=1);

namespace AiNostra\Documents\Types;

enum Sensitivity: string
{
    /** Ordinary personal data. */
    case Normal = 'normal';

    /** Data whose leak causes harm, e.g. a criminal record. Files are encrypted at rest. */
    case Sensitive = 'sensitive';

    /** Special-category data (GDPR art. 9), e.g. health. Files are encrypted at rest. */
    case Special = 'special';

    public function requiresEncryption(): bool
    {
        return $this !== self::Normal;
    }
}
