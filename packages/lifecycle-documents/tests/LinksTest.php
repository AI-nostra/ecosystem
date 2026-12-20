<?php

declare(strict_types=1);

use AiNostra\Documents\Facades\Documents;
use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\LifecycleDocuments\Events\EventDocumentLinked;
use AiNostra\LifecycleDocuments\Events\EventDocumentUnlinked;
use AiNostra\LifecycleDocuments\Facades\EventDocuments;
use AiNostra\LifecycleDocuments\LinkRole;
use AiNostra\LifecycleDocuments\Models\EventDocumentLink;
use AiNostra\LifecycleDocuments\Tests\Fixtures\Launched;
use AiNostra\LifecycleDocuments\Tests\Fixtures\Scrapped;
use AiNostra\LifecycleDocuments\Tests\Fixtures\Vessel;
use AiNostra\PartialDate\PartialDate;
use Illuminate\Support\Facades\Event;

/**
 * @return array{Vessel, EventRecord}
 */
function launchedVessel(): array
{
    $vessel = new Vessel;
    $record = $vessel->lifecycle()->record(new Launched('Rioni', PartialDate::parse('1975-04')));

    return [$vessel, $record];
}

function certificate(Vessel $vessel, string $type = 'launch_certificate'): Document
{
    return Documents::register($type, $vessel, ['number' => 'C-'.random_int(1, 9999)]);
}

it('links an event to the document that proves it, in both directions', function (): void {
    Event::fake([EventDocumentLinked::class]);
    [$vessel, $launch] = launchedVessel();
    $certificate = certificate($vessel);

    $link = EventDocuments::link($launch, $certificate, linkedBy: 'clerk-1');

    expect($link->role)->toBe(LinkRole::Proof)
        ->and($link->event()?->id)->toBe($launch->id)
        ->and(EventDocuments::documentsFor($launch)->pluck('id')->all())->toBe([$certificate->id])
        ->and(array_map(fn (EventRecord $r): int => $r->id, EventDocuments::eventsFor($certificate)))->toBe([$launch->id])
        ->and(EventDocuments::eventsFor($certificate)[0]->getTable())->toBe('vessel_events');

    Event::assertDispatched(EventDocumentLinked::class);
});

it('does not duplicate a link', function (): void {
    [$vessel, $launch] = launchedVessel();
    $certificate = certificate($vessel);

    $first = EventDocuments::link($launch, $certificate);
    $second = EventDocuments::link($launch, $certificate);

    expect($second->id)->toBe($first->id)
        ->and(EventDocumentLink::query()->count())->toBe(1);
});

it('lets one event have several documents and one document prove several events', function (): void {
    [$vessel, $launch] = launchedVessel();
    $scrapped = $vessel->lifecycle()->record(new Scrapped(PartialDate::parse('2010')));
    $certificate = certificate($vessel);
    $photo = certificate($vessel);

    EventDocuments::link($launch, $certificate);
    EventDocuments::link($launch, $photo, LinkRole::Supporting);
    EventDocuments::link($scrapped, $certificate, LinkRole::Source);

    expect(EventDocuments::documentsFor($launch))->toHaveCount(2)
        ->and(EventDocuments::documentsFor($launch, LinkRole::Proof)->pluck('id')->all())->toBe([$certificate->id])
        ->and(EventDocuments::eventsFor($certificate))->toHaveCount(2);
});

it('removes and replaces wrong links, keeping their history', function (): void {
    Event::fake([EventDocumentUnlinked::class]);
    [$vessel, $launch] = launchedVessel();
    $wrong = certificate($vessel);
    $right = certificate($vessel);
    EventDocuments::link($launch, $wrong, LinkRole::Supporting);

    $link = EventDocuments::replace($launch, $wrong, $right, 'wrong vessel', 'clerk-2');

    expect($link->role)->toBe(LinkRole::Supporting)
        ->and(EventDocuments::documentsFor($launch)->pluck('id')->all())->toBe([$right->id])
        ->and(EventDocuments::linksFor($launch, withRemoved: true))->toHaveCount(2)
        ->and(EventDocuments::linksFor($launch, withRemoved: true)->first()?->removal_reason)->toBe('wrong vessel')
        ->and(EventDocuments::eventsFor($wrong))->toBe([]);

    Event::assertDispatched(EventDocumentUnlinked::class);
});

it('keeps the evidence when the event is corrected', function (): void {
    [$vessel, $launch] = launchedVessel();
    $certificate = certificate($vessel);
    EventDocuments::link($launch, $certificate);

    $corrected = $vessel->lifecycle()->correct($launch, new Launched('Rioni', PartialDate::parse('1975-05-02')));
    $newDocument = certificate($vessel);
    EventDocuments::link($corrected, $newDocument);

    expect(EventDocuments::documentsFor($corrected)->pluck('id')->sort()->values()->all())
        ->toBe(collect([$certificate->id, $newDocument->id])->sort()->values()->all())
        ->and(EventDocuments::documentsFor($launch))->toHaveCount(2);
});

it('adds relations to both models at runtime', function (): void {
    [$vessel, $launch] = launchedVessel();
    $certificate = certificate($vessel);
    EventDocuments::link($launch, $certificate);

    // runtime relations: neither lifecycle nor documents declares them
    $documentLinks = $launch->getRelationValue('documentLinks');
    $eventLinks = $certificate->getRelationValue('eventLinks');

    expect($eventLinks)->toHaveCount(1)
        ->and($documentLinks)->toHaveCount(1)
        ->and($documentLinks?->first()?->document_id)->toBe($certificate->id);
});

it('lets either side exist first, or not at all', function (): void {
    $vessel = new Vessel;
    $vessel->lifecycle()->record(new Launched('Enguri'));
    $orphanDocument = certificate($vessel);

    expect(EventDocuments::eventsFor($orphanDocument))->toBe([])
        ->and(EventDocuments::documentsFor($vessel->lifecycleRecords()->firstOrFail()))->toHaveCount(0);
});
