<?php

declare(strict_types=1);

namespace AiNostra\Documents\Types;

enum DocumentCategory: string
{
    case Identity = 'identity';
    case Travel = 'travel';
    case CivilStatus = 'civil_status';
    case Immigration = 'immigration';
    case Education = 'education';
    case Professional = 'professional';
    case Driving = 'driving';
    case Insurance = 'insurance';
    case Contracts = 'contracts';
    case Legal = 'legal';
    case TaxSocial = 'tax_social';
    case Military = 'military';
    case Medical = 'medical';
    case Other = 'other';
}
