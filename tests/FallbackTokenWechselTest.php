<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use ITHilbert\ConsentLaw\ConsentLawClient;
use ITHilbert\ConsentLaw\Contracts\FallbackStore;
use ITHilbert\ConsentLaw\Data\FallbackEntry;
use ITHilbert\ConsentLaw\Support\ContentResolver;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * AK12 (features/robustheit.md, #3839) – Token-Wechsel räumt alte Fallback-Dateien auf.
 *
 * Der Fallback-Schlüssel enthält einen Hash des Tokens. Nach einem Token-Wechsel
 * bliebe die Datei des früheren Tokens sonst für immer liegen (Kundenstimmen mit
 * Namen, Jobs mit Kontaktdaten).
 */
final class FallbackTokenWechselTest extends AppTestCase
{
    use TestimonialsPayload;

    private const TOKEN_B = 'neuer-token-b';

    private const MERKMAL = 'Merkmal-Token-A-4d2b';

    /** @return array<string, array{string}> */
    public static function typen(): array
    {
        return [
            'Dokument (agb)' => ['agb'],
            'Jobs' => ['jobs'],
            'Kundenstimmen' => ['testimonials'],
        ];
    }

    // AK12
    #[DataProvider('typen')]
    public function test_erfolgreicher_abruf_mit_neuem_token_loescht_die_datei_des_frueheren_tokens(string $typ): void
    {
        $this->schreibeUnterTokenA($typ);

        $this->tokenWechseln();
        $this->api([$this->route($typ) => $this->payload($typ, 'Neu-B')]);
        $this->abrufen($typ);

        $this->assertFileExists($this->datei($typ, null, self::TOKEN_B), 'Der Abruf mit Token B schreibt seine eigene Fallback-Datei.');
        $this->assertFileDoesNotExist($this->datei($typ, null, self::TOKEN), 'Die Fallback-Datei des früheren Tokens muss gelöscht sein.');
        $this->assertFalse($this->fallbackEnthaeltMerkmal(), 'Der Inhalt des früheren Tokens darf in keiner Fallback-Datei mehr stehen.');
    }

    // AK12
    #[DataProvider('typen')]
    public function test_404_mit_neuem_token_loescht_die_datei_des_frueheren_tokens(string $typ): void
    {
        $this->schreibeUnterTokenA($typ);

        $this->tokenWechseln();
        $this->api([$this->route($typ) => 404]);
        $aufrufeVorher = $this->anzahlAufrufe();
        $this->abrufen($typ);

        $this->assertGreaterThan($aufrufeVorher, $this->anzahlAufrufe(), 'Vorbedingung: Mit Token B wird tatsächlich abgerufen.');
        $this->assertFileDoesNotExist($this->datei($typ, null, self::TOKEN), 'Nach 404 mit Token B muss die Datei des früheren Tokens gelöscht sein.');
        $this->assertSame([], $this->fallbackDateien());
    }

    // AK12
    #[DataProvider('typen')]
    public function test_stoerung_mit_neuem_token_loescht_nichts(string $typ): void
    {
        $this->schreibeUnterTokenA($typ);

        $this->tokenWechseln();
        $this->api([$this->route($typ) => 500]);
        $aufrufeVorher = $this->anzahlAufrufe();
        $this->abrufen($typ);

        $this->assertGreaterThan($aufrufeVorher, $this->anzahlAufrufe(), 'Vorbedingung: Mit Token B wird tatsächlich abgerufen.');
        $this->assertFileExists($this->datei($typ, null, self::TOKEN), 'Bei einer Störung darf die Datei des früheren Tokens nicht gelöscht werden.');
        $this->assertTrue($this->fallbackEnthaeltMerkmal());
    }

    // AK12 – Gegenstück: Dokument OHNE Locale (Key agb.<hash>) räumt nur seine eigene Datei.
    public function test_abruf_ohne_locale_laesst_andere_typen_und_sprachen_des_frueheren_tokens_stehen(): void
    {
        $this->legeTokenADateienAn();

        $this->tokenWechseln();
        $this->api([
            '/api/agb/' => $this->dokumentPayload('# AGB Neu-B'),
            '/api/testimonials/' => $this->testimonialsPayload(['name' => 'Neu-B']),
        ]);
        $this->client()->agb()->get();

        $this->assertFileDoesNotExist($this->datei('agb', null, self::TOKEN), 'Vorbedingung des Aufräumens: Die Datei desselben Inhalts ist weg.');
        $this->assertFileExists($this->datei('agb', 'de', self::TOKEN), 'Andere Sprache (agb.de.<hash>) muss bleiben.');
        $this->assertFileExists($this->datei('agb', 'en', self::TOKEN), 'Andere Sprache (agb.en.<hash>) muss bleiben.');
        $this->assertFileExists($this->datei('testimonials', null, self::TOKEN), 'Anderer Typ muss bleiben.');
    }

    // AK12 – Abruf MIT Locale räumt nur die Datei dieser Sprache.
    public function test_abruf_mit_locale_laesst_andere_sprachen_und_die_datei_ohne_locale_stehen(): void
    {
        $this->legeTokenADateienAn();

        $this->tokenWechseln();
        $this->api(['/api/agb/' => $this->dokumentPayload('# AGB Neu-B')]);
        $this->client()->locale('de')->agb()->get();

        $this->assertFileDoesNotExist($this->datei('agb', 'de', self::TOKEN), 'Die Datei derselben Sprache unter Token A muss gelöscht sein.');
        $this->assertFileExists($this->datei('agb', null, self::TOKEN), 'Die Datei ohne Locale muss bleiben.');
        $this->assertFileExists($this->datei('agb', 'en', self::TOKEN), 'Andere Sprache muss bleiben.');
        $this->assertFileExists($this->datei('testimonials', null, self::TOKEN), 'Anderer Typ muss bleiben.');
    }

    /** @return array<string, array{string, int|null}> */
    public static function typenUndAntworten(): array
    {
        $faelle = [];
        foreach (self::typen() as $name => [$typ]) {
            $faelle[$name.', Erfolg'] = [$typ, null];
            $faelle[$name.', 404'] = [$typ, 404];
        }

        return $faelle;
    }

    // AK12 – unabhängig von fallback.enabled
    #[DataProvider('typenUndAntworten')]
    public function test_aufraeumen_auch_bei_abgeschaltetem_fallback(string $typ, ?int $status): void
    {
        $this->schreibeUnterTokenA($typ);

        $this->konfig('fallback.enabled', false);
        $this->tokenWechseln();
        $this->api([$this->route($typ) => $status ?? $this->payload($typ, 'Neu-B')]);
        $aufrufeVorher = $this->anzahlAufrufe();
        $this->abrufen($typ);

        $this->assertGreaterThan($aufrufeVorher, $this->anzahlAufrufe(), 'Vorbedingung: Mit Token B wird tatsächlich abgerufen.');
        $this->assertFileDoesNotExist($this->datei($typ, null, self::TOKEN), 'Auch bei fallback.enabled=false muss die Datei des früheren Tokens gelöscht sein.');
        $this->assertFalse($this->fallbackEnthaeltMerkmal());
    }

    // AK12 – eigener Speicher ohne Aufräum-Fähigkeit (nur das Interface) funktioniert unverändert.
    #[DataProvider('typen')]
    public function test_eigener_fallback_speicher_ohne_aufraeumen_funktioniert_weiter(string $typ): void
    {
        $speicher = new class implements FallbackStore
        {
            /** @var array<string, array<mixed>> */
            public array $eintraege = [];

            public function put(string $key, array $payload): void
            {
                $this->eintraege[$key] = $payload;
            }

            public function get(string $key): ?FallbackEntry
            {
                return null;
            }

            public function forget(string $key): void
            {
                unset($this->eintraege[$key]);
            }

            public function flush(): void
            {
                $this->eintraege = [];
            }
        };
        $this->app->instance(FallbackStore::class, $speicher);
        $this->neueInstanzen();

        $this->api([$this->route($typ) => $this->payload($typ, self::MERKMAL)]);
        $this->assertTrue($this->hatInhalt($typ), 'Vorbedingung: Abruf mit Token A liefert Inhalt.');
        $this->assertCount(1, $speicher->eintraege, 'Vorbedingung: Der eigene Speicher wird genutzt.');

        $this->tokenWechseln();
        $this->api([$this->route($typ) => $this->payload($typ, 'Neu-B')]);
        $this->assertTrue($this->hatInhalt($typ), 'Abruf mit Token B liefert trotz eigenem Speicher Inhalt.');
        $this->assertArrayHasKey($this->schluessel($typ, null, self::TOKEN_B), $speicher->eintraege);

        $this->cacheAblaufenLassen();
        $this->api([$this->route($typ) => 404]);
        $this->assertFalse($this->hatInhalt($typ), '404 mit eigenem Speicher läuft ohne Fehler durch.');
        $this->assertArrayNotHasKey($this->schluessel($typ, null, self::TOKEN_B), $speicher->eintraege);
    }

    /** @return array<string, array{string, string|null, int|null}> */
    public static function typSpracheAntwort(): array
    {
        $faelle = [];
        foreach (self::typen() as $name => [$typ]) {
            foreach ([null, 'de'] as $locale) {
                foreach ([null, 404] as $status) {
                    $faelle[$name.', '.($locale ?? 'ohne Locale').', '.($status ?? 'Erfolg')] = [$typ, $locale, $status];
                }
            }
        }

        return $faelle;
    }

    // AK12 – je Typ (auch Jobs/Kundenstimmen mit Locale), Erfolg und 404: nur die Datei
    // desselben Inhalts (Typ + Sprache) des früheren Tokens geht, alle anderen bleiben.
    #[DataProvider('typSpracheAntwort')]
    public function test_abruf_raeumt_nur_typ_und_sprache_des_abgerufenen_inhalts(string $typ, ?string $locale, ?int $status): void
    {
        $andererTyp = $typ === 'agb' ? 'testimonials' : 'agb';
        $this->api([
            $this->route($typ) => $this->payload($typ, self::MERKMAL),
            $this->route($andererTyp) => $this->payload($andererTyp, self::MERKMAL),
        ]);
        foreach ([null, 'de', 'en'] as $sprache) {
            $this->abrufenIn($typ, $sprache);
        }
        $this->abrufenIn($andererTyp, null);
        $this->assertCount(4, $this->fallbackDateien(), 'Vorbedingung: vier Fallback-Dateien unter Token A.');

        $this->tokenWechseln();
        $this->api([$this->route($typ) => $status ?? $this->payload($typ, 'Neu-B')]);
        $aufrufeVorher = $this->anzahlAufrufe();
        $this->abrufenIn($typ, $locale);

        $this->assertGreaterThan($aufrufeVorher, $this->anzahlAufrufe(), 'Vorbedingung: Mit Token B wird tatsächlich abgerufen.');
        $this->assertFileDoesNotExist($this->datei($typ, $locale, self::TOKEN), 'Die Datei desselben Inhalts unter Token A muss gelöscht sein.');
        foreach (array_diff([null, 'de', 'en'], [$locale]) as $andereSprache) {
            $this->assertFileExists($this->datei($typ, $andereSprache, self::TOKEN), 'Andere Sprache ('.($andereSprache ?? 'ohne Locale').') muss bleiben.');
        }
        $this->assertFileExists($this->datei($andererTyp, null, self::TOKEN), 'Anderer Typ muss bleiben.');
    }

    // ── Helfer ───────────────────────────────────────────────────────────────

    private function abrufenIn(string $typ, ?string $locale): void
    {
        $client = $this->client()->locale($locale);
        match ($typ) {
            'agb' => $client->agb()->get(),
            'jobs' => $client->jobs()->all(),
            'testimonials' => $client->testimonials()->all(),
        };
    }

    private function schreibeUnterTokenA(string $typ): void
    {
        $this->api([$this->route($typ) => $this->payload($typ, self::MERKMAL)]);
        $this->abrufen($typ);
        $this->assertFileExists($this->datei($typ, null, self::TOKEN), 'Vorbedingung: Abruf mit Token A schreibt die Fallback-Datei.');
    }

    /** Token A: agb ohne Locale, agb.de, agb.en und testimonials – alle über echte Abrufe. */
    private function legeTokenADateienAn(): void
    {
        $this->api([
            '/api/agb/' => $this->dokumentPayload('# AGB '.self::MERKMAL),
            '/api/testimonials/' => $this->testimonialsPayload(['name' => self::MERKMAL]),
        ]);
        $this->client()->agb()->get();
        $this->client()->locale('de')->agb()->get();
        $this->client()->locale('en')->agb()->get();
        $this->client()->testimonials()->all();
        $this->assertCount(4, $this->fallbackDateien(), 'Vorbedingung: vier Fallback-Dateien unter Token A.');
    }

    /** Neuer Token; Client und Resolver werden neu gebaut (lesen die Config beim Bau). */
    private function tokenWechseln(): void
    {
        $this->konfig('token', self::TOKEN_B);
        $this->neueInstanzen();
    }

    private function neueInstanzen(): void
    {
        $this->app->forgetInstance(ContentResolver::class);
        $this->app->forgetInstance(ConsentLawClient::class);
    }

    private function schluessel(string $typ, ?string $locale, string $token): string
    {
        return implode('.', array_filter([$typ, $locale, substr(sha1($token), 0, 8)]));
    }

    private function datei(string $typ, ?string $locale, string $token): string
    {
        return $this->basis.'/storage/app/consentlaw/'.$this->schluessel($typ, $locale, $token).'.json';
    }

    private function route(string $typ): string
    {
        return '/api/'.$typ.'/';
    }

    /** @return array<string, mixed> */
    private function payload(string $typ, string $merkmal): array
    {
        return match ($typ) {
            'agb' => $this->dokumentPayload('# AGB '.$merkmal),
            'jobs' => $this->jobsPayload(['title' => $merkmal, 'description' => 'Kontakt: '.$merkmal.'@example.org']),
            'testimonials' => $this->testimonialsPayload(['name' => $merkmal]),
        };
    }

    private function abrufen(string $typ): void
    {
        $this->hatInhalt($typ);
    }

    private function hatInhalt(string $typ): bool
    {
        return match ($typ) {
            'agb' => $this->client()->agb()->get() !== null,
            'jobs' => $this->client()->jobs()->all()->isNotEmpty(),
            'testimonials' => $this->client()->testimonials()->all()->isNotEmpty(),
        };
    }

    private function fallbackEnthaeltMerkmal(): bool
    {
        foreach ($this->fallbackDateien() as $datei) {
            if (str_contains((string) file_get_contents($datei), self::MERKMAL)) {
                return true;
            }
        }

        return false;
    }
}
