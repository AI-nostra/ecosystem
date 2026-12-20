<?php

declare(strict_types=1);

use AiNostra\Documents\Events\DocumentActivated;
use AiNostra\Documents\Events\DocumentExpired;
use AiNostra\Documents\Events\DocumentExpiring;
use AiNostra\Documents\Events\DocumentRegistered;
use AiNostra\Documents\Events\DocumentReplaced;
use AiNostra\Documents\Exceptions\DocumentException;
use AiNostra\Documents\Facades\Documents;
use AiNostra\Documents\Models\Document;
use AiNostra\Documents\Models\RelationType;
use AiNostra\Documents\States\Active;
use AiNostra\Documents\States\Cancelled;
use AiNostra\Documents\States\Draft;
use AiNostra\Documents\States\Expired;
use AiNostra\Documents\States\Replaced;
use AiNostra\Documents\States\Revoked;
use AiNostra\Documents\States\Suspended;
use AiNostra\Documents\Tests\Fixtures\Company;
use AiNostra\Documents\Tests\Fixtures\Person;
use AiNostra\Documents\Tests\Fixtures\PersonAdapter;
use AiNostra\Documents\Types\DocumentCategory;
use AiNostra\PartialDate\PartialDate;
use AiNostra\Periods\Period;
use AiNostra\Verification\Facades\Verifications;
use AiNostra\Verification\VerificationStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\ModelStates\Exceptions\CouldNotPerformTransition;

function person(string $name = 'Nino'): Person
{
    return Person::query()->create(['name' => $name]);
}

function idCard(Person $holder, string $issuedOn = '2024-03-15'): Document
{
    return Documents::register('ge.id_card', $holder, ['number' => '01001012345', 'issued_on' => $issuedOn]);
}

/**
 * @return array<string, string>
 */
function passportAttributes(): array
{
    return ['mrz' => str_repeat('<', 88), 'nationality' => 'GEO'];
}

describe('types', function (): void {
    it('ships subject-neutral types and accepts registered ones', function (): void {
        expect(Documents::types()->has('power_of_attorney'))->toBeTrue()
            ->and(Documents::types()->has('apostille'))->toBeTrue()
            ->and(Documents::types()->get('ge.id_card')->getCountry())->toBe('GE')
            ->and(array_keys(Documents::types()->inCategory(DocumentCategory::Travel)))->toBe(['ge.passport'])
            ->and(Documents::types()->forCountry('ge'))->toHaveKeys(['ge.id_card', 'contract'])
            ->and(Documents::types()->forCountry('FR'))->not->toHaveKey('ge.id_card');
    });

    it('refuses unknown types', function (): void {
        Documents::register('ge.spaceship_licence', person());
    })->throws(DocumentException::class, 'Unknown document type');
});

describe('registering', function (): void {
    it('registers an active document with common fields and derives the expiry', function (): void {
        Event::fake([DocumentRegistered::class, DocumentActivated::class]);
        $holder = person();

        $card = idCard($holder);

        expect($card->status)->toBeInstanceOf(Active::class)
            ->and($card->isInForce())->toBeTrue()
            ->and($card->issuing_country)->toBe('GE')
            ->and((string) $card->issued_on)->toBe('2024-03-15')
            ->and((string) $card->valid_from)->toBe('2024-03-15')
            ->and((string) $card->expires_on)->toBe('2034-03-14')
            ->and($card->fresh()?->status)->toBeInstanceOf(Active::class)
            ->and($card->subjectModels('holder')[0]->is($holder))->toBeTrue();

        Event::assertDispatched(DocumentRegistered::class);
        Event::assertDispatched(DocumentActivated::class);
    });

    it('keeps a partial issue date and leaves the expiry open', function (): void {
        $card = idCard(person(), '1998');

        expect((string) $card->issued_on)->toBe('1998')
            ->and($card->expires_on)->toBeNull();
    });

    it('stays a draft when asked', function (): void {
        $card = Documents::register('ge.id_card', person(), activate: false);

        expect($card->status)->toBeInstanceOf(Draft::class)
            ->and($card->isInForce())->toBeFalse();
    });

    it('links several subjects in roles', function (): void {
        [$child, $mother, $father] = [person('Luka'), person('Nino'), person('Giorgi')];

        $certificate = Documents::register('birth_certificate', ['child' => $child, 'parent' => [$mother, $father]]);

        expect($certificate->subjects)->toHaveCount(3)
            ->and(array_map(fn (Model $p): mixed => $p->getAttribute('name'), $certificate->subjectModels('parent')))->toBe(['Nino', 'Giorgi'])
            ->and(Documents::documentsOf($mother, 'parent')->pluck('id')->all())->toBe([$certificate->id])
            ->and(Documents::documentsOf($mother, 'child'))->toHaveCount(0);
    });

    it('records the issuer as a model or as text', function (): void {
        $ministry = Company::query()->create(['name' => 'Public Service Hall']);

        $byModel = Documents::register('contract', person(), ['issuer' => $ministry]);
        $byName = Documents::register('contract', person(), ['issuer' => 'Notary Office No. 3']);

        expect($byModel->issuer?->is($ministry))->toBeTrue()
            ->and($byName->issuer_name)->toBe('Notary Office No. 3')
            ->and($byName->issuer)->toBeNull();
    });

    it('validates attributes against the type schema', function (): void {
        $passport = Documents::register('ge.passport', person(), ['attributes' => passportAttributes() + ['extra' => 'dropped']]);

        expect($passport->attributes)->toBe(passportAttributes());

        Documents::register('ge.passport', person(), ['attributes' => ['mrz' => 'short']]);
    })->throws(ValidationException::class);

    it('needs saved subjects', function (): void {
        Documents::register('contract', new Person(['name' => 'Ghost']));
    })->throws(DocumentException::class, 'Save the');
});

