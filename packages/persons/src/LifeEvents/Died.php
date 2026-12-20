<?php

declare(strict_types=1);

namespace AiNostra\Persons\LifeEvents;

use AiNostra\Lifecycle\Contracts\EndsLifecycle;
use AiNostra\Lifecycle\Event;
use AiNostra\PartialDate\PartialDate;
use AiNostra\Persons\Place;

final class Died extends Event implements EndsLifecycle
{
    public function __construct(
        public readonly ?Place $place = null,
        ?PartialDate $occurredOn = null,
    ) {
        parent::__construct($occurredOn);
    }

    public static function type(): string
    {
        return 'person.died';
    }
}
