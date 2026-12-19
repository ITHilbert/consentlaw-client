<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Facade;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawUnavailableException;
use ITHilbert\ConsentLaw\Exceptions\MissingTokenException;
use ITHilbert\ConsentLaw\Exceptions\VerwaltungKonfliktException;
use ITHilbert\ConsentLaw\Exceptions\VerwaltungZugriffVerweigertException;
use ITHilbert\ConsentLaw\Verwaltung\OnlineGestellteVersion;
use ITHilbert\ConsentLaw\Verwaltung\RechtstextStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

/**
 * Feature verwaltung/online-stellen – AK1 bis AK5: HttpVerwaltung::onlineStellen.
 * Echte Verdrahtung (Provider → HttpVerwaltung), nur der HTTP-Client ist ein Fake.
 * [kritisch: Zugangsdaten – kein Token in Meldungen]
 */
final class VerwaltungOnlineStellenTest extends AppTestCase
{
    use VerwaltungTestHilfe;

    private const UUID = '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d';

    protected function setUp(): void
    {
        parent::setUp();
        $this->verwaltungEinrichten();
    }

    // ── Hilfen ───────────────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    private static function onlinePayload(array $zusatz = []): array
    {
        return $zusatz + [
            'typ' => 'impressum',
            'version_id' => self::UUID,
            'status' => 'online',
            'versionsbezeichnung' => 'Version 2',
            'erstellt_am' => '2026-12-01T10:00:00+00:00',
            'geaendert_am' => '2026-12-10T10:00:00+00:00',
            'online_seit' => '2026-12-19T09:30:00+00:00',
            'inhalt' => '<h1>Impressum</h1>',
        ];
    }

    /** Ersetzt den HTTP-Client durch einen, der mit Status und JSON-Body antwortet (Requests landen in $anfragen). */
    private function antwortMit(int $status, array $body): void
    {
        $fabrik = new HttpFactory;
        $fabrik->fake(function (Request $request) use ($status, $body) {
            $this->anfragen[] = $request;

            return HttpFactory::response($body, $status);
        });
        $this->app->instance(HttpFactory::class, $fabrik);
        Facade::clearResolvedInstances();
    }

    private function onlineStellen(string $typ = 'impressum', string $versionId = self::UUID): OnlineGestellteVersion
    {
        return $this->verwaltung()->onlineStellen(12, $typ, $versionId);
    }

    /** Ruft onlineStellen auf und liefert die geworfene Exception (Test scheitert, wenn keine kommt). */
    private function fange(): Throwable
    {
        try {
            $this->onlineStellen();
        } catch (Throwable $e) {
            return $e;
        }

        $this->fail('onlineStellen() hat keine Exception geworfen.');
    }

    private function assertOhneToken(Throwable $e): void
    {
        $this->assertStringNotContainsString(self::VERWALTUNGS_TOKEN, $e->getMessage(), 'Token in Exception-Meldung.');
        $this->assertStringNotContainsString(self::VERWALTUNGS_TOKEN, $this->logText(), 'Token im Log.');
    }

    // ── Anbieter ─────────────────────────────────────────────────────────────

    /** @return array<string, array{int}> */
    public static function zugriffVerweigert(): array
    {
        return ['401' => [401], '403' => [403]];
    }

    /** @return array<string, array{mixed}> */
    public static function stoerungen(): array
    {
        return ['Verbindungsfehler' => [self::STOERUNG], '429' => [429], '500' => [500], '503' => [503]];
    }

    /** @return array<string, array{mixed}> */
    public static function wiederholbareStoerungen(): array
    {
        return ['Verbindungsfehler' => [self::STOERUNG], '503' => [503]];
    }

    /** @return array<string, array{?string}> */
    public static function fehlendeTokens(): array
    {
        return ['nicht gesetzt' => [null], 'leer gesetzt' => ['']];
    }

    // ── AK1 ──────────────────────────────────────────────────────────────────

    // AK1
    public function test_online_stellen_sendet_genau_einen_post_mit_bearer_und_json(): void
    {
        $this->verwaltungsApi(['/online' => self::onlinePayload()]);

        $this->onlineStellen();

        $this->assertCount(1, $this->anfragen);
        $anfrage = $this->anfragen[0];
        $this->assertSame('POST', $anfrage->method());
        $this->assertSame(self::BASIS.'/api/v1/verwaltung/domains/12/rechtstexte/impressum/'.self::UUID.'/online', $anfrage->url());
        $this->assertSame(['Bearer '.self::VERWALTUNGS_TOKEN], $anfrage->header('Authorization'));
        $this->assertContains('application/json', $anfrage->header('Accept'));
        $this->assertStringNotContainsString(self::VERWALTUNGS_TOKEN, $anfrage->url(), 'Token nur im Header, nie in der URL.');
    }

