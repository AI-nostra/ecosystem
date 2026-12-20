<?php

declare(strict_types=1);

namespace AiNostra\Persons\LifeEvents;

use AiNostra\Lifecycle\Contracts\StartsLifecycle;
use AiNostra\Lifecycle\Event;
use AiNostra\PartialDate\PartialDate;
use AiNostra\Persons\PersonName;
use AiNostra\Persons\Place;
use AiNostra\Persons\Sex;

/**
 * Registers the person. occurredOn is the birth date (partial allowed, or null if unknown);
 * the record's recorded_at is when the system learned it.
 */
final class Born extends Event implements StartsLifecycle
{
    /**
     * @param  list<string>  $parents  keys of the parents' person records, when registered
     */
    public function __construct(
        public readonly PersonName $name,
        public readonly Sex $sex = Sex::NotKnown,
        public readonly ?Place $place = null,
        public readonly array $parents = [],
        ?PartialDate $occurredOn = null,
    ) {
        parent::__construct($occurredOn);
    }

    public static function type(): string
    {
        return 'person.born';
    }
}
