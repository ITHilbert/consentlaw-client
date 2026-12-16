<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Facade;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawUnavailableException;
use ITHilbert\ConsentLaw\Exceptions\VerwaltungZugriffVerweigertException;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

/**
 * Feature verwaltung/lesen – AK4: Fehler werden als Exception gemeldet, nie verschluckt,
 * und keine Meldung (Exception, Log) enthält den Verwaltungs-Token. [kritisch: Zugangsdaten]
 */
final class VerwaltungFehlerTest extends AppTestCase
{
    use VerwaltungTestHilfe;

    private const METHODEN = ['domains', 'rechtstexte', 'version'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->verwaltungEinrichten();
    }

    // ── Anbieter ─────────────────────────────────────────────────────────────

    /** @return array<string, array{string, mixed}> */
    private static function jeMethode(array $antworten): array
    {
        $faelle = [];

        foreach (self::METHODEN as $methode) {
            foreach ($antworten as $name => $antwort) {
                $faelle["{$methode} – {$name}"] = [$methode, $antwort];
            }
        }

        return $faelle;
    }

    /** @return array<string, array{string, mixed}> */
    public static function zugriffVerweigert(): array
    {
        return self::jeMethode(['401' => 401, '403' => 403]);
    }

    /** @return array<string, array{string, mixed}> */
    public static function verboten(): array
    {
        return self::jeMethode(['403' => 403]);
    }

    /** @return array<string, array{string, mixed}> */
    public static function nichtGefunden(): array
    {
        return self::jeMethode(['404' => 404]);
    }

    /** @return array<string, array{string, mixed}> */
    public static function stoerungen(): array
    {
        return self::jeMethode(['Verbindungsfehler' => self::STOERUNG, '429' => 429, '500' => 500, '503' => 503]);
    }

    /** @return array<string, array{string, mixed}> */
    public static function wiederholbareStoerungen(): array
    {
        return self::jeMethode(['Verbindungsfehler' => self::STOERUNG, '503' => 503]);
    }

    /** @return array<string, array{string, mixed}> */
    public static function nieWiederholt(): array
    {
        return self::jeMethode(['401' => 401, '403' => 403, '429' => 429]);
    }

    /** @return array<string, array{string, array<string, mixed>}> */
    public static function kaputteAntworten(): array
    {
        $ohneInhalt = self::versionPayload();
        unset($ohneInhalt['inhalt']);

        $rechtstexteOhneStatus = self::rechtstextePayload();
        unset($rechtstexteOhneStatus['rechtstexte']['impressum'][0]['status']);

        return [
            'domains ohne Schlüssel domains' => ['domains', ['daten' => []]],
            'domains, Eintrag ohne id' => ['domains', ['domains' => [['domain' => 'https://x.de', 'name' => null, 'rechtsrahmen' => null]]]],
            'rechtstexte ohne Schlüssel rechtstexte' => ['rechtstexte', ['domain_id' => 12]],
            'rechtstexte, Version ohne status' => ['rechtstexte', $rechtstexteOhneStatus],
            'version ohne inhalt' => ['version', $ohneInhalt],
        ];
    }

    /** @return array<string, array{string, array<string, mixed>}> */
    public static function unbekannterStatus(): array
    {
        $rechtstexte = self::rechtstextePayload();
        $rechtstexte['rechtstexte']['impressum'][1]['status'] = 'archiviert';

        return [
            'rechtstexte' => ['rechtstexte', $rechtstexte],
            'version' => ['version', ['status' => 'archiviert'] + self::versionPayload()],
        ];
    }

    // ── Hilfen ───────────────────────────────────────────────────────────────

    private function rufe(string $methode): mixed
    {
        $verwaltung = $this->verwaltung();

        return match ($methode) {
            'domains' => $verwaltung->domains(),
            'rechtstexte' => $verwaltung->rechtstexte(12),
            'version' => $verwaltung->version(12, 'impressum', 'uuid-1'),
        };
    }

    /** Ruft die Methode auf und liefert die geworfene Exception (Test scheitert, wenn keine kommt). */
    private function fange(string $methode): Throwable
    {
        try {
            $this->rufe($methode);
        } catch (Throwable $e) {
            return $e;
        }

        $this->fail("{$methode}() hat keine Exception geworfen.");
    }

    private function assertOhneToken(Throwable $e): void
    {
        $this->assertStringNotContainsString(self::VERWALTUNGS_TOKEN, $e->getMessage(), 'Token in Exception-Meldung.');
        $this->assertStringNotContainsString(self::VERWALTUNGS_TOKEN, $this->logText(), 'Token im Log.');
    }

    // ── Tests ────────────────────────────────────────────────────────────────

    // AK4
    #[DataProvider('zugriffVerweigert')]
    public function test_401_und_403_werfen_zugriff_verweigert_mit_status(string $methode, int $status): void
    {
        $this->verwaltungsApi(['*' => $status]);

        $e = $this->fange($methode);

        $this->assertInstanceOf(VerwaltungZugriffVerweigertException::class, $e);
        $this->assertSame($status, $e->status);
        $this->assertOhneToken($e);
    }

