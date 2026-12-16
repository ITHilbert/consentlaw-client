<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use ITHilbert\ConsentLaw\Exceptions\MissingTokenException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Feature verwaltung/lesen – AK5: getrennter Token, sicherer Standard. [kritisch: Zugangsdaten]
 *
 * Ohne Verwaltungs-Token kein Abruf; Domain- und Verwaltungs-Token werden nie vertauscht;
 * ohne eigene Verwaltungs-URL gilt die Basis-URL des Pakets.
 */
final class VerwaltungTokenTest extends AppTestCase
{
    use VerwaltungTestHilfe;

    private const DOMAIN_TOKEN = 'domain-geheim-555';

    /** @return array<string, array{string, ?string}> */
    public static function fehlendeTokens(): array
    {
        $faelle = [];

        foreach (['domains', 'rechtstexte', 'version'] as $methode) {
            $faelle["{$methode} – nicht gesetzt"] = [$methode, null];
            $faelle["{$methode} – leer gesetzt"] = [$methode, ''];
        }

        return $faelle;
    }

    private function rufe(string $methode): void
    {
        $verwaltung = $this->verwaltung();

        match ($methode) {
            'domains' => $verwaltung->domains(),
            'rechtstexte' => $verwaltung->rechtstexte(12),
            'version' => $verwaltung->version(12, 'impressum', 'uuid-1'),
        };
    }

    private function alleAntworten(): void
    {
        $this->verwaltungsApi([
            '/domains' => self::domainsPayload(),
            '/rechtstexte' => self::rechtstextePayload(),
            '/uuid-1' => self::versionPayload(),
            '*' => $this->dokumentPayload('# Impressum'),
        ]);
    }

    // AK5
    #[DataProvider('fehlendeTokens')]
    public function test_ohne_verwaltungs_token_missing_token_und_keine_anfrage_auch_mit_domain_token(string $methode, ?string $token): void
    {
        $this->alleAntworten();
        $this->konfig('token', self::DOMAIN_TOKEN);
        $this->verwaltungEinrichten($token);

        try {
            $this->rufe($methode);
            $this->fail('MissingTokenException erwartet.');
        } catch (MissingTokenException $e) {
            $this->assertStringContainsString('CONSENTLAW_VERWALTUNG_TOKEN', $e->getMessage());
        }

        $this->assertSame(0, $this->anzahlAufrufe(), 'Ohne Verwaltungs-Token keine HTTP-Anfrage.');

        // Gegenprobe: mit Token wird angefragt.
        $this->appNeuBauen('testing');
        $this->alleAntworten();
        $this->verwaltungEinrichten();
        $this->rufe($methode);
        $this->assertSame(1, $this->anzahlAufrufe());
    }

    // AK5 – über die Umgebung: nur CONSENTLAW_TOKEN gesetzt
    public function test_nur_domain_token_in_der_umgebung_schaltet_die_verwaltung_nicht_ein(): void
    {
        $this->setzeUmgebung('CONSENTLAW_TOKEN', self::DOMAIN_TOKEN);
        $this->appNeuBauen('testing');
        $this->alleAntworten();

        $this->expectException(MissingTokenException::class);
        $this->expectExceptionMessage('CONSENTLAW_VERWALTUNG_TOKEN');

        try {
            $this->verwaltung()->domains();
        } finally {
            $this->assertSame(0, $this->anzahlAufrufe());
        }
    }

    // AK5 – Werte kommen aus CONSENTLAW_VERWALTUNG_TOKEN und CONSENTLAW_VERWALTUNG_URL
    public function test_token_und_url_aus_der_umgebung(): void
    {
        $this->setzeUmgebung('CONSENTLAW_URL', 'https://domain-api.test');
        $this->setzeUmgebung('CONSENTLAW_VERWALTUNG_TOKEN', self::VERWALTUNGS_TOKEN);
        $this->setzeUmgebung('CONSENTLAW_VERWALTUNG_URL', 'https://verwaltung-api.test/');
        $this->appNeuBauen('testing');
        $this->alleAntworten();

        $this->verwaltung()->domains();

        $this->assertSame('https://verwaltung-api.test/api/v1/verwaltung/domains', $this->anfragen[0]->url());
        $this->assertSame(['Bearer '.self::VERWALTUNGS_TOKEN], $this->anfragen[0]->header('Authorization'));
    }

    // AK5 – ohne CONSENTLAW_VERWALTUNG_URL gilt CONSENTLAW_URL
    public function test_ohne_verwaltungs_url_gilt_consentlaw_url(): void
    {
        $this->setzeUmgebung('CONSENTLAW_URL', 'https://domain-api.test');
        $this->setzeUmgebung('CONSENTLAW_VERWALTUNG_TOKEN', self::VERWALTUNGS_TOKEN);
        $this->appNeuBauen('testing');
        $this->alleAntworten();

        $this->verwaltung()->domains();

        $this->assertSame('https://domain-api.test/api/v1/verwaltung/domains', $this->anfragen[0]->url());
    }

    // AK5 – Domain-Token nie für die Verwaltung
    public function test_domain_token_wird_nie_an_die_verwaltung_gesendet(): void
    {
        $this->alleAntworten();
        $this->konfig('token', self::DOMAIN_TOKEN);
        $this->verwaltungEinrichten();

        $this->verwaltung()->domains();
        $this->verwaltung()->rechtstexte(12);
        $this->verwaltung()->version(12, 'impressum', 'uuid-1');

        $this->assertCount(3, $this->anfragen);
        foreach ($this->anfragen as $anfrage) {
            $this->assertSame(['Bearer '.self::VERWALTUNGS_TOKEN], $anfrage->header('Authorization'));
        }
        $this->assertStringNotContainsString(self::DOMAIN_TOKEN, $this->gesendeterText());
    }

    // AK5 – Verwaltungs-Token nie für die Domain-Endpunkte
    public function test_verwaltungs_token_wird_nie_an_domain_endpunkte_gesendet(): void
    {
        $this->alleAntworten();
        $this->konfig('token', self::DOMAIN_TOKEN);
        $this->verwaltungEinrichten();

        $this->verwaltung()->domains();
        $this->client()->impressum()->get();
        $this->client()->datenschutz()->get();

        $domainAnfragen = array_values(array_filter(
            $this->anfragen,
            static fn ($anfrage): bool => ! str_contains($anfrage->url(), '/api/v1/verwaltung/'),
        ));
        $this->assertCount(2, $domainAnfragen, 'Vorbedingung: Domain-Endpunkte wurden abgerufen.');
        $this->assertStringContainsString(self::DOMAIN_TOKEN, $domainAnfragen[0]->url(), 'Gegenprobe: Domain-Token wird gesendet.');

        $this->anfragen = $domainAnfragen;
        $this->assertStringNotContainsString(self::VERWALTUNGS_TOKEN, $this->gesendeterText());
        $this->assertStringNotContainsString(self::VERWALTUNGS_TOKEN, $this->logText());
    }
}