    // AK1 – Regel „POST …/online, ohne Body“
    public function test_ak1_online_stellen_sendet_post_ohne_body(): void
    {
        $this->verwaltungsApi(['/online' => self::onlinePayload()]);

        $this->onlineStellen();

        $this->assertCount(1, $this->anfragen);
        $this->assertSame('POST', $this->anfragen[0]->method());
        $this->assertSame('', $this->anfragen[0]->body(), 'POST …/online wird ohne Body gesendet.');
    }

    // AK1 – Typ und Version URL-kodiert
    public function test_typ_und_version_werden_url_kodiert(): void
    {
        $this->verwaltungsApi(['*' => self::onlinePayload()]);

        $this->onlineStellen('typ mit/strich', 'a b/../c?x=1');

        $this->assertCount(1, $this->anfragen);
        $this->assertSame(
            self::BASIS.'/api/v1/verwaltung/domains/12/rechtstexte/typ%20mit%2Fstrich/a%20b%2F..%2Fc%3Fx%3D1/online',
            $this->anfragen[0]->url(),
        );
    }

    // AK1
    public function test_liefert_online_gestellte_version_ohne_hinweis(): void
    {
        $this->verwaltungsApi(['/online' => self::onlinePayload()]);

        $ergebnis = $this->onlineStellen();

        $this->assertInstanceOf(OnlineGestellteVersion::class, $ergebnis);
        $this->assertSame(RechtstextStatus::Online, $ergebnis->version->status);
        $this->assertSame(self::UUID, $ergebnis->version->versionId);
        $this->assertSame('impressum', $ergebnis->version->typ);
        $this->assertNotNull($ergebnis->version->onlineSeit);
        $this->assertSame('2026-12-19T09:30:00+00:00', $ergebnis->version->onlineSeit->toIso8601String());
        $this->assertNull($ergebnis->hinweis);
        $this->assertFalse($ergebnis->erbtGlobaleFassung());
    }

    // ── AK2 ──────────────────────────────────────────────────────────────────

    // AK2
    public function test_hinweis_aus_der_antwort_wird_uebernommen_und_erbt_globale_fassung(): void
    {
        $hinweis = 'Die Domain nutzt für impressum die globale Fassung; die Version wird erst ausgeliefert, wenn sie eine eigene Fassung nutzt.';
        $this->verwaltungsApi(['/online' => self::onlinePayload(['hinweis' => $hinweis])]);

        $ergebnis = $this->onlineStellen();

        $this->assertSame($hinweis, $ergebnis->hinweis);
        $this->assertTrue($ergebnis->erbtGlobaleFassung());
        $this->assertSame(RechtstextStatus::Online, $ergebnis->version->status);
    }

    // ── AK3 ──────────────────────────────────────────────────────────────────

    // AK3
    public function test_409_wirft_konflikt_mit_status_und_grund_aus_message(): void
    {
        $grund = 'Die Version ist nicht im Status entwurf.';
        $this->antwortMit(409, ['message' => $grund]);

        $e = $this->fange();

        $this->assertInstanceOf(VerwaltungKonfliktException::class, $e);
        $this->assertSame(409, $e->status);
        $this->assertSame($grund, $e->grund);
        $this->assertCount(1, $this->anfragen);
        $this->assertOhneToken($e);
    }

    // AK3 [kritisch] – consentLaw spiegelt den Token in message zurück
    public function test_409_mit_token_in_message_enthaelt_den_token_in_keiner_meldung(): void
    {
        $this->antwortMit(409, ['message' => 'Konflikt für Bearer '.self::VERWALTUNGS_TOKEN.' ('.self::VERWALTUNGS_TOKEN.')']);

        $e = $this->fange();

        $this->assertInstanceOf(VerwaltungKonfliktException::class, $e, 'Vorbedingung: der Ersatz-Fake greift.');
        $this->assertStringNotContainsString(self::VERWALTUNGS_TOKEN, (string) $e->grund, 'Token im Grund.');
        $this->assertStringContainsString('Konflikt für', (string) $e->grund, 'Der übrige Grund bleibt erhalten.');
        $this->assertOhneToken($e);
    }

