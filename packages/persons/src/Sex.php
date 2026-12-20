<?php

declare(strict_types=1);

namespace AiNostra\Persons;

/**
 * Sex at birth, coded per ISO/IEC 5218. Legal sex changes will come later as a life event.
 */
enum Sex: int
{
    case NotKnown = 0;
    case Male = 1;
    case Female = 2;
    case NotApplicable = 9;
}
