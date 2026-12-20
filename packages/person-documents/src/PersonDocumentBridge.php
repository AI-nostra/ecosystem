<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments;

use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Contracts\LifecycleEvent;
use AiNostra\Lifecycle\Exceptions\LifecycleViolation;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\LifecycleDocuments\EventDocumentLinker;
use AiNostra\LifecycleDocuments\LinkRole;
use AiNostra\PersonDocuments\Contracts\DocumentEventMapper;
use AiNostra\PersonDocuments\Events\LifeEventProposed;
use AiNostra\PersonDocuments\Events\LifeEventRecordedFromDocument;
use AiNostra\PersonDocuments\Events\LifeEventRejected;
use AiNostra\Persons\LifeEvents\Died;
use AiNostra\Persons\LifeEvents\NameChanged;
use AiNostra\Persons\Models\Person;
use AiNostra\Persons\PersonRegistry;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Maps activated person documents to life events. Behind the PersonDocuments facade.
 */
final readonly class PersonDocumentBridge
{
    public function __construct(
        private Container $container,
        private PersonRegistry $persons,
        private EventDocumentLinker $links,
    ) {}

    public function mapperFor(string $documentType): ?DocumentEventMapper
    {
        /** @var array<string, class-string<DocumentEventMapper>> $mappers */
        $mappers = (array) $this->config()->get('person-documents.mappers', []);

        return isset($mappers[$documentType]) ? $this->container->make($mappers[$documentType]) : null;
    }

    /**
     * Handles an activated document: for each person subject in a mapped role, links the
     * existing record or creates or proposes the implied event (per config).
     */
    public function handle(Document $document): void
    {
        $mapper = $this->mapperFor($document->type);

        if ($mapper === null) {
            return;
        }

        $create = $this->config()->get('person-documents.mode', 'propose') === 'create';

        foreach ($mapper->roles() as $role) {
            foreach ($document->subjectModels($role) as $person) {
                if (! $person instanceof Person) {
                    continue;
                }

                $result = $mapper->map($document, $person);

                if ($result instanceof EventRecord) {
                    $this->links->link($result, $document, LinkRole::Proof, 'person-documents');
                    $this->dispatch(new LifeEventRecordedFromDocument($person, $result, $document));
                } elseif ($result instanceof LifecycleEvent && $create) {
                    $this->tryRecord($person, $result, $document);
                } elseif ($result instanceof LifecycleEvent) {
                    $this->dispatch(new LifeEventProposed($person, $result, $document));
                }
            }
        }
    }

    /**
     * Records a proposed event and links the document as its proof.
     */
    public function accept(LifeEventProposed $proposal, ?string $acceptedBy = null): EventRecord
    {
        return $this->record($proposal->person, $proposal->event, $proposal->document, $acceptedBy);
    }

    private function tryRecord(Person $person, LifecycleEvent $event, Document $document): void
    {
        try {
            $this->record($person, $event, $document, 'person-documents');
        } catch (LifecycleViolation $violation) {
            $this->dispatch(new LifeEventRejected($person, $event, $document, $violation));
        }
    }

    private function record(Person $person, LifecycleEvent $event, Document $document, ?string $by): EventRecord
    {
        $recordedBy = $by ?? 'document:'.$document->id;

        $record = match (true) {
            $event instanceof NameChanged => $this->persons->changeName($person, $event->name, $event->reason, $event->occurredOn, $recordedBy),
            $event instanceof Died => $this->persons->recordDeath($person, $event->occurredOn, $event->place, $recordedBy),
            default => $person->lifecycle()->record($event, $recordedBy),
        };

        $this->links->link($record, $document, LinkRole::Proof, $recordedBy);
        $this->dispatch(new LifeEventRecordedFromDocument($person, $record, $document));

        return $record;
    }

    private function config(): Repository
    {
        return $this->container->make(Repository::class);
    }

    private function dispatch(object $event): void
    {
        $this->container->make(Dispatcher::class)->dispatch($event);
    }
}
