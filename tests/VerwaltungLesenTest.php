<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Error;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextStatus;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextVersion;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextVersionInhalt;
use ITHilbert\ConsentLaw\Verwaltung\VerwaltungDomain;

/**
 * Feature verwaltung/lesen – AK1 bis AK3: Domains, Versionen, eine Version lesen.
 * Echte Verdrahtung (Provider → HttpVerwaltung), nur der HTTP-Client ist ein Fake.
 */
final class VerwaltungLesenTest extends AppTestCase
{
    use VerwaltungTestHilfe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verwaltungEinrichten();
    }

    // AK1
    public function test_domains_ruft_den_endpunkt_mit_bearer_token_und_json_auf(): void
    {
        $this->verwaltungsApi(['/domains' => self::domainsPayload()]);

        $this->verwaltung()->domains();

        $this->assertCount(1, $this->anfragen);
        $anfrage = $this->anfragen[0];
        $this->assertSame('GET', $anfrage->method());
        $this->assertSame(self::BASIS.'/api/v1/verwaltung/domains', $anfrage->url());
        $this->assertSame(['Bearer '.self::VERWALTUNGS_TOKEN], $anfrage->header('Authorization'));
        $this->assertContains('application/json', $anfrage->header('Accept'));
        $this->assertStringNotContainsString(self::VERWALTUNGS_TOKEN, $anfrage->url(), 'Token nur im Header, nie in der URL.');
    }

    // AK1
    public function test_domains_liefert_datenobjekte_in_der_reihenfolge_der_api_auch_mit_null(): void
    {
        $this->verwaltungsApi(['/domains' => self::domainsPayload()]);

        $domains = $this->verwaltung()->domains();

        $this->assertCount(2, $domains);
        $this->assertSame([0, 1], array_keys($domains), 'Liste, keine Map.');
        $this->assertContainsOnlyInstancesOf(VerwaltungDomain::class, $domains);
        $this->assertSame(
            [[12, 'https://kanzlei-beispiel.de', 'Kanzlei Beispiel', 'DE'], [15, 'https://kanzlei-beispiel.at', null, null]],
            array_map(static fn (VerwaltungDomain $d): array => [$d->id, $d->domain, $d->name, $d->rechtsrahmen], $domains),
        );
    }

    // AK1 (Regel: kein Cache, unveränderliche Datenobjekte)
    public function test_domains_fragt_jedes_mal_neu_und_liefert_unveraenderliche_objekte(): void
    {
        $this->verwaltungsApi(['/domains' => self::domainsPayload()]);

        $this->verwaltung()->domains();
        $domains = $this->verwaltung()->domains();

        $this->assertCount(2, $this->anfragen, 'Kein Cache: jeder Aufruf zeigt den aktuellen Stand.');

        $this->expectException(Error::class);
        $domains[0]->name = 'geändert'; // @phpstan-ignore-line
    }

    // AK2
    public function test_rechtstexte_liefert_je_typ_versionen_mit_status_enum(): void
    {
        $this->verwaltungsApi(['/domains/12/rechtstexte' => self::rechtstextePayload()]);

        $rechtstexte = $this->verwaltung()->rechtstexte(12);

        $this->assertSame(self::BASIS.'/api/v1/verwaltung/domains/12/rechtstexte', $this->anfragen[0]->url());
        $this->assertSame(['Bearer '.self::VERWALTUNGS_TOKEN], $this->anfragen[0]->header('Authorization'));
        $this->assertSame(['impressum', 'datenschutz'], array_keys($rechtstexte));
        $this->assertSame([], $rechtstexte['datenschutz']);
        $this->assertContainsOnlyInstancesOf(RechtstextVersion::class, $rechtstexte['impressum']);
        $this->assertSame(
            [
                ['uuid-1', 'impressum', RechtstextStatus::Online, 'Version 1'],
                ['uuid-2', 'impressum', RechtstextStatus::Entwurf, 'Version 2'],
            ],
            array_map(
                static fn (RechtstextVersion $v): array => [$v->versionId, $v->typ, $v->status, $v->versionsbezeichnung],
                $rechtstexte['impressum'],
            ),
        );
    }

    // AK3
    public function test_version_liefert_metadaten_und_inhalt_unveraendert(): void
    {
        $html = "<h1>Impressum</h1>\n<p>Müller &amp; Söhne &lt;GmbH&gt;</p><script>x()</script>";
        $this->verwaltungsApi(['/domains/12/rechtstexte/impressum/uuid-1' => self::versionPayload($html)]);

        $version = $this->verwaltung()->version(12, 'impressum', 'uuid-1');

        $this->assertSame(self::BASIS.'/api/v1/verwaltung/domains/12/rechtstexte/impressum/uuid-1', $this->anfragen[0]->url());
        $this->assertInstanceOf(RechtstextVersionInhalt::class, $version);
        $this->assertSame('uuid-1', $version->versionId);
        $this->assertSame('impressum', $version->typ);
        $this->assertSame(RechtstextStatus::Backup, $version->status);
        $this->assertSame('Version 1', $version->versionsbezeichnung);
        $this->assertSame($html, $version->inhalt);
    }

    // AK3
    public function test_version_kodiert_typ_und_version_in_der_url(): void
    {
        $this->verwaltungsApi(['*' => self::versionPayload()]);

        $this->verwaltung()->version(12, 'imp/ressum', 'a/b?c#d');

        $this->assertSame(
            self::BASIS.'/api/v1/verwaltung/domains/12/rechtstexte/imp%2Fressum/a%2Fb%3Fc%23d',
            $this->anfragen[0]->url(),
        );
    }
}
