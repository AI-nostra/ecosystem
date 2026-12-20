<?php

declare(strict_types=1);

namespace AiNostra\Documents\Types;

use AiNostra\Documents\Contracts\AttributeSchema;
use DateInterval;

/**
 * A kind of document (Type Object pattern): passport, birth certificate, driver's licence.
 * Types are data registered by packages, not subclasses of Document.
 *
 *     DocumentType::make('passport', 'Passport', DocumentCategory::Travel)
 *         ->country('GE')
 *         ->defaultValidity('P10Y')
 *         ->oneInForcePerHolder()
 *         ->schema(PassportAttributes::class);
 */
final class DocumentType
{
    private ?string $country = null;

    private ?string $defaultValidity = null;

    private bool $oneInForcePerHolder = false;

    /** @var class-string<AttributeSchema>|null */
    private ?string $schema = null;

    private Sensitivity $sensitivity = Sensitivity::Normal;

    /** @var list<string> */
    private array $entitlementCodes = [];

    private function __construct(
        public readonly string $code,
        public readonly string $name,
        public readonly DocumentCategory $category,
    ) {}

    /**
     * @param  string  $code  stable code stored on each document, e.g. "ge.passport"
     */
    public static function make(string $code, string $name, DocumentCategory $category = DocumentCategory::Other): self
    {
        return new self($code, $name, $category);
    }

    /**
     * ISO 3166-1 alpha-2 code of the issuing country. Null (the default) for universal types.
     */
    public function country(?string $country): self
    {
        $this->country = $country === null ? null : strtoupper($country);

        return $this;
    }

    /**
     * ISO 8601 duration used to derive expires_on from issued_on when none is given.
     */
    public function defaultValidity(?string $duration): self
    {
        if ($duration !== null) {
            new DateInterval($duration); // throws on an invalid duration
        }

        $this->defaultValidity = $duration;

        return $this;
    }

    /**
     * Allow at most one document of this type in force per holder, e.g. one ID card.
     */
    public function oneInForcePerHolder(bool $value = true): self
    {
        $this->oneInForcePerHolder = $value;

        return $this;
    }

    /**
     * @param  class-string<AttributeSchema>|null  $schema
     */
    public function schema(?string $schema): self
    {
        $this->schema = $schema;

        return $this;
    }

    public function sensitivity(Sensitivity $sensitivity): self
    {
        $this->sensitivity = $sensitivity;

        return $this;
    }

    /**
     * Entitlement codes this type can grant, e.g. ["A", "B", "C", "D", "BE"]. Empty means any.
     *
     * @param  list<string>  $codes
     */
    public function entitlements(array $codes): self
    {
        $this->entitlementCodes = $codes;

        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function getDefaultValidity(): ?DateInterval
    {
        return $this->defaultValidity === null ? null : new DateInterval($this->defaultValidity);
    }

    public function allowsOnlyOneInForcePerHolder(): bool
    {
        return $this->oneInForcePerHolder;
    }

    /**
     * @return class-string<AttributeSchema>|null
     */
    public function getSchema(): ?string
    {
        return $this->schema;
    }

    public function getSensitivity(): Sensitivity
    {
        return $this->sensitivity;
    }

    /**
     * @return list<string>
     */
    public function getEntitlementCodes(): array
    {
        return $this->entitlementCodes;
    }

    public function grantsEntitlement(string $code): bool
    {
        return $this->entitlementCodes === [] || in_array($code, $this->entitlementCodes, true);
    }
}
