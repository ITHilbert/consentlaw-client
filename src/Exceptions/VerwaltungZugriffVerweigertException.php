<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Exceptions;

/**
 * consentLaw verweigert den Zugriff auf die Verwaltung (401 = Token ungültig,
 * 403 = Token ohne Fähigkeit `verwaltung:lesen`).
 */
final class VerwaltungZugriffVerweigertException extends ConsentLawException
{
    public function __construct(string $message, public readonly int $status)
    {
        parent::__construct($message);
    }
}
