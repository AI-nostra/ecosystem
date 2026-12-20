<?php

declare(strict_types=1);

use AiNostra\PersonDocuments\Mappers\BirthCertificateMapper;
use AiNostra\PersonDocuments\Mappers\DeathCertificateMapper;
use AiNostra\PersonDocuments\Mappers\NameChangeCertificateMapper;

return [
    /*
     * What happens when an activated document implies a life event:
     *
     * - "propose": dispatch LifeEventProposed; an operator accepts it with
     *   PersonDocuments::accept($proposal)
     * - "create": record the event at once and link the document as proof; a rule
     *   violation dispatches LifeEventRejected instead
     */
    'mode' => 'propose',

    /*
     * Document type code => mapper class. Remove a line to stop mapping that type.
     * Marriage certificates and ID cards map to events that persons v1 does not have yet.
     */
    'mappers' => [
        'birth_certificate' => BirthCertificateMapper::class,
        'name_change_certificate' => NameChangeCertificateMapper::class,
        'death_certificate' => DeathCertificateMapper::class,
    ],
];
