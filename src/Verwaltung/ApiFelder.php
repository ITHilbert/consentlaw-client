<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;

/**
 * Liest Felder aus Antworten der Verwaltungs-API; fehlt ein Pflichtfeld oder passt
 * der Typ nicht, gibt es eine ConsentLawResponseException (nie stille Annahmen).
 *
 * @internal
 */
final class ApiFelder
{
    /** @param  array<mixed>  $daten */
    public static function pflicht(array $daten, string $feld): mixed
    {
        if (! array_key_exists($feld, $daten)) {
            throw self::fehler($feld);
        }

        return $daten[$feld];
    }

    /** @param  array<mixed>  $daten */
    public static function text(array $daten, string $feld): string
    {
        $wert = self::pflicht($daten, $feld);

        if (! is_string($wert)) {
            throw self::fehler($feld);
        }

        return $wert;
    }

    /** Optionales Feld: fehlt es oder ist es null, gilt null. @param  array<mixed>  $daten */
    public static function textOderNull(array $daten, string $feld): ?string
    {
        $wert = $daten[$feld] ?? null;

        if ($wert !== null && ! is_string($wert)) {
            throw self::fehler($feld);
        }

        return $wert;
    }

    /** Optionales Datum (ISO 8601): fehlt es oder ist es null, gilt null. @param  array<mixed>  $daten */
    public static function datumOderNull(array $daten, string $feld): ?CarbonImmutable
    {
        $wert = self::textOderNull($daten, $feld);

        if ($wert === null) {
            return null;
        }

        foreach (['Y-m-d\\TH:i:sP', 'Y-m-d\\TH:i:s.uP'] as $format) {
            try {
                $datum = CarbonImmutable::createFromFormat($format, $wert);
            } catch (InvalidArgumentException) {
                continue;
            }

            if ($datum instanceof CarbonImmutable) {
                return $datum;
            }
        }

        throw self::fehler($feld);
    }

    /** @param  array<mixed>  $daten */
    public static function ganzzahl(array $daten, string $feld): int
    {
        $wert = self::pflicht($daten, $feld);

        if (is_string($wert) && ctype_digit($wert)) {
            return (int) $wert;
        }

        if (! is_int($wert)) {
            throw self::fehler($feld);
        }

        return $wert;
    }

    /**
     * @param  array<mixed>  $daten
     * @return array<mixed>
     */
    public static function liste(array $daten, string $feld): array
    {
        $wert = self::pflicht($daten, $feld);

        if (! is_array($wert)) {
            throw self::fehler($feld);
        }

        return $wert;
    }

    /** @return array<mixed> */
    public static function eintrag(mixed $wert, string $feld): array
    {
        if (! is_array($wert)) {
            throw self::fehler($feld);
        }

        return $wert;
    }

    private static function fehler(string $feld): ConsentLawResponseException
    {
        return new ConsentLawResponseException("consentLaw-Verwaltung lieferte eine Antwort ohne gültiges Feld „{$feld}“.");
    }
}
