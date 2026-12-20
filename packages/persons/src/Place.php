<?php

declare(strict_types=1);

namespace AiNostra\Persons;

use InvalidArgumentException;
use JsonSerializable;

/**
 * Where something happened. The country is an ISO 3166-1 alpha-2 code, or an ISO 3166-3
 * four-letter code for a country that no longer exists (e.g. "SUHH" for the Soviet Union).
 */
final readonly class Place implements JsonSerializable
{
    public string $country;

    public function __construct(
        string $country,
        public ?string $region = null,
        public ?string $city = null,
    ) {
        $country = strtoupper(trim($country));

        if (preg_match('/^[A-Z]{2}([A-Z]{2})?$/', $country) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not an ISO 3166 country code.', $country));
        }

        $this->country = $country;
    }

    public static function country(string $code): self
    {
        return new self($code);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $string = static fn (string $key): ?string => isset($data[$key]) && is_scalar($data[$key]) ? (string) $data[$key] : null;

        return new self($string('country') ?? '', $string('region'), $string('city'));
    }

    public function isHistorical(): bool
    {
        return strlen($this->country) === 4;
    }

    /**
     * @return array{country: string, region: string|null, city: string|null}
     */
    public function jsonSerialize(): array
    {
        return ['country' => $this->country, 'region' => $this->region, 'city' => $this->city];
    }

    public function __toString(): string
    {
        return implode(', ', array_filter([$this->city, $this->region, $this->country], static fn (?string $part): bool => $part !== null && $part !== ''));
    }
}