describe('validity states', function (): void {
    it('allows one ID card in force per holder', function (): void {
        $holder = person();
        idCard($holder);

        expect(fn () => idCard($holder))->toThrow(DocumentException::class, 'already has a ge.id_card in force')
            ->and(idCard(person()))->toBeInstanceOf(Document::class);
    });

    it('suspends with an end date and reinstates', function (): void {
        $card = idCard(person());

        Documents::suspend($card, CarbonImmutable::today()->addMonth(), 'reported lost');

        expect($card->status)->toBeInstanceOf(Suspended::class)
            ->and($card->status_reason)->toBe('reported lost')
            ->and($card->isInForce())->toBeFalse();

        Documents::reinstate($card);

        expect($card->fresh()?->status)->toBeInstanceOf(Active::class)
            ->and($card->suspended_until)->toBeNull();
    });

    it('refuses a suspension without a future end', function (): void {
        Documents::suspend(idCard(person()), CarbonImmutable::yesterday());
    })->throws(DocumentException::class, 'end date');

    it('revokes and cancels, and refuses impossible transitions', function (): void {
        $card = idCard(person());
        Documents::revoke($card, 'court order');

        $draft = Documents::register('contract', person(), activate: false);
        Documents::cancel($draft);

        expect($card->status)->toBeInstanceOf(Revoked::class)
            ->and($card->status->isFinal())->toBeTrue()
            ->and($draft->status)->toBeInstanceOf(Cancelled::class)
            ->and(fn () => Documents::activate($card))->toThrow(CouldNotPerformTransition::class);
    });

    it('replaces a document on renewal', function (): void {
        Event::fake([DocumentReplaced::class]);
        $holder = person();
        $old = idCard($holder, '2014-03-15');
        $new = Documents::register('ge.id_card', $holder, ['issued_on' => '2024-03-15'], activate: false);

        Documents::replace($old, $new);

        expect($old->fresh()?->status)->toBeInstanceOf(Replaced::class)
            ->and($new->fresh()?->status)->toBeInstanceOf(Active::class)
            ->and($new->relations()->first()?->type)->toBe(RelationType::Replaces)
            ->and($new->relatedDocuments()->first()?->is($old))->toBeTrue()
            ->and($old->inverseRelations()->count())->toBe(1)
            ->and(Documents::documentsOf($holder, inForceOnly: true)->pluck('id')->all())->toBe([$new->id]);

        Event::assertDispatched(DocumentReplaced::class);
    });

    it('relates documents', function (): void {
        $licence = Documents::register('ge.driving_licence', person());
        $translation = Documents::register('translation', person());

        Documents::relate($translation, RelationType::TranslationOf, $licence);

        expect($translation->relations()->first()?->relatedDocument->is($licence))->toBeTrue()
            ->and(fn () => Documents::relate($licence, RelationType::BasedOn, $licence))->toThrow(DocumentException::class);
    });

    it('queries documents by validity', function (): void {
        $holder = person();
        $old = Documents::register('ge.passport', $holder, ['issued_on' => '2010-01-10', 'attributes' => passportAttributes()]);
        $current = Documents::register('ge.passport', $holder, ['issued_on' => '2024-01-10', 'attributes' => passportAttributes()]);

        expect(Document::query()->of($holder)->usable()->pluck('id')->all())->toBe([$current->id])
            ->and(Document::query()->of($holder)->inForce()->count())->toBe(2)
            ->and($old->validity->hasDefinitelyEndedBy(CarbonImmutable::today()))->toBeTrue();
    });
});

describe('entitlements', function (): void {
    it('grants entitlements with their own validity and conditions', function (): void {
        $licence = Documents::register('ge.driving_licence', person(), ['issued_on' => '2020-05-01', 'expires_on' => '2030-04-30']);

        $b = Documents::addEntitlement($licence, 'B', conditions: ['01' => 'glasses']);
        $c = Documents::addEntitlement($licence, 'C', Period::of('2020-05-01', '2022-04-30'));

        expect((string) $b->validity)->toBe('2020-05-01/2030-04-30')
            ->and($b->conditions)->toBe(['01' => 'glasses'])
            ->and($b->isUsable())->toBeTrue()
            ->and($c->isUsable())->toBeFalse()
            ->and($licence->entitlements()->pluck('code')->all())->toBe(['B', 'C'])
            ->and(fn () => Documents::addEntitlement($licence, 'Z'))->toThrow(DocumentException::class, 'cannot grant');
    });

    it('makes entitlements unusable when the document is not in force', function (): void {
        $licence = Documents::register('ge.driving_licence', person(), ['issued_on' => '2020-05-01']);
        $b = Documents::addEntitlement($licence, 'B');

        Documents::suspend($licence, CarbonImmutable::today()->addWeek());

        expect($b->fresh()?->isUsable())->toBeFalse();
    });
});

