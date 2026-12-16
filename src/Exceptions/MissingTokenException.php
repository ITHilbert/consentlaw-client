<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Exceptions;

/** In der Konfiguration ist kein CONSENTLAW_TOKEN (bzw. CONSENTLAW_VERWALTUNG_TOKEN) gesetzt. */
final class MissingTokenException extends ConsentLawException
{
    public static function make(): self
    {
        return new self(
            'Kein consentLaw-Token konfiguriert. Bitte CONSENTLAW_TOKEN in der .env setzen '
            .'(Token findest du in consentLaw unter Domain → Integration & Setup).'
        );
    }

    public static function fuerVerwaltung(): self
    {
        return new self(
            'Kein Verwaltungs-Token konfiguriert. Bitte CONSENTLAW_VERWALTUNG_TOKEN in der .env setzen '
            .'(Token erzeugt consentLaw per php artisan consentlaw:verwaltung-token <e-mail>).'
        );
    }
}
