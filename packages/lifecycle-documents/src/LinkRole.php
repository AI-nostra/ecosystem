<?php

declare(strict_types=1);

namespace AiNostra\LifecycleDocuments;

enum LinkRole: string
{
    /** The document proves the event (a death certificate for a Death). */
    case Proof = 'proof';

    /** The document supports it without proving it alone (a hospital record). */
    case Supporting = 'supporting';

    /** The event was recorded from this document (data entry source). */
    case Source = 'source';
}
