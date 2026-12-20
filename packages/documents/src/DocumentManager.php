<?php

declare(strict_types=1);

namespace AiNostra\Documents;

use AiNostra\Documents\Contracts\DocumentStorage;
use AiNostra\Documents\Contracts\SubjectAdapter;
use AiNostra\Documents\Events\DocumentActivated;
use AiNostra\Documents\Events\DocumentCancelled;
use AiNostra\Documents\Events\DocumentExpired;
use AiNostra\Documents\Events\DocumentExpiring;
use AiNostra\Documents\Events\DocumentRegistered;
use AiNostra\Documents\Events\DocumentReinstated;
use AiNostra\Documents\Events\DocumentReplaced;
use AiNostra\Documents\Events\DocumentRevoked;
use AiNostra\Documents\Events\DocumentSuspended;
use AiNostra\Documents\Exceptions\DocumentException;
use AiNostra\Documents\Models\Document;
use AiNostra\Documents\Models\DocumentFile;
use AiNostra\Documents\Models\DocumentRelation;
use AiNostra\Documents\Models\DocumentSubject;
use AiNostra\Documents\Models\Entitlement;
use AiNostra\Documents\Models\EntitlementStatus;
use AiNostra\Documents\Models\RelationType;
use AiNostra\Documents\States\Active;
use AiNostra\Documents\States\Cancelled;
use AiNostra\Documents\States\Draft;
use AiNostra\Documents\States\Expired;
use AiNostra\Documents\States\Replaced;
use AiNostra\Documents\States\Revoked;
use AiNostra\Documents\States\Suspended;
use AiNostra\Documents\Types\DocumentType;
use AiNostra\Documents\Types\DocumentTypeRegistry;
use AiNostra\PartialDate\PartialDate;
use AiNostra\PartialDate\Precision;
use AiNostra\Periods\Period;
use AiNostra\Verification\Facades\Verifications;
use AiNostra\Verification\VerificationStatus;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Registers documents and moves them through their validity states. Behind the Documents
 * facade.
 *
 *     $passport = Documents::register('ge.passport', $person, [
 *         'number' => '12AB34567',
 *         'issued_on' => '2024-03-15',
 *         'attributes' => ['mrz' => '…'],
 *     ]);
 *     Documents::suspend($passport, until: now()->addMonth(), reason: 'reported lost');
 */
final class DocumentManager
{
    /** @var array<class-string<Model>, SubjectAdapter> */
    private array $adapters = [];

    public function __construct(
        private readonly Container $container,
        private readonly DocumentTypeRegistry $types,
    ) {}

    public function types(): DocumentTypeRegistry
    {
        return $this->types;
    }

    public function files(): DocumentStorage
    {
        return $this->container->make(DocumentStorage::class);
    }

    /**
     * @param  class-string<Model>  $model
     */
    public function adapter(string $model, SubjectAdapter $adapter): self
    {
        $this->adapters[$model] = $adapter;

        return $this;
    }

    /**
     * Display label of a subject or issuer: its adapter's label, else "Class #key".
     */
    public function labelFor(Model $model): string
    {
        $adapter = $this->adapters[$model::class] ?? null;

        return $adapter?->label($model) ?? class_basename($model).' #'.$model->getKey();
    }

    /**
     * Registers a document.
     *
     * $subjects is the holder, or an array of role => model or role => list of models:
     * ['child' => $child, 'mother' => $mother, 'father' => $father].
     *
     * $data keys: number, issuing_country, issuer (a model or free text), issued_on,
     * valid_from, expires_on (partial dates or strings) and attributes (validated against
     * the type's schema). expires_on defaults to issued_on plus the type's default validity
     * when issued_on is a full date. With $activate false the document stays a draft.
     *
     * @param  Model|array<string, Model|list<Model>>  $subjects
     * @param  array<string, mixed>  $data
     */
    public function register(string $type, Model|array $subjects, array $data = [], bool $activate = true): Document
    {
        $documentType = $this->types->get($type);
        $subjects = $this->normalizeSubjects($subjects);
        $attributes = $this->validateAttributes($documentType, $data['attributes'] ?? []);

        $issuedOn = self::date($data['issued_on'] ?? null);
        $expiresOn = self::date($data['expires_on'] ?? null) ?? self::defaultExpiry($documentType, $issuedOn);
        $issuer = $data['issuer'] ?? null;

        if ($issuer instanceof Model && ! $issuer->exists) {
            throw DocumentException::unsavedModel($issuer::class);
        }

        return $this->transaction(function () use ($documentType, $subjects, $attributes, $issuedOn, $expiresOn, $issuer, $data, $activate): Document {
            $document = new Document([
                'type' => $documentType->code,
                'number' => $data['number'] ?? null,
                'issuing_country' => isset($data['issuing_country']) ? strtoupper((string) $data['issuing_country']) : $documentType->getCountry(),
                'issuer_type' => $issuer instanceof Model ? $issuer->getMorphClass() : null,
                'issuer_id' => $issuer instanceof Model ? (string) $issuer->getKey() : null,
                'issuer_name' => is_string($issuer) ? $issuer : null,
                'issued_on' => $issuedOn,
                'valid_from' => self::date($data['valid_from'] ?? null) ?? $issuedOn,
                'expires_on' => $expiresOn,
                'attributes' => $attributes === [] ? null : $attributes,
            ]);
            $document->save();

            foreach ($subjects as [$role, $subject]) {
                $this->attachSubject($document, $subject, $role);
            }

            $this->dispatch(new DocumentRegistered($document));

            if ($activate) {
                $this->activate($document);
            }

            return $document;
        });
    }

