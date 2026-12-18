<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Carbon\CarbonImmutable;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextStatus;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextVersion;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextVersionInhalt;

/**
 * Feature verwaltung/lesen – AK10 und AK11: Datum je Rechtstext-Version (Task #4296).
 */
final class VerwaltungDatumTest extends AppTestCase
{
    use VerwaltungTestHilfe;

    private const ZEITEN = [
        'erstellt_am' => '2026-12-01T09:15:00+01:00',
        'geaendert_am' => '2026-12-10T14:30:05+00:00',
        'online_seit' => '2026-12-11T08:00:00+01:00',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->verwaltungEinrichten();
    }

    // AK10
    public function test_rechtstexte_liefert_datum_je_version(): void
    {
        $payload = self::rechtstextePayload();
        $payload['rechtstexte']['impressum'][0] += self::ZEITEN;
        $payload['rechtstexte']['impressum'][1] += [...self::ZEITEN, 'online_seit' => null];
        $this->verwaltungsApi(['/domains/12/rechtstexte' => $payload]);

        [$online, $entwurf] = $this->verwaltung()->rechtstexte(12)['impressum'];

        $this->assertZeiten($online);
        $this->assertInstanceOf(CarbonImmutable::class, $entwurf->erstelltAm);
        $this->assertNull($entwurf->onlineSeit);
    }

    // AK10
    public function test_version_liefert_datum(): void
    {
        $this->verwaltungsApi(['/domains/12/rechtstexte/impressum/uuid-1' => self::versionPayload() + self::ZEITEN]);

        $this->assertZeiten($this->verwaltung()->version(12, 'impressum', 'uuid-1'));
    }

    // AK10
    public function test_kein_datum_wirft_response_exception(): void
    {
        $this->verwaltungsApi(['*' => [...self::versionPayload(), ...self::ZEITEN, 'geaendert_am' => 'kein Datum']]);

        $this->expectException(ConsentLawResponseException::class);
        $this->expectExceptionMessage('geaendert_am');

        $this->verwaltung()->version(12, 'impressum', 'uuid-1');
    }

    // AK10
    public function test_falscher_typ_wirft_response_exception(): void
    {
        $this->verwaltungsApi(['*' => [...self::versionPayload(), 'erstellt_am' => 1765000000]]);

        $this->expectException(ConsentLawResponseException::class);

        $this->verwaltung()->version(12, 'impressum', 'uuid-1');
    }

    // AK11
    public function test_ohne_datumsfelder_ist_alles_null(): void
    {
        $this->verwaltungsApi([
            '/domains/12/rechtstexte' => self::rechtstextePayload(),
            '/domains/12/rechtstexte/impressum/uuid-1' => self::versionPayload(),
        ]);

        $version = $this->verwaltung()->rechtstexte(12)['impressum'][0];
        $inhalt = $this->verwaltung()->version(12, 'impressum', 'uuid-1');

        foreach ([$version, $inhalt] as $objekt) {
            $this->assertNull($objekt->erstelltAm);
            $this->assertNull($objekt->geaendertAm);
            $this->assertNull($objekt->onlineSeit);
        }
    }

    // AK11
    public function test_konstruktoren_ohne_neue_parameter_bleiben_gueltig(): void
    {
        $version = new RechtstextVersion(versionId: 'v1', typ: 'impressum', status: RechtstextStatus::Online, versionsbezeichnung: null);
        $inhalt = new RechtstextVersionInhalt('v1', 'impressum', RechtstextStatus::Online, null, '<h1>x</h1>');

        $this->assertNull($version->erstelltAm);
        $this->assertNull($inhalt->onlineSeit);
    }

    private function assertZeiten(RechtstextVersion|RechtstextVersionInhalt $objekt): void
    {
        $this->assertInstanceOf(CarbonImmutable::class, $objekt->erstelltAm);
        $this->assertInstanceOf(CarbonImmutable::class, $objekt->geaendertAm);
        $this->assertInstanceOf(CarbonImmutable::class, $objekt->onlineSeit);
        $this->assertTrue($objekt->erstelltAm->equalTo(CarbonImmutable::parse(self::ZEITEN['erstellt_am'])));
        $this->assertTrue($objekt->geaendertAm->equalTo(CarbonImmutable::parse(self::ZEITEN['geaendert_am'])));
        $this->assertTrue($objekt->onlineSeit->equalTo(CarbonImmutable::parse(self::ZEITEN['online_seit'])));
        $this->assertSame('2026-12-01T08:15:00+00:00', $objekt->erstelltAm->utc()->toIso8601String());
    }
}
