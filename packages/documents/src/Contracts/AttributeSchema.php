<?php

declare(strict_types=1);

namespace AiNostra\Documents\Contracts;

/**
 * Validates the type-specific attributes of a document (a passport's MRZ, a diploma's
 * field of study). Attach it to a DocumentType; documents validates attributes against
 * it on every registration and update.
 */
interface AttributeSchema
{
    /**
     * Laravel validation rules for the attributes array, keyed by attribute name.
     *
     * @return array<string, mixed>
     */
    public function rules(): array;
}