    public function attachSubject(Document $document, Model $subject, string $role = DocumentSubject::HOLDER): DocumentSubject
    {
        if (! $subject->exists) {
            throw DocumentException::unsavedModel($subject::class);
        }

        $link = $document->subjects()->firstOrCreate([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => (string) $subject->getKey(),
            'role' => $role,
        ]);
        $document->unsetRelation('subjects');

        return $link;
    }

    public function detachSubject(Document $document, Model $subject, ?string $role = null): int
    {
        $deleted = (int) $document->subjects()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', (string) $subject->getKey())
            ->when($role !== null, fn ($q) => $q->where('role', $role))
            ->delete();
        $document->unsetRelation('subjects');

        return $deleted;
    }

    /**
     * Draft → active. Enforces "one in force per holder" for types that require it.
     */
    public function activate(Document $document): Document
    {
        $this->ensureUniqueInForce($document);
        $document->status->transitionTo(Active::class);
        $this->dispatch(new DocumentActivated($document));

        return $document;
    }

    /**
     * Active → suspended until $until (exclusive end date in the future).
     */
    public function suspend(Document $document, DateTimeInterface $until, ?string $reason = null): Document
    {
        $until = CarbonImmutable::instance($until)->startOfDay();

        if (! $until->isAfter(CarbonImmutable::today())) {
            throw DocumentException::suspensionNeedsEnd();
        }

        $document->fill(['suspended_until' => $until, 'status_reason' => $reason]);
        $document->status->transitionTo(Suspended::class);
        $this->dispatch(new DocumentSuspended($document));

        return $document;
    }

    /**
     * Suspended → active, before or when the suspension ends.
     */
    public function reinstate(Document $document): Document
    {
        $document->fill(['suspended_until' => null, 'status_reason' => null]);
        $document->status->transitionTo(Active::class);
        $this->dispatch(new DocumentReinstated($document));

        return $document;
    }

    public function revoke(Document $document, string $reason): Document
    {
        $document->fill(['suspended_until' => null, 'status_reason' => $reason]);
        $document->status->transitionTo(Revoked::class);
        $this->dispatch(new DocumentRevoked($document));

        return $document;
    }

    /**
     * Draft → cancelled: the document never took effect.
     */
    public function cancel(Document $document, ?string $reason = null): Document
    {
        $document->fill(['status_reason' => $reason]);
        $document->status->transitionTo(Cancelled::class);
        $this->dispatch(new DocumentCancelled($document));

        return $document;
    }

    public function expire(Document $document): Document
    {
        $document->fill(['suspended_until' => null]);
        $document->status->transitionTo(Expired::class);
        $this->dispatch(new DocumentExpired($document));

        return $document;
    }

    /**
     * Renewal: $replacement replaces $document. The old document becomes replaced, a
     * "replaces" relation is recorded, and a draft replacement is activated.
     */
    public function replace(Document $document, Document $replacement): Document
    {
        return $this->transaction(function () use ($document, $replacement): Document {
            $this->relate($replacement, RelationType::Replaces, $document);
            $document->fill(['suspended_until' => null]);
            $document->status->transitionTo(Replaced::class);

            if ($replacement->status->equals(Draft::class)) {
                $this->activate($replacement);
            }

            $this->dispatch(new DocumentReplaced($document, $replacement));

            return $replacement;
        });
    }

    public function relate(Document $document, RelationType $type, Document $related): DocumentRelation
    {
        if ($document->is($related)) {
            throw DocumentException::selfRelation();
        }

        return $document->relations()->firstOrCreate([
            'related_document_id' => $related->id,
            'type' => $type,
        ]);
    }

    /**
     * @param  array<string, mixed>  $conditions  e.g. restriction codes ['01' => 'glasses']
     */
    public function addEntitlement(Document $document, string $code, ?Period $validity = null, array $conditions = []): Entitlement
    {
        if (! $document->documentType()->grantsEntitlement($code)) {
            throw DocumentException::entitlementNotGranted($document->type, $code);
        }

        $validity ??= Period::of($document->valid_from, $document->expires_on);

        $entitlement = new Entitlement([
            'code' => $code,
            'conditions' => $conditions === [] ? null : $conditions,
            'status' => EntitlementStatus::Active,
        ]);
        $entitlement->setValidity($validity);
        $document->entitlements()->save($entitlement);

        return $entitlement;
    }

