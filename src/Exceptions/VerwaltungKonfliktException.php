<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Exceptions;

/**
 * consentLaw lehnt eine schreibende Verwaltungs-Aktion mit 409 ab (z. B. Version nicht
 * im Status `entwurf`, Rechtsrahmen nicht abgedeckt). `grund` ist die Meldung der API,
 * ohne Token und auf höchstens 300 Zeichen gekürzt.
 */
final class VerwaltungKonfliktException extends ConsentLawException
{
    public function __construct(
        string $message,
        public readonly int $status = 409,
        public readonly ?string $grund = null,
    ) {
        parent::__construct($message);
    }
}
