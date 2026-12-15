<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Data;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

/**
 * Eine Kundenstimme aus consentLaw (`GET /api/testimonials/{token}`).
 */
final readonly class Testimonial
{
    public function __construct(
        /** Typ wie von der API geliefert (int oder string). */
        public int|string $id,
        public string $name,
        public ?string $firma,
        public string $text,
        /** 1–5; andere Werte werden zu null. */
        public ?int $sterne,
        public ?CarbonImmutable $datum,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromApi(array $payload): self
    {
        $id = $payload['id'] ?? '';

        return new self(
            id: is_int($id) ? $id : (string) $id,
            name: (string) ($payload['name'] ?? ''),
            firma: self::nullableString($payload['firma'] ?? null),
            text: (string) ($payload['text'] ?? ''),
            sterne: self::sterne($payload['sterne'] ?? null),
            datum: self::datum($payload['datum'] ?? null),
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function sterne(mixed $value): ?int
    {
        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            return null;
        }

        $sterne = (int) $value;

        return $sterne >= 1 && $sterne <= 5 ? $sterne : null;
    }

    private static function datum(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $datum = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (InvalidFormatException) {
            return null;
        }

        if ($datum === null || $datum->format('Y-m-d') !== $value) {
            return null;
        }

        return $datum;
    }
}
