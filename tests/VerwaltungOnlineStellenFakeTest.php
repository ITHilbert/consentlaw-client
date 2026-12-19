<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Carbon\CarbonImmutable;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;
use ITHilbert\ConsentLaw\Exceptions\VerwaltungKonfliktException;
use ITHilbert\ConsentLaw\Verwaltung\FakeVerwaltung;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextStatus;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextVersion;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextVersionInhalt;
use ITHilbert\ConsentLaw\Verwaltung\Verwaltung;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Feature verwaltung/online-stellen – AK6: FakeVerwaltung::onlineStellen verhält sich
 * wie consentLaw (Entwurf → online, übrige Versionen des Typs → backup, sonst 409/404)
 * und merkt sich die Aufrufe in onlineGestellt().
 */
final class VerwaltungOnlineStellenFakeTest extends AppTestCase
{
    private const JETZT = '2026-12-19 10:15:00';

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::parse(self::JETZT));

        // Gegenprobe-Aufbau: Jede HTTP-Anfrage würde beantwortet und gezählt.
        $this->api(['*' => ['domains' => []]]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    // ── Hilfen ───────────────────────────────────────────────────────────────

    /** @param  array<int, list<string>>  $globaleFassung */
    private function fake(array $globaleFassung = []): FakeVerwaltung
    {
        $versionen = [
            'A' => RechtstextStatus::Online,
            'B' => RechtstextStatus::Entwurf,
            'C' => RechtstextStatus::Entwurf,
        ];

        $impressum = [];
        $inhalte = [];

        foreach ($versionen as $id => $status) {
            $impressum[] = new RechtstextVersion(versionId: $id, typ: 'impressum', status: $status, versionsbezeichnung: "Version {$id}");
            $inhalte[] = new RechtstextVersionInhalt(versionId: $id, typ: 'impressum', status: $status, versionsbezeichnung: "Version {$id}", inhalt: "<p>{$id}</p>");
        }

        $datenschutz = new RechtstextVersion(versionId: 'D', typ: 'datenschutz', status: RechtstextStatus::Entwurf, versionsbezeichnung: 'Version D');
        $inhalte[] = new RechtstextVersionInhalt(versionId: 'D', typ: 'datenschutz', status: RechtstextStatus::Entwurf, versionsbezeichnung: 'Version D', inhalt: '<p>D</p>');

        $fake = new FakeVerwaltung(
            rechtstexte: [12 => ['impressum' => $impressum, 'datenschutz' => [$datenschutz]]],
            inhalte: [12 => $inhalte],
            globaleFassung: $globaleFassung,
        );
        $this->app->instance(Verwaltung::class, $fake);

        return $fake;
    }

    /** @return array<string, RechtstextStatus> Status je Version-ID aus rechtstexte(12), alle Typen. */
    private static function statusListe(Verwaltung $verwaltung): array
    {
        $status = [];

        foreach ($verwaltung->rechtstexte(12) as $versionen) {
            foreach ($versionen as $version) {
                $status[$version->versionId] = $version->status;
            }
        }

        return $status;
    }

    /** @return array<string, array{int, string, string}> */
    public static function unbekannt(): array
    {
        return [
            'unbekannte Domain' => [99, 'impressum', 'B'],
            'unbekannter Typ' => [12, 'agb', 'B'],
            'unbekannte Version' => [12, 'impressum', 'X'],
            'Version eines anderen Typs' => [12, 'impressum', 'D'],
        ];
    }

    // ── Tests ────────────────────────────────────────────────────────────────

    // AK6
    public function test_entwurf_wird_online_und_die_uebrigen_versionen_des_typs_backup(): void
    {
        $verwaltung = $this->fake();

        $ergebnis = app(Verwaltung::class)->onlineStellen(12, 'impressum', 'B');

        $this->assertSame('B', $ergebnis->version->versionId);
        $this->assertSame(RechtstextStatus::Online, $ergebnis->version->status);
        $this->assertSame(self::JETZT, $ergebnis->version->onlineSeit?->format('Y-m-d H:i:s'));
        $this->assertNull($ergebnis->hinweis);
        $this->assertFalse($ergebnis->erbtGlobaleFassung());

        $this->assertEquals(
            ['A' => RechtstextStatus::Backup, 'B' => RechtstextStatus::Online, 'C' => RechtstextStatus::Backup, 'D' => RechtstextStatus::Entwurf],
            self::statusListe($verwaltung),
            'rechtstexte(12): B online, A und C backup, anderer Typ unverändert.',
        );
        $this->assertSame(self::JETZT, $verwaltung->rechtstexte(12)['impressum'][1]->onlineSeit?->format('Y-m-d H:i:s'));

        $this->assertSame(RechtstextStatus::Backup, $verwaltung->version(12, 'impressum', 'A')->status);
        $this->assertSame(RechtstextStatus::Online, $verwaltung->version(12, 'impressum', 'B')->status);
        $this->assertSame(self::JETZT, $verwaltung->version(12, 'impressum', 'B')->onlineSeit?->format('Y-m-d H:i:s'));
        $this->assertSame(RechtstextStatus::Backup, $verwaltung->version(12, 'impressum', 'C')->status);
        $this->assertSame(RechtstextStatus::Entwurf, $verwaltung->version(12, 'datenschutz', 'D')->status);
        $this->assertSame('<p>B</p>', $verwaltung->version(12, 'impressum', 'B')->inhalt, 'Inhalt bleibt erhalten.');

        $this->assertSame([['domainId' => 12, 'typ' => 'impressum', 'versionId' => 'B']], $verwaltung->onlineGestellt());
        $this->assertSame(0, $this->anzahlAufrufe(), 'Das Fake darf keine HTTP-Anfrage stellen.');
    }

    // AK6
    public function test_zweiter_aufruf_wirft_konflikt_und_aendert_nichts(): void
    {
        $verwaltung = $this->fake();
        $verwaltung->onlineStellen(12, 'impressum', 'B');
        $vorher = $verwaltung->rechtstexte(12);
        $inhaltVorher = $verwaltung->version(12, 'impressum', 'B');

        try {
            $verwaltung->onlineStellen(12, 'impressum', 'B');
            $this->fail('VerwaltungKonfliktException erwartet.');
        } catch (VerwaltungKonfliktException $e) {
            $this->assertSame(409, $e->status);
        }

        $this->assertEquals($vorher, $verwaltung->rechtstexte(12));
        $this->assertEquals($inhaltVorher, $verwaltung->version(12, 'impressum', 'B'));
        $this->assertCount(1, $verwaltung->onlineGestellt(), 'Der abgelehnte Aufruf zählt nicht als online gestellt.');
    }

    // AK6
    #[DataProvider('unbekannt')]
    public function test_unbekannte_domain_typ_oder_version_wirft_404_und_aendert_nichts(int $domainId, string $typ, string $versionId): void
    {
        $verwaltung = $this->fake();
        $vorher = $verwaltung->rechtstexte(12);

        try {
            $verwaltung->onlineStellen($domainId, $typ, $versionId);
            $this->fail('ConsentLawResponseException erwartet.');
        } catch (ConsentLawResponseException $e) {
            $this->assertSame(404, $e->status);
        }

        $this->assertEquals($vorher, $verwaltung->rechtstexte(12));
        $this->assertSame([], $verwaltung->onlineGestellt());
    }

    // AK6
    public function test_mit_globaler_fassung_liefert_das_fake_einen_hinweis(): void
    {
        $verwaltung = $this->fake(globaleFassung: [12 => ['impressum']]);

        $ergebnis = $verwaltung->onlineStellen(12, 'impressum', 'B');

        $this->assertNotNull($ergebnis->hinweis);
        $this->assertNotSame('', trim($ergebnis->hinweis));
        $this->assertTrue($ergebnis->erbtGlobaleFassung());
        $this->assertSame(RechtstextStatus::Online, $ergebnis->version->status);

        // Gegenprobe: anderer Typ derselben Domain erbt nicht.
        $andererTyp = $verwaltung->onlineStellen(12, 'datenschutz', 'D');
        $this->assertNull($andererTyp->hinweis);
    }
}
