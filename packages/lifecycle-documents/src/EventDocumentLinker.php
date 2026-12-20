<?php

declare(strict_types=1);

namespace AiNostra\LifecycleDocuments;

use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\LifecycleDocuments\Events\EventDocumentLinked;
use AiNostra\LifecycleDocuments\Events\EventDocumentUnlinked;
use AiNostra\LifecycleDocuments\Models\EventDocumentLink;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Collection;

/**
 * Links life events (records of any lifecycle domain) to documents. Behind the
 * EventDocuments facade. Either side can exist first; links can be removed and replaced
 * without losing their history.
 *
 *     EventDocuments::link($deathRecord, $deathCertificate);              // role: proof
 *     EventDocuments::documentsFor($deathRecord);                        // the certificate
 *     EventDocuments::eventsFor($deathCertificate);                      // the death record
 */
final readonly class EventDocumentLinker
{
    public function __construct(
        private Container $container,
    ) {}

    public function link(EventRecord $record, Document $document, LinkRole $role = LinkRole::Proof, ?string $linkedBy = null): EventDocumentLink
    {
        $existing = EventDocumentLink::query()->forEvent($record)->active()
            ->where('document_id', $document->id)
            ->where('role', $role->value)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $link = EventDocumentLink::query()->create([
            'event_table' => $record->getTable(),
            'event_id' => $record->id,
            'document_id' => $document->id,
            'role' => $role,
            'linked_by' => $linkedBy,
        ]);

        $this->dispatch(new EventDocumentLinked($link));

        return $link;
    }

    /**
     * Removes the active links between $record and $document (in $role, or any role). The
     * rows stay, marked removed. Returns how many links were removed.
     */
    public function unlink(EventRecord $record, Document $document, ?string $reason = null, ?string $removedBy = null, ?LinkRole $role = null): int
    {
        $links = EventDocumentLink::query()->forEvent($record)->active()
            ->where('document_id', $document->id)
            ->when($role !== null, fn ($q) => $q->where('role', $role?->value))
            ->get();

        foreach ($links as $link) {
            $link->update(['removed_at' => CarbonImmutable::now(), 'removed_by' => $removedBy, 'removal_reason' => $reason]);
            $this->dispatch(new EventDocumentUnlinked($link));
        }

        return $links->count();
    }

    /**
     * Moves a link from a wrongly linked document to the right one, keeping the role.
     */
    public function replace(EventRecord $record, Document $wrong, Document $right, ?string $reason = null, ?string $by = null): EventDocumentLink
    {
        $role = EventDocumentLink::query()->forEvent($record)->active()->where('document_id', $wrong->id)->first()->role ?? LinkRole::Proof;

        $this->unlink($record, $wrong, $reason, $by);

        return $this->link($record, $right, $role, $by);
    }

    /**
     * Documents linked to the event, including links made to the records it corrects or
     * that correct it, so a correction keeps its evidence.
     *
     * @return Collection<int, Document>
     */
    public function documentsFor(EventRecord $record, ?LinkRole $role = null): Collection
    {
        $ids = EventDocumentLink::query()->active()
            ->where('event_table', $record->getTable())
            ->whereIn('event_id', $this->correctionFamily($record))
            ->when($role !== null, fn ($q) => $q->where('role', $role?->value))
            ->pluck('document_id');

        return Document::query()->whereKey($ids->unique()->all())->get();
    }

    /**
     * Event records the document is linked to, across every lifecycle domain.
     *
     * @return list<EventRecord>
     */
    public function eventsFor(Document $document, ?LinkRole $role = null): array
    {
        $events = [];

        $links = EventDocumentLink::query()->active()
            ->where('document_id', $document->id)
            ->when($role !== null, fn ($q) => $q->where('role', $role?->value))
            ->get()
            ->groupBy('event_table');

        foreach ($links as $table => $tableLinks) {
            foreach (EventRecord::in((string) $table)->newQuery()->whereKey($tableLinks->pluck('event_id')->all())->get() as $event) {
                $events[] = $event;
            }
        }

        return $events;
    }

    /**
     * Every link of the event, removed ones included when asked.
     *
     * @return Collection<int, EventDocumentLink>
     */
    public function linksFor(EventRecord $record, bool $withRemoved = false): Collection
    {
        return EventDocumentLink::query()->forEvent($record)
            ->when(! $withRemoved, fn ($q) => $q->whereNull('removed_at'))
            ->oldest('id')
            ->get();
    }

    /**
     * Ids of $record, the records it corrects (down to the original) and the records that
     * correct any of them.
     *
     * @return list<int>
     */
    private function correctionFamily(EventRecord $record): array
    {
        $query = fn () => EventRecord::in($record->getTable())->newQuery();
        $ids = [$record->id];
        $current = $record;

        while ($current->corrects_id !== null && ! in_array($current->corrects_id, $ids, true)) {
            $ids[] = $current->corrects_id;
            $current = $query()->find($current->corrects_id);

            if ($current === null) {
                break;
            }
        }

        do {
            $newer = $query()->whereIn('corrects_id', $ids)->whereNotIn('id', $ids)->pluck('id')->map(intval(...))->all();
            $ids = [...$ids, ...$newer];
        } while ($newer !== []);

        return array_values($ids);
    }

    private function dispatch(object $event): void
    {
        $this->container->make(Dispatcher::class)->dispatch($event);
    }
}
