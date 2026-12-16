<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;

/** Status einer Rechtstext-Version in consentLaw. */
enum RechtstextStatus: string
{
    case Online = 'online';
    case Entwurf = 'entwurf';
    case Backup = 'backup';

    /** Unbekannter Status → Exception statt stiller Annahme. */
    public static function ausApi(mixed $wert): self
    {
        $status = is_string($wert) ? self::tryFrom($wert) : null;

        if ($status === null) {
            throw new ConsentLawResponseException('consentLaw-Verwaltung lieferte einen unbekannten Status.');
        }

        return $status;
    }
}