    // AK3 (Regel: Grund höchstens 300 Zeichen)
    public function test_409_kuerzt_den_grund_auf_hoechstens_300_zeichen(): void
    {
        $this->antwortMit(409, ['message' => str_repeat('Rechtsrahmen nicht abgedeckt. ', 40)]);

        $e = $this->fange();

        $this->assertInstanceOf(VerwaltungKonfliktException::class, $e);
        $this->assertNotSame('', (string) $e->grund);
        $this->assertLessThanOrEqual(300, mb_strlen((string) $e->grund));
    }

    // ── AK4 ──────────────────────────────────────────────────────────────────

    // AK4
    #[DataProvider('zugriffVerweigert')]
    public function test_401_und_403_werfen_zugriff_verweigert_mit_status(int $status): void
    {
        $this->verwaltungsApi(['*' => $status]);

        $e = $this->fange();

        $this->assertInstanceOf(VerwaltungZugriffVerweigertException::class, $e);
        $this->assertSame($status, $e->status);
        $this->assertOhneToken($e);
    }

    // AK4 – 403-Meldung nennt die Fähigkeit zum Veröffentlichen
    public function test_403_meldung_nennt_rechtstexte_veroeffentlichen(): void
    {
        $this->verwaltungsApi(['*' => 403]);

        $e = $this->fange();

        $this->assertInstanceOf(VerwaltungZugriffVerweigertException::class, $e);
        $this->assertStringContainsString('rechtstexte:veroeffentlichen', $e->getMessage());
        $this->assertOhneToken($e);
    }

    // AK4
    public function test_404_wirft_response_exception_mit_status_404(): void
    {
        $this->verwaltungsApi(['*' => 404]);

        $e = $this->fange();

        $this->assertInstanceOf(ConsentLawResponseException::class, $e);
        $this->assertSame(404, $e->status);
        $this->assertOhneToken($e);
    }

    // AK4
    #[DataProvider('stoerungen')]
    public function test_verbindungsfehler_429_und_5xx_werfen_unavailable(mixed $antwort): void
    {
        $this->verwaltungsApi(['*' => $antwort]);

        $e = $this->fange();

        $this->assertInstanceOf(ConsentLawUnavailableException::class, $e);
        $this->assertOhneToken($e);
    }

    // AK4 [kritisch] – nicht gesetzt und leer gesetzt getrennt
    #[DataProvider('fehlendeTokens')]
    public function test_ohne_verwaltungs_token_missing_token_und_keine_anfrage(?string $token): void
    {
        $this->verwaltungsApi(['*' => self::onlinePayload()]);
        $this->verwaltungEinrichten($token);

        try {
            $this->onlineStellen();
            $this->fail('MissingTokenException erwartet.');
        } catch (MissingTokenException $e) {
            $this->assertStringContainsString('CONSENTLAW_VERWALTUNG_TOKEN', $e->getMessage());
        }

        $this->assertSame(0, $this->anzahlAufrufe(), 'Ohne Verwaltungs-Token keine HTTP-Anfrage.');

        // Gegenprobe: mit Token wird angefragt.
        $this->appNeuBauen('testing');
        $this->verwaltungsApi(['*' => self::onlinePayload()]);
        $this->verwaltungEinrichten();
        $this->onlineStellen();
        $this->assertSame(1, $this->anzahlAufrufe());
    }

    // ── AK5 ──────────────────────────────────────────────────────────────────

    // AK5 [kritisch] – POST wird nie wiederholt, auch wenn retries gesetzt ist
    #[DataProvider('wiederholbareStoerungen')]
    public function test_post_wird_bei_stoerung_genau_einmal_gesendet(mixed $antwort): void
    {
        $this->konfig('http.retries', 2);
        $this->konfig('http.retry_delay', 0);
        $this->verwaltungsApi(['*' => $antwort]);

        // Gegenprobe: Der Aufbau wiederholt lesende Abrufe (1 + 2 Anfragen).
        try {
            $this->verwaltung()->version(12, 'impressum', self::UUID);
            $this->fail('Vorbedingung: version() wirft bei Störung.');
        } catch (ConsentLawUnavailableException $lesefehler) {
            $this->assertOhneToken($lesefehler);
        }
        $this->assertCount(3, $this->anfragen, 'Vorbedingung: retries greift beim Lesen.');
        $this->anfragen = [];

        $e = $this->fange();

        $this->assertInstanceOf(ConsentLawUnavailableException::class, $e);
        $this->assertCount(1, $this->anfragen, 'Der POST darf nicht wiederholt werden.');
        $this->assertSame('POST', $this->anfragen[0]->method());
        $this->assertOhneToken($e);
    }
}
