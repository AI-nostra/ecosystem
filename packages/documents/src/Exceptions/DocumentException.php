<?php

declare(strict_types=1);

namespace AiNostra\Documents\Exceptions;

use RuntimeException;

final class DocumentException extends RuntimeException
{
    public static function unknownType(string $code): self
    {
        return new self(sprintf('Unknown document type "%s". Register it with Documents::types()->register().', $code));
    }

    public static function unsavedModel(string $class): self
    {
        return new self(sprintf('Save the %s before linking it to a document.', $class));
    }

    public static function noHolder(): self
    {
        return new self('A document needs at least one subject.');
    }

    public static function alreadyInForce(string $type, string $existingId): self
    {
        return new self(sprintf('The holder already has a %s in force (document %s). Replace or revoke it first.', $type, $existingId));
    }

    public static function entitlementNotGranted(string $type, string $code): self
    {
        return new self(sprintf('A %s cannot grant the entitlement "%s".', $type, $code));
    }

    public static function suspensionNeedsEnd(): self
    {
        return new self('A suspension needs an end date in the future.');
    }

    public static function notInForce(string $id): self
    {
        return new self(sprintf('Document %s is not in force.', $id));
    }

    public static function selfRelation(): self
    {
        return new self('A document cannot be related to itself.');
    }

    public static function checksumMismatch(int $fileId): self
    {
        return new self(sprintf('The stored contents of document file %d do not match its checksum.', $fileId));
    }
}
