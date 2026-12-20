<?php

declare(strict_types=1);

use AiNostra\Documents\Facades\Documents;
use AiNostra\Documents\Types\DocumentCategory;
use AiNostra\LifecycleDocuments\Facades\EventDocuments;
use AiNostra\PersonDocuments\Events\LifeEventProposed;
use AiNostra\PersonDocuments\Events\LifeEventRecordedFromDocument;
use AiNostra\PersonDocuments\Events\LifeEventRejected;
use AiNostra\PersonDocuments\Facades\PersonDocuments;
use AiNostra\PersonDocuments\PersonDocumentTypes;
use AiNostra\Persons\Facades\Persons;
use AiNostra\Persons\LifeEvents\Died;
use AiNostra\Persons\LifeEvents\NameChanged;
use AiNostra\Persons\Models\Person;
use AiNostra\Persons\NameChangeReason;
use AiNostra\Persons\PersonName;
use AiNostra\Persons\Place;
use AiNostra\Persons\Sex;
use AiNostra\Verification\Facades\Verifications;
use AiNostra\Verification\VerificationStatus;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

function registeredPerson(): Person
{
    return Persons::register(new PersonName('Nino', 'Beridze'), Sex::Female, '1990-05-12', Place::country('GE'));
}

describe('catalog and adapters', function (): void {
    it('registers the person document types', function (): void {
        expect(Documents::types()->has('passport'))->toBeTrue()
            ->and(Documents::types()->has('death_certificate'))->toBeTrue()
            ->and(Documents::types()->get('driving_licence')->getEntitlementCodes())->toBe(PersonDocumentTypes::DRIVING_CATEGORIES)
            ->and(Documents::types()->get('medical_certificate')->getSensitivity()->requiresEncryption())->toBeTrue()
            ->and(Documents::types()->inCategory(DocumentCategory::CivilStatus))->toHaveCount(5);
    });

    it('labels persons and makes them verifiable by aspect', function (): void {
        $person = registeredPerson();

        Verifications::record($person, 'video_call', VerificationStatus::Verified, 'agent-1', aspect: 'identity');

        expect(Documents::labelFor($person))->toBe('Nino Beridze')
            ->and(Verifications::isVerified($person, 'identity'))->toBeTrue()
            ->and(fn () => Verifications::request($person, 'manual_review', aspect: 'income'))->toThrow(Exception::class);
    });

    it('validates certificate attributes', function (): void {
        Documents::register('death_certificate', registeredPerson(), ['attributes' => ['died_on' => 'yesterday-ish']]);
    })->throws(ValidationException::class);
});

describe('propose mode (default)', function (): void {
    it('proposes a Death from a death certificate and records it when accepted', function (): void {
        $proposals = [];
        Event::listen(LifeEventProposed::class, function (LifeEventProposed $proposal) use (&$proposals): void {
            $proposals[] = $proposal;
        });
        $person = registeredPerson();

        $certificate = Documents::register('death_certificate', ['deceased' => $person], [
            'issued_on' => '2024-03-02',
            'attributes' => ['died_on' => '2024-03-01', 'place_country' => 'GE', 'place_city' => 'Tbilisi'],
        ]);

        expect($person->fresh()?->isAlive())->toBeTrue()
            ->and($proposals)->toHaveCount(1)
            ->and($proposals[0]->event)->toBeInstanceOf(Died::class)
            ->and($proposals[0]->person->is($person))->toBeTrue();

        $record = PersonDocuments::accept($proposals[0], 'registrar-4');

        expect($person->fresh()?->isAlive())->toBeFalse()
            ->and((string) $person->fresh()?->died_on)->toBe('2024-03-01')
            ->and($record->recorded_by)->toBe('registrar-4')
            ->and(EventDocuments::documentsFor($record)->pluck('id')->all())->toBe([$certificate->id])
            ->and(EventDocuments::eventsFor($certificate)[0]->id)->toBe($record->id);
    });

    it('links a birth certificate to the existing Birth record without proposing', function (): void {
        Event::fake([LifeEventProposed::class, LifeEventRecordedFromDocument::class]);
        $person = registeredPerson();

        $certificate = Documents::register('birth_certificate', ['child' => $person]);

        $born = $person->lifecycleRecords()->firstOrFail();
        expect(EventDocuments::documentsFor($born)->pluck('id')->all())->toBe([$certificate->id]);
        Event::assertNotDispatched(LifeEventProposed::class);
        Event::assertDispatched(LifeEventRecordedFromDocument::class);
    });

    it('does nothing for draft documents or unmapped types', function (): void {
        Event::fake([LifeEventProposed::class]);
        $person = registeredPerson();

        Documents::register('death_certificate', $person, activate: false);
        Documents::register('passport', $person);

        Event::assertNotDispatched(LifeEventProposed::class);
    });
});

describe('create mode', function (): void {
    beforeEach(fn () => config()->set('person-documents.mode', 'create'));

    it('records a name change from a certificate and links it as proof', function (): void {
        $person = registeredPerson();

        $certificate = Documents::register('name_change_certificate', $person, [
            'issued_on' => '2015-06-25',
            'attributes' => ['family_name' => 'Kapanadze', 'reason' => 'marriage', 'effective_on' => '2015-06-20'],
        ]);

        $fresh = $person->fresh();
        $change = $fresh?->history()->latest(NameChanged::class);

        expect($fresh?->name()?->full())->toBe('Nino Kapanadze')
            ->and($change?->reason)->toBe(NameChangeReason::Marriage)
            ->and((string) $change?->occurredOn)->toBe('2015-06-20')
            ->and($fresh?->nameOn('2015-06-19')?->family)->toBe('Beridze')
            ->and(EventDocuments::eventsFor($certificate))->toHaveCount(1);
    });

    it('records a death at once', function (): void {
        $person = registeredPerson();

        Documents::register('death_certificate', ['deceased' => $person], ['attributes' => ['died_on' => '2024']]);

        expect($person->fresh()?->is_deceased)->toBeTrue()
            ->and((string) $person->fresh()?->died_on)->toBe('2024');
    });

    it('reports a document that breaks a lifecycle rule instead of failing', function (): void {
        Event::fake([LifeEventRejected::class]);
        $person = registeredPerson();
        Persons::recordDeath($person, '2020');

        $certificate = Documents::register('death_certificate', ['deceased' => $person], ['attributes' => ['died_on' => '2024']]);

        expect($certificate->exists)->toBeTrue()
            ->and(EventDocuments::eventsFor($certificate))->toBe([]);
        Event::assertDispatched(LifeEventRejected::class, fn (LifeEventRejected $e): bool => $e->violation->rule === 'already_ended');
    });

    it('can be switched off per type', function (): void {
        config()->set('person-documents.mappers', []);
        $person = registeredPerson();

        Documents::register('death_certificate', ['deceased' => $person]);

        expect($person->fresh()?->isAlive())->toBeTrue();
    });
});
