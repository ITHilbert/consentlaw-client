<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;

/**
 * Verwaltung für Tests der Apps: liefert vorgegebene Daten ohne HTTP.
 * Unbekannte Domain oder Version → ConsentLawResponseException mit Status 404 (wie die API).
 *
 *     $this->app->instance(Verwaltung::class, new FakeVerwaltung(domains: [...], rechtstexte: [...], inhalte: [...]));
 */
final readonly class FakeVerwaltung implements Verwaltung
{
    /**
     * @param  list<VerwaltungDomain>  $domains
     * @param  array<int, array<string, list<RechtstextVersion>>>  $rechtstexte  je Domain-ID
     * @param  array<int, list<RechtstextVersionInhalt>>  $inhalte  je Domain-ID
     */
    public function __construct(
        private array $domains = [],
        private array $rechtstexte = [],
        private array $inhalte = [],
    ) {}

    public function domains(): array
    {
        return $this->domains;
    }

    public function rechtstexte(int $domainId): array
    {
        return $this->rechtstexte[$domainId] ?? throw self::nichtGefunden();
    }

    public function version(int $domainId, string $typ, string $versionId): RechtstextVersionInhalt
    {
        foreach ($this->inhalte[$domainId] ?? [] as $inhalt) {
            if ($inhalt->typ === $typ && $inhalt->versionId === $versionId) {
                return $inhalt;
            }
        }

        throw self::nichtGefunden();
    }

    private static function nichtGefunden(): ConsentLawResponseException
    {
        return new ConsentLawResponseException('consentLaw-Verwaltung (Fake): nicht gefunden.', 404);
    }
}