    // AK4
    #[DataProvider('nichtGefunden')]
    public function test_404_wirft_response_exception_mit_status_404(string $methode, int $status): void
    {
        $this->verwaltungsApi(['*' => $status]);

        $e = $this->fange($methode);

        $this->assertInstanceOf(ConsentLawResponseException::class, $e);
        $this->assertSame(404, $e->status);
        $this->assertOhneToken($e);
    }

    // AK4
    #[DataProvider('stoerungen')]
    public function test_verbindungsfehler_429_und_5xx_werfen_unavailable(string $methode, mixed $antwort): void
    {
        $this->verwaltungsApi(['*' => $antwort]);

        $e = $this->fange($methode);

        $this->assertInstanceOf(ConsentLawUnavailableException::class, $e);
        $this->assertOhneToken($e);
    }

    // AK4
    #[DataProvider('kaputteAntworten')]
    public function test_antwort_ohne_erwartete_felder_wirft_response_exception(string $methode, array $antwort): void
    {
        $this->verwaltungsApi(['*' => $antwort]);

        $e = $this->fange($methode);

        $this->assertInstanceOf(ConsentLawResponseException::class, $e);
        $this->assertOhneToken($e);
    }

    // AK4 (Regel: unbekannter Status → Exception statt stiller Annahme)
    #[DataProvider('unbekannterStatus')]
    public function test_unbekannter_status_wirft_response_exception(string $methode, array $antwort): void
    {
        $this->verwaltungsApi(['*' => $antwort]);

        $e = $this->fange($methode);

        $this->assertInstanceOf(ConsentLawResponseException::class, $e);
        $this->assertOhneToken($e);
    }

    // AK4 – auch wenn consentLaw den Token in seiner Fehlermeldung zurückspiegelt
    #[DataProvider('zugriffVerweigert')]
    public function test_zurueckgespiegelter_token_erscheint_in_keiner_meldung(string $methode, int $status): void
    {
        $fabrik = new HttpFactory;
        $fabrik->fake(static fn () => HttpFactory::response(
            ['message' => 'Token '.self::VERWALTUNGS_TOKEN.' ungültig (Bearer '.self::VERWALTUNGS_TOKEN.')'],
            $status,
        ));
        $this->app->instance(HttpFactory::class, $fabrik);
        Facade::clearResolvedInstances();

        $e = $this->fange($methode);

        $this->assertInstanceOf(VerwaltungZugriffVerweigertException::class, $e, 'Vorbedingung: der Ersatz-Fake greift.');
        $this->assertOhneToken($e);
    }

    // AK8 – Störungen werden nach consentlaw.http.retries wiederholt (1 + 2 Anfragen)
    #[DataProvider('wiederholbareStoerungen')]
    public function test_stoerung_wird_nach_retries_wiederholt(string $methode, mixed $antwort): void
    {
        $this->konfig('http.retries', 2);
        $this->konfig('http.retry_delay', 0);
        $this->verwaltungsApi(['*' => $antwort]);

        $e = $this->fange($methode);

        $this->assertInstanceOf(ConsentLawUnavailableException::class, $e);
        $this->assertCount(3, $this->anfragen);
        $this->assertOhneToken($e);
    }

    // AK8 – 401, 403 und 429 nie wiederholen, auch wenn retries gesetzt ist
    #[DataProvider('nieWiederholt')]
    public function test_401_403_und_429_werden_nie_wiederholt(string $methode, int $status): void
    {
        $this->konfig('http.retries', 2);
        $this->konfig('http.retry_delay', 0);
        $this->verwaltungsApi(['*' => $status]);

        $e = $this->fange($methode);

        $this->assertInstanceOf(
            $status === 429 ? ConsentLawUnavailableException::class : VerwaltungZugriffVerweigertException::class,
            $e,
        );
        $this->assertCount(1, $this->anfragen);
    }

    // AK9 – 403-Meldung nennt alle möglichen Gründe laut Vertrag, ohne Token
    #[DataProvider('verboten')]
    public function test_403_meldung_nennt_sperre_domain_und_tarif(string $methode, int $status): void
    {
        $this->verwaltungsApi(['*' => $status]);

        $e = $this->fange($methode);

        $this->assertInstanceOf(VerwaltungZugriffVerweigertException::class, $e);
        // URL herausnehmen: Pfade wie /verwaltung/domains würden „domain“ sonst schon erfüllen.
        $meldung = mb_strtolower((string) preg_replace('~https?://\S+~', '', $e->getMessage()));
        $this->assertStringContainsString('verwaltung:lesen', $meldung);

        foreach (['gesperrt', 'domain', 'tarif'] as $stichwort) {
            $this->assertStringContainsString($stichwort, $meldung, "Meldung nennt '{$stichwort}' nicht: {$e->getMessage()}");
        }

        $this->assertOhneToken($e);
    }
}
