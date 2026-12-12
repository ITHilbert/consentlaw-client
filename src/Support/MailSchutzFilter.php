<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Support;

use ReflectionMethod;

/**
 * Optionaler E-Mail-Schutz für das Dokument-HTML (Spec mail-schutz): Ist
 * `consentlaw.mail_schutz.aktiv` gesetzt und hat die Klasse aus
 * `consentlaw.mail_schutz.klasse` eine öffentliche statische Methode `html`,
 * läuft das HTML durch sie. Sonst bleibt es unverändert – laravel-kit ist
 * keine harte Abhängigkeit.
 */
final class MailSchutzFilter
{
    public static function anwenden(string $html): string
    {
        if (! (bool) config('consentlaw.mail_schutz.aktiv', false)) {
            return $html;
        }

        $klasse = config('consentlaw.mail_schutz.klasse');

        if (! is_string($klasse) || $klasse === '' || ! class_exists($klasse) || ! method_exists($klasse, 'html')) {
            return $html;
        }

        $methode = new ReflectionMethod($klasse, 'html');

        if (! $methode->isStatic() || ! $methode->isPublic()) {
            return $html;
        }

        return (string) $klasse::html($html);
    }
}
