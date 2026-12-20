<?php

declare(strict_types=1);

namespace AiNostra\Persons\LifeEvents;

use AiNostra\Lifecycle\Contracts\GuardsHistory;
use AiNostra\Lifecycle\Event;
use AiNostra\Lifecycle\Exceptions\LifecycleViolation;
use AiNostra\Lifecycle\History;
use AiNostra\PartialDate\PartialDate;
use AiNostra\Persons\NameChangeReason;
use AiNostra\Persons\PersonName;

final class NameChanged extends Event implements GuardsHistory
{
    public function __construct(
        public readonly PersonName $name,
        public readonly NameChangeReason $reason = NameChangeReason::Other,
        ?PartialDate $occurredOn = null,
    ) {
        parent::__construct($occurredOn);
    }

    public static function type(): string
    {
        return 'person.name_changed';
    }

    public function guard(History $before): void
    {
        $current = $before->latest(self::class)->name ?? $before->latest(Born::class)?->name;

        if ($current !== null && $current->equals($this->name)) {
            throw LifecycleViolation::custom('same_name', sprintf('The person is already called %s.', $this->name->full()));
        }
    }
}
