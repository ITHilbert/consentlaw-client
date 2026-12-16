<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawUnavailableException;
use ITHilbert\ConsentLaw\Exceptions\MissingTokenException;
use ITHilbert\ConsentLaw\Exceptions\VerwaltungZugriffVerweigertException;

/**
 * Lesender Zugriff auf die Verwaltung eines consentLaw-Kontos (Domains, Rechtstext-Versionen).
 *
 * Kein Cache, kein Fallback: Jeder Aufruf zeigt den aktuellen Stand, Fehler kommen als Exception.
 */
interface Verwaltung
{
    /**
     * @return list<VerwaltungDomain>
     *
     * @throws MissingTokenException|VerwaltungZugriffVerweigertException|ConsentLawResponseException|ConsentLawUnavailableException
     */
    public function domains(): array;

    /**
     * Versionen je Rechtstext-Typ, älteste zuerst; Typ ohne Version = leere Liste.
     *
     * @return array<string, list<RechtstextVersion>>
     *
     * @throws MissingTokenException|VerwaltungZugriffVerweigertException|ConsentLawResponseException|ConsentLawUnavailableException
     */
    public function rechtstexte(int $domainId): array;

    /**
     * @throws MissingTokenException|VerwaltungZugriffVerweigertException|ConsentLawResponseException|ConsentLawUnavailableException
     */
    public function version(int $domainId, string $typ, string $versionId): RechtstextVersionInhalt;
}
