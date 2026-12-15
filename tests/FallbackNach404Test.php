<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * AK11 (features/robustheit.md, #3835) – 404 löscht den Fallback.
 *
 * Ein Inhalt, den consentLaw nicht mehr ausliefert (404), darf nicht in der
 * Fallback-Datei liegen bleiben (Kundenstimmen mit Namen, Jobs mit
 * Kontaktdaten) und bei einer späteren Störung wieder auftauchen.
 */
final class FallbackNach404Test extends AppTestCase
{
    use TestimonialsPayload;

    private const MERKMAL = 'Merkmal-Alt-7f3a';

    /** @return array<string, array{string}> */
    public static function typen(): array
    {
        return [
            'Dokument (agb)' => ['agb'],
            'Jobs' => ['jobs'],
            'Kundenstimmen' => ['testimonials'],
        ];
    }

    // AK11
    #[DataProvider('typen')]
    public function test_404_nach_ablauf_der_ttl_loescht_die_fallback_datei_dieses_inhalts(string $typ): void
    {
        $this->api([$this->route($typ) => $this->payload($typ)]);
        $this->abrufen($typ);
        $this->assertTrue($this->fallbackEnthaeltMerkmal(), 'Vorbedingung: Erfolgreicher Abruf schreibt den Inhalt in die Fallback-Datei.');

        $this->cacheAblaufenLassen();
        $this->api([$this->route($typ) => 404]);
        $this->abrufen($typ);

        $this->assertGreaterThanOrEqual(2, $this->anzahlAufrufe(), 'Vorbedingung: Der zweite Abruf fragt die API tatsächlich.');
        $this->assertFalse($this->fallbackEnthaeltMerkmal(), 'Nach 404 darf der frühere Inhalt in keiner Fallback-Datei mehr stehen.');
        $this->assertSame([], $this->fallbackDateien(), 'Die Fallback-Datei dieses Inhalts muss gelöscht sein.');
    }

    // AK11
    public function test_404_eines_inhalts_laesst_die_fallback_datei_eines_anderen_typs_stehen(): void
    {
        $this->api([
            '/api/agb/' => $this->dokumentPayload('# AGB Bleibt-Hier-9c1e'),
            '/api/testimonials/' => $this->testimonialsPayload(['name' => self::MERKMAL]),
        ]);
        $this->client()->agb()->get();
        $this->client()->testimonials()->all();
        $this->assertCount(2, $this->fallbackDateien(), 'Vorbedingung: zwei Fallback-Dateien.');

        $this->cacheAblaufenLassen();
        $this->api([
            '/api/agb/' => $this->dokumentPayload('# AGB Bleibt-Hier-9c1e'),
            '/api/testimonials/' => 404,
        ]);
        $this->client()->testimonials()->all();

        $dateien = $this->fallbackDateien();
        $this->assertCount(1, $dateien, 'Nur die Datei des 404-Inhalts darf verschwinden.');
        $this->assertStringContainsString('Bleibt-Hier-9c1e', (string) file_get_contents($dateien[0]));
        $this->assertFalse($this->fallbackEnthaeltMerkmal());
    }

    // AK11
    #[DataProvider('typen')]
    public function test_spaetere_stoerung_liefert_fuer_den_404_inhalt_nichts_aus_dem_fallback(string $typ): void
    {
        $this->api([$this->route($typ) => $this->payload($typ)]);
        $this->assertTrue($this->hatInhalt($typ), 'Vorbedingung: Erster Abruf liefert Inhalt.');

        $this->cacheAblaufenLassen();
        $this->api([$this->route($typ) => 404]);
        $this->abrufen($typ);

        // 404-Vermerk (Dauer = TTL) ablaufen lassen, dann Störung.
        $this->cacheAblaufenLassen();
        $this->api([$this->route($typ) => 500]);
        $aufrufeVorher = $this->anzahlAufrufe();

        $this->assertFalse($this->hatInhalt($typ), 'Nach 404 darf eine Störung den alten Inhalt nicht aus dem Fallback liefern.');
        $this->assertGreaterThan($aufrufeVorher, $this->anzahlAufrufe(), 'Vorbedingung: Die Störung kam von einem echten Abruf.');
    }

    // AK11 – README (Ablauf, Zeile 5): Das Löschen passiert auch bei abgeschaltetem Fallback.
    #[DataProvider('typen')]
    public function test_404_loescht_die_fallback_datei_auch_bei_abgeschaltetem_fallback(string $typ): void
    {
        // Fallback-Datei mit früherem Inhalt entsteht über einen echten Abruf (Fallback an).
        $this->api([$this->route($typ) => $this->payload($typ)]);
        $this->abrufen($typ);
        $dateien = $this->fallbackDateien();
        $this->assertCount(1, $dateien, 'Vorbedingung: Erfolgreicher Abruf schreibt eine Fallback-Datei.');
        $relativ = substr($dateien[0], strlen($this->basis));
        $inhalt = (string) file_get_contents($dateien[0]);

        // Neue App (löscht den Basisordner), Fallback per konfig() NACH dem Neubau aus,
        // die frühere Datei liegt wieder am selben Ort.
        $this->appNeuBauen('testing');
        $this->konfig('fallback.enabled', false);
        mkdir(dirname($this->basis.$relativ), 0777, true);
        file_put_contents($this->basis.$relativ, $inhalt);
        $this->assertTrue($this->fallbackEnthaeltMerkmal(), 'Vorbedingung: Die frühere Fallback-Datei liegt in der neuen App.');

        $this->cacheAblaufenLassen();
        $this->api([$this->route($typ) => 404]);
        $this->abrufen($typ);

        $this->assertGreaterThanOrEqual(1, $this->anzahlAufrufe(), 'Vorbedingung: Der Abruf fragt die API tatsächlich.');
        $this->assertFalse($this->fallbackEnthaeltMerkmal(), 'Nach 404 darf der frühere Inhalt auch bei fallback.enabled=false in keiner Fallback-Datei stehen.');
        $this->assertSame([], $this->fallbackDateien(), 'Die Fallback-Datei dieses Inhalts muss auch bei abgeschaltetem Fallback gelöscht sein.');
    }

    private function route(string $typ): string
    {
        return '/api/'.$typ.'/';
    }

    /** @return array<string, mixed> */
    private function payload(string $typ): array
    {
        return match ($typ) {
            'agb' => $this->dokumentPayload('# AGB '.self::MERKMAL),
            'jobs' => $this->jobsPayload(['title' => self::MERKMAL, 'description' => 'Kontakt: '.self::MERKMAL.'@example.org']),
            'testimonials' => $this->testimonialsPayload(['name' => self::MERKMAL]),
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
