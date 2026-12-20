<?php

declare(strict_types=1);

namespace AiNostra\Persons;

use InvalidArgumentException;
use JsonSerializable;

/**
 * A person's name as written in one script. Immutable; normalization and transliteration
 * come later in a person-names package.
 */
final readonly class PersonName implements JsonSerializable
{
    public ?string $given;

    public ?string $family;

    public ?string $patronymic;

    /**
     * @param  string|null  $locale  BCP 47 tag of the script/language, e.g. "ka" or "ka-Latn"
     */
    public function __construct(
        ?string $given,
        ?string $family = null,
        ?string $patronymic = null,
        public ?string $locale = null,
    ) {
        $this->given = self::clean($given);
        $this->family = self::clean($family);
        $this->patronymic = self::clean($patronymic);

        if ($this->given === null && $this->family === null) {
            throw new InvalidArgumentException('A name needs a given or a family name.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $string = static fn (string $key): ?string => isset($data[$key]) && is_scalar($data[$key]) ? (string) $data[$key] : null;

        return new self($string('given'), $string('family'), $string('patronymic'), $string('locale'));
    }

    /**
     * "Given Patronymic Family", skipping empty parts.
     */
    public function full(): string
    {
        return implode(' ', array_filter([$this->given, $this->patronymic, $this->family], static fn (?string $part): bool => $part !== null));
    }

    /**
     * Lower-case, single-spaced form used for duplicate lookup.
     */
    public static function normalize(?string $part): string
    {
        return mb_strtolower(self::clean($part) ?? '');
    }

    public function equals(self $other): bool
    {
        return $this->given === $other->given
            && $this->family === $other->family
            && $this->patronymic === $other->patronymic
            && $this->locale === $other->locale;
    }

    /**
     * @return array{given: string|null, family: string|null, patronymic: string|null, locale: string|null}
     */
    public function jsonSerialize(): array
    {
        return ['given' => $this->given, 'family' => $this->family, 'patronymic' => $this->patronymic, 'locale' => $this->locale];
    }

    public function __toString(): string
    {
        return $this->full();
    }

    private static function clean(?string $part): ?string
    {
        $part = $part === null ? null : trim((string) preg_replace('/\s+/u', ' ', $part));

        return $part === '' ? null : $part;
    }
}
