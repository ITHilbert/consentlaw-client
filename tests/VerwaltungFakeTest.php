<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;
use ITHilbert\ConsentLaw\Verwaltung\FakeVerwaltung;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextStatus;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextVersion;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextVersionInhalt;
use ITHilbert\ConsentLaw\Verwaltung\Verwaltung;
use ITHilbert\ConsentLaw\Verwaltung\VerwaltungDomain;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Feature verwaltung/lesen – AK6: FakeVerwaltung für App-Tests (im Container anstelle
 * von Verwaltung), liefert vorgegebene Daten ohne HTTP; Unbekanntes → 404.
 */
final class VerwaltungFakeTest extends AppTestCase
{
    private VerwaltungDomain $domain;

    private RechtstextVersion $online;

    private RechtstextVersion $entwurf;

    private RechtstextVersionInhalt $inhalt;

    protected function setUp(): void
    {
        parent::setUp();

        // Gegenprobe-Aufbau: Jede HTTP-Anfrage würde beantwortet und gezählt.
        $this->api(['*' => ['domains' => []]]);

        $this->domain = new VerwaltungDomain(id: 12, domain: 'https://kanzlei-beispiel.de', name: null, rechtsrahmen: 'DE');
        $this->online = new RechtstextVersion(versionId: 'uuid-1', typ: 'impressum', status: RechtstextStatus::Online, versionsbezeichnung: 'Version 1');
        $this->entwurf = new RechtstextVersion(versionId: 'uuid-2', typ: 'impressum', status: RechtstextStatus::Entwurf, versionsbezeichnung: 'Version 2');
        $this->inhalt = new RechtstextVersionInhalt(
            versionId: 'uuid-2',
            typ: 'impressum',
            status: RechtstextStatus::Entwurf,
            versionsbezeichnung: 'Version 2',
            inhalt: '<h1>Impressum</h1>',
        );

        $this->app->instance(Verwaltung::class, new FakeVerwaltung(
            domains: [$this->domain],
            rechtstexte: [12 => ['impressum' => [$this->online, $this->entwurf], 'datenschutz' => []]],
            inhalte: [12 => [$this->inhalt]],
        ));
    }

    /** @return array<string, array{string, string, string}> */
    public static function unbekannt(): array
    {
        return [
            'rechtstexte – unbekannte Domain' => ['rechtstexte', '99', ''],
            'version – unbekannte Domain' => ['version', '99', 'uuid-2'],
            'version – unbekannte Version' => ['version', '12', 'uuid-9'],
            'version – Version ohne Inhalt' => ['version', '12', 'uuid-1'],
        ];
    }

    // AK6
    public function test_fake_liefert_die_vorgegebenen_daten_ohne_http(): void
    {
        $verwaltung = app(Verwaltung::class);

        $this->assertInstanceOf(FakeVerwaltung::class, $verwaltung);
        $this->assertEquals([$this->domain], $verwaltung->domains());
        $this->assertEquals(['impressum' => [$this->online, $this->entwurf], 'datenschutz' => []], $verwaltung->rechtstexte(12));
        $this->assertEquals($this->inhalt, $verwaltung->version(12, 'impressum', 'uuid-2'));
        $this->assertSame(0, $this->anzahlAufrufe(), 'Das Fake darf keine HTTP-Anfrage stellen.');
    }

    // AK6
    #[DataProvider('unbekannt')]
    public function test_unbekannte_domain_oder_version_wirft_404(string $methode, string $domainId, string $versionId): void
    {
        $verwaltung = app(Verwaltung::class);

        try {
            $methode === 'rechtstexte'
                ? $verwaltung->rechtstexte((int) $domainId)
                : $verwaltung->version((int) $domainId, 'impressum', $versionId);
            $this->fail('ConsentLawResponseException erwartet.');
        } catch (ConsentLawResponseException $e) {
            $this->assertSame(404, $e->status);
        }

        $this->assertSame(0, $this->anzahlAufrufe());
    }
}
