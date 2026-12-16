<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Illuminate\Http\Client\Request;
use ITHilbert\ConsentLaw\Verwaltung\Verwaltung;

/**
 * Gemeinsame Hilfen der Verwaltungs-Tests (Feature verwaltung/lesen).
 *
 * Nutzt den HTTP-Fake aus {@see AppTestCase}, merkt sich aber die vollständigen
 * Requests (Header), damit Token und Accept geprüft werden können.
 *
 * @mixin AppTestCase
 */
trait VerwaltungTestHilfe
{
    protected const VERWALTUNGS_TOKEN = 'verwaltung-geheim-987654';

    protected const BASIS = 'https://cl.test';

    /** @var list<Request> */
    protected array $anfragen = [];

    /** Setzt Verwaltungs-Token und Basis-URL (vor dem ersten Zugriff auf die Verwaltung). */
    protected function verwaltungEinrichten(?string $token = self::VERWALTUNGS_TOKEN): void
    {
        $this->konfig('base_url', self::BASIS);
        $this->konfig('verwaltung.token', $token);
        $this->konfig('verwaltung.base_url', null);
    }

    protected function verwaltung(): Verwaltung
    {
        return $this->app->make(Verwaltung::class);
    }

    /**
     * Antworten nach Pfadende (z. B. '/domains'); '*' gilt, wenn nichts passt.
     * Werte wie bei {@see AppTestCase::api()}.
     *
     * @param  array<string, mixed>  $routen
     */
    protected function verwaltungsApi(array $routen): void
    {
        $this->api(['*' => function (Request $request) use ($routen): mixed {
            $this->anfragen[] = $request;
            $pfad = (string) parse_url($request->url(), PHP_URL_PATH);

            foreach ($routen as $muster => $wert) {
                if ($muster !== '*' && str_ends_with($pfad, $muster)) {
                    return $wert;
                }
            }

            return $routen['*'] ?? self::STOERUNG;
        }]);
    }

    /** Alle Header-Werte und URLs aller Requests als ein Text. */
    protected function gesendeterText(): string
    {
        $teile = [];

        foreach ($this->anfragen as $anfrage) {
            $teile[] = $anfrage->url();

            foreach ($anfrage->headers() as $name => $werte) {
                $teile[] = $name.': '.implode(', ', (array) $werte);
            }
        }

        return implode("\n", $teile);
    }

    /** @return array<string, mixed> */
    protected static function domainsPayload(): array
    {
        return ['domains' => [
            ['id' => 12, 'domain' => 'https://kanzlei-beispiel.de', 'name' => 'Kanzlei Beispiel', 'rechtsrahmen' => 'DE'],
            ['id' => 15, 'domain' => 'https://kanzlei-beispiel.at', 'name' => null, 'rechtsrahmen' => null],
        ]];
    }

    /** @return array<string, mixed> */
    protected static function rechtstextePayload(): array
    {
        return ['domain_id' => 12, 'rechtstexte' => [
            'impressum' => [
                ['version_id' => 'uuid-1', 'status' => 'online', 'versionsbezeichnung' => 'Version 1'],
                ['version_id' => 'uuid-2', 'status' => 'entwurf', 'versionsbezeichnung' => 'Version 2'],
            ],
            'datenschutz' => [],
        ]];
    }

    /** @return array<string, mixed> */
    protected static function versionPayload(string $inhalt = '<h1>Impressum</h1><p>Text</p>'): array
    {
        return [
            'typ' => 'impressum',
            'version_id' => 'uuid-1',
            'status' => 'backup',
            'versionsbezeichnung' => 'Version 1',
            'inhalt' => $inhalt,
        ];
    }
}
