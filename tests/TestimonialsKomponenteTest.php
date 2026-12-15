<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Spec features/testimonials.md (#3832) – Blade-Komponente `<x-consentlaw::testimonials />`.
 */
final class TestimonialsKomponenteTest extends AppTestCase
{
    use TestimonialsPayload;

    // AK1
    public function test_ak1_komponente_ruft_den_testimonials_endpunkt_ab_und_zeigt_die_stimme(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload()]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString('Super', $html);
        $this->assertStringContainsString('Arbeit', $html);
        $this->assertStringContainsString('Anna Muster', $html);
        $this->assertStringContainsString('Muster GmbH', $html);
        $this->assertStringContainsString('02.11.2026', $html);
        $this->assertSame(['/api/testimonials/'.self::TOKEN], array_map(
            static fn (string $url): string => (string) strstr((string) parse_url($url, PHP_URL_PATH), '/api/testimonials/'),
            $this->testimonialsAufrufe(),
        ));
    }

    // AK1
    public function test_ak1_zweites_rendern_nutzt_den_cache(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload()]);

        $this->rendere('<x-consentlaw::testimonials />');
        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString('Anna Muster', $html);
        $this->assertCount(1, $this->testimonialsAufrufe());
    }

    // AK1 – Firma und Datum nur, wenn gesetzt
    public function test_ak1_ohne_firma_und_datum_erscheint_kein_datum_und_kein_platzhalter(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['firma' => null, 'datum' => null, 'sterne' => null])]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString('Anna Muster', $html, 'Gegenprobe: Die Stimme wird angezeigt.');
        $this->assertDoesNotMatchRegularExpression('/\d{2}\.\d{2}\.\d{4}/', $html);
        $this->assertStringNotContainsString('01.01.1970', $html);
    }

    // AK1 (Regression #3832-Prüfung: Cache abgeschaltet → ein Render, ein Abruf)
    public function test_ak1_ohne_cache_ruft_ein_rendern_die_api_genau_einmal_ab(): void
    {
        $this->appNeuBauen('testing', ['cache' => ['enabled' => false, 'store' => null, 'ttl' => 0, 'prefix' => 'consentlaw']]);
        $this->api(['/api/testimonials/' => $this->testimonialsPayload()]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString('Anna Muster', $html, 'Gegenprobe: Stimme wird angezeigt.');
        $this->assertStringContainsString(self::HINWEIS, $html, 'Gegenprobe: Hinweis wird angezeigt.');
        $this->assertCount(1, $this->testimonialsAufrufe());
    }

    /** @return array<string, array{0: string}> */
    public static function ungueltigeDaten(): array
    {
        return [
            'ISO mit Uhrzeit' => ['2026-11-02T10:00:00Z'],
            'deutsches Format' => ['02.11.2026'],
            'Monat und Tag ausserhalb' => ['2026-13-45'],
            'kein Datum' => ['abc'],
        ];
    }

    // AK1 (Regression #3832-Prüfung: ungültiges datum → Stimme ohne Datum, kein 500)
    #[DataProvider('ungueltigeDaten')]
    public function test_ak1_ungueltiges_datum_rendert_die_stimme_ohne_datum(string $roh): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['datum' => $roh])]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString('Anna Muster', $html, 'Gegenprobe: Die Stimme wird angezeigt.');
        $this->assertStringNotContainsString('<time', $html);
        $this->assertDoesNotMatchRegularExpression('/\d{2}\.\d{2}\.\d{4}/', $html);
    }

    // AK2
    public function test_ak2_hinweis_steht_maskiert_unter_den_stimmen(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(
            ['text' => 'Letzter-Stimmentext'],
            ['echtheit_hinweis' => 'Selbst <i>ausgewählt</i>'],
        )]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString('Selbst &lt;i&gt;ausgewählt&lt;/i&gt;', $html);
        $this->assertStringNotContainsString('<i>ausgewählt</i>', $html);
        $this->assertGreaterThan(
            strrpos($html, 'Letzter-Stimmentext'),
            strpos($html, 'Selbst &lt;i&gt;'),
            'Der Hinweis muss unter (nach) den Stimmen stehen.',
        );
        $this->assertStringNotContainsString('WARNING', $this->logText());
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function fehlenderHinweis(): array
    {
        return [
            'null' => [['echtheit_hinweis' => null]],
            'leer' => [['echtheit_hinweis' => '']],
            'nur Leerzeichen' => [['echtheit_hinweis' => '   ']],
        ];
    }

    // AK2
    #[DataProvider('fehlenderHinweis')]
    public function test_ak2_ohne_hinweis_keine_stimmen_sondern_slot_und_warnung(array $antwort): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['text' => 'Geheime-Stimme'], $antwort)]);

        $html = $this->rendere('<x-consentlaw::testimonials>Slot-Ersatz</x-consentlaw::testimonials>');

        $this->assertCount(1, $this->testimonialsAufrufe(), 'Gegenprobe: Die API wurde gefragt.');
        $this->assertStringNotContainsString('Geheime-Stimme', $html);
        $this->assertStringNotContainsString('Anna Muster', $html);
        $this->assertStringContainsString('Slot-Ersatz', $html);
        $this->assertStringContainsString('WARNING', $this->logText());
    }

    // AK2 – Schlüssel fehlt ganz in der Antwort
    public function test_ak2_fehlender_hinweis_schluessel_zeigt_keine_stimmen(): void
    {
        $payload = $this->testimonialsPayload(['text' => 'Geheime-Stimme']);
        unset($payload['echtheit_hinweis']);
        $this->api(['/api/testimonials/' => $payload]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertCount(1, $this->testimonialsAufrufe(), 'Gegenprobe: Die API wurde gefragt.');
        $this->assertStringNotContainsString('Geheime-Stimme', $html);
        $this->assertStringContainsString('WARNING', $this->logText());
    }

    /** @return array<string, array{0: int}> */
    public static function gueltigeSterne(): array
    {
        return ['1' => [1], '2' => [2], '3' => [3], '4' => [4], '5' => [5]];
    }

    // AK3
    #[DataProvider('gueltigeSterne')]
    public function test_ak3_sterne_mit_text_alternative(int $sterne): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['sterne' => $sterne])]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString($sterne.' von 5 Sternen', $html);
    }

    /** @return array<string, array{0: mixed}> */
    public static function ungueltigeSterne(): array
    {
        return ['null' => [null], '0' => [0], '6' => [6], 'negativ' => [-1]];
    }

    // AK3
    #[DataProvider('ungueltigeSterne')]
    public function test_ak3_ohne_gueltige_sterne_keine_sterne(mixed $sterne): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['sterne' => $sterne])]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString('Anna Muster', $html, 'Gegenprobe: Die Stimme wird angezeigt.');
        $this->assertStringNotContainsString('von 5 Sternen', $html);
    }

    /** @return array<string, array{0: string}> */
    public static function maskierteFelder(): array
    {
        return ['name' => ['name'], 'firma' => ['firma'], 'text' => ['text']];
    }

    // AK4
    #[DataProvider('maskierteFelder')]
    public function test_ak4_html_in_feldern_erscheint_als_text(string $feld): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload([$feld => '<script>alert(1)</script><b>fett</b>'])]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('<b>fett</b>', $html);
    }

    // AK4 – Zeilenumbruch als <br> erst nach dem Maskieren
    public function test_ak4_zeilenumbruch_wird_br_nach_dem_maskieren(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['text' => "<u>Zeile1</u>\nZeile2"])]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertMatchesRegularExpression('#&lt;u&gt;Zeile1&lt;/u&gt;\s*<br\s*/?>\s*Zeile2#', $html);
    }

    /** @return array<string, array{0: string}> */
    public static function keinInhalt(): array
    {
        return ['404' => ['404'], 'leere Liste' => ['leer'], 'ohne Token' => ['token']];
    }

    // AK5
    #[DataProvider('keinInhalt')]
    public function test_ak5_ohne_inhalt_zeigt_die_komponente_den_slot(string $fall): void
    {
        $this->bereiteKeinInhaltVor($fall);

        $html = $this->rendere('<x-consentlaw::testimonials>Noch keine Stimmen</x-consentlaw::testimonials>');

        $this->assertStringContainsString('Noch keine Stimmen', $html);
        $this->assertStringNotContainsString(self::HINWEIS, $html);
    }

    // AK5
    #[DataProvider('keinInhalt')]
    public function test_ak5_ohne_inhalt_und_ohne_slot_ist_die_ausgabe_leer(string $fall): void
    {
        $this->bereiteKeinInhaltVor($fall);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertSame('', trim(strip_tags($html)));
    }

    // AK6
    public function test_ak6_keine_echtheits_etiketten_und_kein_schema_markup(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['sterne' => 5])]);

        $html = $this->rendere('<x-consentlaw::testimonials />');

        $this->assertStringContainsString('5 von 5 Sternen', $html, 'Gegenprobe: Stimme mit Sternen gerendert.');
        $this->assertStringNotContainsStringIgnoringCase('verifiziert', $html);
        $this->assertStringNotContainsStringIgnoringCase('verified', $html);
        $this->assertStringNotContainsString('AggregateRating', $html);
        $this->assertStringNotContainsString('application/ld+json', $html);
        $this->assertStringNotContainsString('schema.org', $html);
    }

    private function bereiteKeinInhaltVor(string $fall): void
    {
        match ($fall) {
            '404' => $this->api(['/api/testimonials/' => 404]),
            'leer' => $this->api(['/api/testimonials/' => $this->testimonialsPayload(antwort: ['testimonials' => [], 'total' => 0])]),
            'token' => $this->konfig('token', ''),
        };

        if ($fall === 'token') {
            $this->api(['*' => $this->testimonialsPayload()]);
        }
    }
}
