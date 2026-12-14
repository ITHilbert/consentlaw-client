<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Support;

/**
 * Einzige Stelle, die den konfigurierten `consentlaw.token` liest: getrimmt, leer = nicht gesetzt.
 */
final class Token
{
    public static function aus(mixed $wert): ?string
    {
        if (! is_string($wert)) {
            return null;
        }

        $token = trim($wert);

        return $token === '' ? null : $token;
    }
}
