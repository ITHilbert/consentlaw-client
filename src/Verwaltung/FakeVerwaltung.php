<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

use Carbon\CarbonImmutable;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;
use ITHilbert\ConsentLaw\Exceptions\VerwaltungKonfliktException;

/**
 * Verwaltung für Tests der Apps: liefert vorgegebene Daten ohne HTTP.
 * Unbekannte Domain oder Version → ConsentLawResponseException mit Status 404 (wie die API).
 *
 * onlineStellen() verhält sich wie consentLaw: Entwurf → `online` (onlineSeit = jetzt), alle
 * übrigen Versionen desselben Typs der Domain → `backup`; sichtbar in rechtstexte() und version().
 * Version nicht `entwurf` → VerwaltungKonfliktException ohne Änderung.
 *
 *     $this->app->instance(Verwaltung::class, new FakeVerwaltung(domains: [...], rechtstexte: [...], inhalte: [...]));
 */
final class FakeVerwaltung implements Verwaltung
{
    /** @var list<array{domainId: int, typ: string, versionId: string}> */
    private array $onlineGestellt = [];

    /**
     * @param  list<VerwaltungDomain>  $domains
     * @param  array<int, array<string, list<RechtstextVersion>>>  $rechtstexte  je Domain-ID
     * @param  array<int, list<RechtstextVersionInhalt>>  $inhalte  je Domain-ID
     * @param  array<int, list<string>>  $globaleFassung  je Domain-ID die Typen, die die globale Fassung erben
     */
    public function __construct(
        private array $domains = [],
        private array $rechtstexte = [],
        private array $inhalte = [],
        private array $globaleFassung = [],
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

    public function onlineStellen(int $domainId, string $typ, string $versionId): OnlineGestellteVersion
    {
        $ziel = null;

        foreach ($this->rechtstexte[$domainId][$typ] ?? [] as $version) {
            if ($version->versionId === $versionId) {
                $ziel = $version;
            }
        }

        if ($ziel === null) {
            throw self::nichtGefunden();
        }

        if ($ziel->status !== RechtstextStatus::Entwurf) {
            throw new VerwaltungKonfliktException(
                'consentLaw-Verwaltung (Fake): Die Version ist nicht im Status entwurf.',
                409,
                'Die Version ist nicht im Status entwurf.',
            );
        }

        $jetzt = CarbonImmutable::now();

        $this->rechtstexte[$domainId][$typ] = array_map(
            static fn (RechtstextVersion $v): RechtstextVersion => $v->versionId === $versionId
                ? self::alsVersion($v, RechtstextStatus::Online, $jetzt)
                : self::alsVersion($v, RechtstextStatus::Backup, $v->onlineSeit),
            $this->rechtstexte[$domainId][$typ],
        );

        $this->inhalte[$domainId] = array_map(
            static fn (RechtstextVersionInhalt $i): RechtstextVersionInhalt => match (true) {
                $i->typ !== $typ => $i,
                $i->versionId === $versionId => self::alsInhalt($i, RechtstextStatus::Online, $jetzt),
                default => self::alsInhalt($i, RechtstextStatus::Backup, $i->onlineSeit),
            },
            $this->inhalte[$domainId] ?? [],
        );

        $this->onlineGestellt[] = ['domainId' => $domainId, 'typ' => $typ, 'versionId' => $versionId];

        $hinweis = in_array($typ, $this->globaleFassung[$domainId] ?? [], true)
            ? "Die Domain nutzt für {$typ} die globale Fassung; die Version wird erst ausgeliefert, wenn die Domain eine eigene Fassung nutzt."
            : null;

        return new OnlineGestellteVersion(self::alsVersion($ziel, RechtstextStatus::Online, $jetzt), $hinweis);
    }

    /**
     * Aufrufe von onlineStellen(), die eine Version online gestellt haben, in Reihenfolge.
     *
     * @return list<array{domainId: int, typ: string, versionId: string}>
     */
    public function onlineGestellt(): array
    {
        return $this->onlineGestellt;
    }

    private static function alsVersion(RechtstextVersion $v, RechtstextStatus $status, ?CarbonImmutable $onlineSeit): RechtstextVersion
    {
        return new RechtstextVersion(
            versionId: $v->versionId,
            typ: $v->typ,
            status: $status,
            versionsbezeichnung: $v->versionsbezeichnung,
            erstelltAm: $v->erstelltAm,
            geaendertAm: $v->geaendertAm,
            onlineSeit: $onlineSeit,
        );
    }

    private static function alsInhalt(RechtstextVersionInhalt $i, RechtstextStatus $status, ?CarbonImmutable $onlineSeit): RechtstextVersionInhalt
    {
        return new RechtstextVersionInhalt(
            versionId: $i->versionId,
            typ: $i->typ,
            status: $status,
            versionsbezeichnung: $i->versionsbezeichnung,
            inhalt: $i->inhalt,
            erstelltAm: $i->erstelltAm,
            geaendertAm: $i->geaendertAm,
            onlineSeit: $onlineSeit,
        );
    }

    private static function nichtGefunden(): ConsentLawResponseException
    {
        return new ConsentLawResponseException('consentLaw-Verwaltung (Fake): nicht gefunden.', 404);
    }
}