describe('files', function (): void {
    it('stores files with a checksum and reads them back', function (): void {
        Storage::fake('local');
        $card = idCard(person());

        $file = Documents::attachFile($card, 'front-scan', 'front.jpg', 'image/jpeg');

        expect($file->encrypted)->toBeFalse()
            ->and($file->size)->toBe(10)
            ->and($file->checksum)->toBe(hash('sha256', 'front-scan'))
            ->and(Storage::disk('local')->get($file->path))->toBe('front-scan')
            ->and(Documents::files()->contents($file))->toBe('front-scan')
            ->and($card->files()->count())->toBe(1);
    });

    it('encrypts files of sensitive types at rest', function (): void {
        Storage::fake('local');
        $record = Documents::register('criminal_record', person());

        $file = Documents::attachFile($record, 'no convictions', 'record.pdf');

        expect($file->encrypted)->toBeTrue()
            ->and(Storage::disk('local')->get($file->path))->not->toContain('no convictions')
            ->and(Documents::files()->contents($file))->toBe('no convictions');
    });

    it('detects tampered files', function (): void {
        Storage::fake('local');
        $file = Documents::attachFile(idCard(person()), 'original', 'a.txt');
        Storage::disk('local')->put($file->path, 'tampered');

        Documents::files()->contents($file);
    })->throws(DocumentException::class, 'checksum');

    it('deletes files', function (): void {
        Storage::fake('local');
        $file = Documents::attachFile(idCard(person()), 'x', 'a.txt');

        Documents::files()->delete($file);

        expect(Storage::disk('local')->exists($file->path))->toBeFalse()
            ->and($file->exists)->toBeFalse();
    });
});

describe('expiry', function (): void {
    it('expires due documents, ends suspensions and warns ahead', function (): void {
        Event::fake([DocumentExpired::class, DocumentExpiring::class]);
        config()->set('documents.expiry_warning_days', [30, 7]);

        $expired = Documents::register('contract', person(), ['expires_on' => CarbonImmutable::yesterday()]);
        $soon = Documents::register('contract', person(), ['expires_on' => CarbonImmutable::today()->addDays(30)]);
        $partial = Documents::register('contract', person(), ['expires_on' => (string) CarbonImmutable::today()->year]);
        $suspended = Documents::register('contract', person());
        Documents::suspend($suspended, CarbonImmutable::today()->addDay());

        CarbonImmutable::setTestNow(CarbonImmutable::today()->addDay());
        expect(Artisan::call('documents:expire'))->toBe(0);
        CarbonImmutable::setTestNow();

        expect($expired->fresh()?->status)->toBeInstanceOf(Expired::class)
            ->and($soon->fresh()?->status)->toBeInstanceOf(Active::class)
            ->and($partial->fresh()?->status)->toBeInstanceOf(Active::class) // "this year" has not definitely ended
            ->and($suspended->fresh()?->status)->toBeInstanceOf(Active::class);

        Event::assertDispatched(DocumentExpired::class, 1);
    });

    it('dispatches warnings for the configured days', function (): void {
        Event::fake([DocumentExpiring::class]);
        Documents::register('contract', person(), ['expires_on' => CarbonImmutable::today()->addDays(7)]);
        Documents::register('contract', person(), ['expires_on' => CarbonImmutable::today()->addDays(8)]);

        expect(Documents::warnExpiring([30, 7]))->toBe(1);

        Event::assertDispatched(DocumentExpiring::class, fn (DocumentExpiring $e): bool => $e->daysLeft === 7);
    });
});

describe('verification and adapters', function (): void {
    it('is verified through the verification package', function (): void {
        $card = idCard(person());
        expect(Documents::verificationStatus($card))->toBeNull();

        $check = Verifications::request($card, 'document_check');
        Verifications::approve($check, 'clerk-1');

        expect(Documents::verificationStatus($card))->toBe(VerificationStatus::Verified)
            ->and(Documents::isVerified($card))->toBeTrue()
            ->and($card->verifications()->count())->toBe(1);
    });

    it('labels subjects through registered adapters', function (): void {
        $holder = person('Nino Beridze');
        $company = Company::query()->create(['name' => 'ACME']);
        Documents::adapter(Person::class, new PersonAdapter);

        expect(Documents::labelFor($holder))->toBe('Nino Beridze')
            ->and(Documents::labelFor($company))->toBe('Company #'.$company->id);
    });

    it('accepts partial dates directly', function (): void {
        $card = Documents::register('contract', person(), ['issued_on' => PartialDate::parse('2020-06')]);

        expect((string) $card->issued_on)->toBe('2020-06');
    });
});
