<?php

declare(strict_types=1);

namespace AiNostra\Persons;

enum NameChangeReason: string
{
    case Marriage = 'marriage';
    case Divorce = 'divorce';
    case Legal = 'legal';
    case Other = 'other';
}
