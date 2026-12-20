<?php

declare(strict_types=1);

namespace AiNostra\Documents\Types;

use AiNostra\Documents\Exceptions\DocumentException;

/**
 * The catalog of document types. Each package registers its own types from its service
 * provider; documents itself ships only subject-neutral types.
 */
final class DocumentTypeRegistry
{
    /** @var array<string, DocumentType> */
    private array $types = [];

    public function __construct()
    {
        $this->register(DocumentType::make('power_of_attorney', 'Power of attorney', DocumentCategory::Legal));
        $this->register(DocumentType::make('contract', 'Contract', DocumentCategory::Contracts));
        $this->register(DocumentType::make('translation', 'Certified translation', DocumentCategory::Legal));
        $this->register(DocumentType::make('apostille', 'Apostille', DocumentCategory::Legal));
    }

    public function register(DocumentType $type): DocumentType
    {
        $this->types[$type->code] = $type;

        return $type;
    }

    public function has(string $code): bool
    {
        return isset($this->types[$code]);
    }

    public function get(string $code): DocumentType
    {
        return $this->types[$code] ?? throw DocumentException::unknownType($code);
    }

    /**
     * @return array<string, DocumentType>
     */
    public function all(): array
    {
        return $this->types;
    }

    /**
     * @return array<string, DocumentType>
     */
    public function inCategory(DocumentCategory $category): array
    {
        return array_filter($this->types, static fn (DocumentType $type): bool => $type->category === $category);
    }

    /**
     * Types for one country plus the universal ones.
     *
     * @return array<string, DocumentType>
     */
    public function forCountry(string $country): array
    {
        $country = strtoupper($country);

        return array_filter($this->types, static fn (DocumentType $type): bool => in_array($type->getCountry(), [null, $country], true));
    }
}