    public function attachFile(Document $document, string $contents, string $name, ?string $mimeType = null): DocumentFile
    {
        return $this->files()->store($document, $contents, $name, $mimeType);
    }

    /**
     * Documents linked to $subject, newest first.
     *
     * @return Collection<int, Document>
     */
    public function documentsOf(Model $subject, ?string $role = null, bool $inForceOnly = false): Collection
    {
        return Document::query()
            ->of($subject, $role)
            ->when($inForceOnly, fn ($q) => $q->inForce())
            ->latest('created_at')
            ->get();
    }

    /**
     * The document's current verification status (latest verification record).
     */
    public function verificationStatus(Document $document): ?VerificationStatus
    {
        return Verifications::status($document);
    }

    public function isVerified(Document $document): bool
    {
        return Verifications::isVerified($document);
    }

    /**
     * Ends suspensions whose end date has come. Returns how many documents changed.
     */
    public function reinstateDue(?CarbonImmutable $today = null): int
    {
        $today ??= CarbonImmutable::today();
        $count = 0;

        Document::query()->where('status', Suspended::$name)
            ->whereDate('suspended_until', '<=', $today->toDateString())
            ->eachById(function (Document $document) use (&$count): void {
                $this->reinstate($document);
                $count++;
            });

        return $count;
    }

    /**
     * Expires active and suspended documents that definitely ended before $today.
     */
    public function expireDue(?CarbonImmutable $today = null): int
    {
        $count = 0;

        Document::query()->dueToExpire($today)->eachById(function (Document $document) use (&$count): void {
            $this->expire($document);
            $count++;
        });

        return $count;
    }

    /**
     * Dispatches DocumentExpiring for documents whose last day is exactly $days from today.
     *
     * @param  list<int>  $days
     */
    public function warnExpiring(array $days, ?CarbonImmutable $today = null): int
    {
        $today ??= CarbonImmutable::today();
        $count = 0;

        foreach ($days as $daysLeft) {
            Document::query()->expiringOn($today->addDays($daysLeft))->eachById(function (Document $document) use ($daysLeft, &$count): void {
                $this->dispatch(new DocumentExpiring($document, $daysLeft));
                $count++;
            });
        }

        return $count;
    }

    private function ensureUniqueInForce(Document $document): void
    {
        if (! $document->documentType()->allowsOnlyOneInForcePerHolder()) {
            return;
        }

        foreach ($document->subjectModels(DocumentSubject::HOLDER) as $holder) {
            $existing = Document::query()
                ->of($holder, DocumentSubject::HOLDER)
                ->ofType($document->type)
                ->inForce()
                ->whereKeyNot($document->getKey())
                ->first();

            if ($existing !== null) {
                throw DocumentException::alreadyInForce($document->type, $existing->id);
            }
        }
    }

    /**
     * @param  Model|array<string, Model|list<Model>>  $subjects
     * @return list<array{string, Model}>
     */
    private function normalizeSubjects(Model|array $subjects): array
    {
        if ($subjects instanceof Model) {
            $subjects = [DocumentSubject::HOLDER => $subjects];
        }

        $pairs = [];

        foreach ($subjects as $role => $models) {
            foreach ($models instanceof Model ? [$models] : $models as $model) {
                $pairs[] = [$role, $model];
            }
        }

        if ($pairs === []) {
            throw DocumentException::noHolder();
        }

        return $pairs;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAttributes(DocumentType $type, mixed $attributes): array
    {
        $attributes = is_array($attributes) ? $attributes : [];
        $schema = $type->getSchema();

        if ($schema === null) {
            return $attributes;
        }

        $rules = $this->container->make($schema)->rules();

        /** @var array<string, mixed> $validated */
        $validated = $this->container->make(ValidationFactory::class)->make($attributes, $rules)->validate();

        return $validated;
    }

    private static function date(mixed $value): ?PartialDate
    {
        return match (true) {
            $value === null, $value === '' => null,
            $value instanceof PartialDate => $value,
            $value instanceof DateTimeInterface => PartialDate::fromDate($value),
            default => PartialDate::parse((string) $value),
        };
    }

    private static function defaultExpiry(DocumentType $type, ?PartialDate $issuedOn): ?PartialDate
    {
        $validity = $type->getDefaultValidity();

        if ($validity === null || $issuedOn === null || $issuedOn->precision() !== Precision::Day || $issuedOn->isQualified()) {
            return null;
        }

        return PartialDate::fromDate($issuedOn->earliest()->add($validity)->subDay());
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function transaction(Closure $callback): mixed
    {
        return $this->container->make(ConnectionInterface::class)->transaction($callback);
    }

    private function dispatch(object $event): void
    {
        $this->container->make(Dispatcher::class)->dispatch($event);
    }
}
