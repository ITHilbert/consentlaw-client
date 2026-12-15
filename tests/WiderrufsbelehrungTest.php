<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Illuminate\Http\Request as HttpRequest;
use ITHilbert\ConsentLaw\Facades\ConsentLaw;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Spec features/widerrufsbelehrung.md – neuer Rechtstext-Typ `widerrufsbelehrung` (#3690).
 */
final class WiderrufsbelehrungTest extends AppTestCase
{
    // AK1
    public function test_ak1_komponente_ruft_den_widerrufsbelehrung_endpunkt_ab_und_zeigt_den_inhalt(): void
    {
        $this->api(['/api/widerrufsbelehrung/' => $this->dokumentPayload('# Widerrufsrecht')]);

        $html = $this->rendere('<x-consentlaw::widerrufsbelehrung />');

        $this->assertStringContainsString('Widerrufsrecht', $html);
        $this->assertCount(1, array_filter($this->aufrufe, static fn (string $url): bool => str_contains($url, '/api/widerrufsbelehrung/')));
    }

    // AK1
    public function test_ak1_komponente_rendert_wie_agb(): void
    {
        $this->api(['*' => $this->dokumentPayload("# Titel\n\nText **fett**")]);

        $agb = $this->rendere('<x-consentlaw::agb />');
        $widerruf = $this->rendere('<x-consentlaw::widerrufsbelehrung />');

        $this->assertSame(
            str_replace('agb', 'TYP', $agb),
            str_replace('widerrufsbelehrung', 'TYP', $widerruf),
        );
    }

    // AK2
    public function test_ak2_programmatischer_abruf(): void
    {
        $this->api(['/api/widerrufsbelehrung/' => $this->dokumentPayload('Belehrung über das Widerrufsrecht')]);

        $this->assertStringContainsString('Belehrung über das Widerrufsrecht', $this->client()->widerrufsbelehrung()->content());
        $this->assertStringContainsString('Belehrung über das Widerrufsrecht', $this->client()->document('widerrufsbelehrung')->content());
        $this->assertStringContainsString('Belehrung über das Widerrufsrecht', ConsentLaw::widerrufsbelehrung()->content());
    }

    // AK3
    public function test_ak3_optionale_route_mit_standard_pfaden(): void
    {
        $standard = require __DIR__.'/../src/Config/consentlaw.php';
        $routen = $standard['routes'];
        $routen['enabled'] = true;

        $this->appNeuBauen('testing', ['routes' => $routen]);
        $this->api(['/api/widerrufsbelehrung/' => $this->dokumentPayload('Inhalt der Belehrung')]);

        $this->assertTrue($this->app['router']->has('consentlaw.widerrufsbelehrung'));

        [$status, $html] = $this->aufruf('widerrufsbelehrung');

        $this->assertSame(200, $status);
        $this->assertStringContainsString('Inhalt der Belehrung', $html);
        $this->assertStringContainsString('<title>Widerrufsbelehrung', $html);
    }

    // AK3
    public function test_ak3_ohne_eingeschaltete_routen_keine_route(): void
    {
        $this->assertFalse($this->app['router']->has('consentlaw.widerrufsbelehrung'));
    }

    // AK4
    public function test_ak4_ohne_online_version_leer_wie_agb_und_ohne_stoerung(): void
    {
        $events = $this->fangeEvents();
        $this->api(['*' => 404]);

        $agb = trim($this->rendere('<x-consentlaw::agb>Kein Text</x-consentlaw::agb>'));
        $widerruf = trim($this->rendere('<x-consentlaw::widerrufsbelehrung>Kein Text</x-consentlaw::widerrufsbelehrung>'));

        $this->assertSame(str_replace('agb', 'TYP', $agb), str_replace('widerrufsbelehrung', 'TYP', $widerruf));
        $this->assertCount(0, $events, 'Ein 404 ist keine Störung.');
    }

    /** @return array{0: int, 1: string} */
    private function aufruf(string $pfad): array
    {
        $anfrage = HttpRequest::create('http://localhost/'.$pfad, 'GET');
        $this->app->instance('request', $anfrage);

        try {
            $antwort = $this->app['router']->dispatch($anfrage);
        } catch (HttpExceptionInterface $e) {
            return [$e->getStatusCode(), ''];
        }

        return [$antwort->getStatusCode(), (string) $antwort->getContent()];
    }
}
