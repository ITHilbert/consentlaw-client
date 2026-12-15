<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request as HttpRequest;
use ITHilbert\ConsentLaw\Data\Testimonial;
use ITHilbert\ConsentLaw\Facades\ConsentLaw;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Spec features/testimonials.md (#3832) – AK7: programmatischer Zugriff und Wartung.
 */
final class TestimonialsTest extends AppTestCase
{
    use TestimonialsPayload;

    // AK7
    public function test_ak7_all_liefert_testimonial_objekte_mit_allen_feldern(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload()]);

        $stimmen = ConsentLaw::testimonials()->all();

        $this->assertCount(1, $stimmen);
        $stimme = $stimmen->first();
        $this->assertInstanceOf(Testimonial::class, $stimme);
        $this->assertSame(5, $stimme->id);
        $this->assertSame('Anna Muster', $stimme->name);
        $this->assertSame('Muster GmbH', $stimme->firma);
        $this->assertSame("Super\nArbeit", $stimme->text);
        $this->assertSame(5, $stimme->sterne);
        $this->assertInstanceOf(CarbonImmutable::class, $stimme->datum);
        $this->assertSame('2026-11-02', $stimme->datum->format('Y-m-d'));
    }

    // AK7
    public function test_ak7_optionale_felder_null_werden_null(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['firma' => null, 'sterne' => null, 'datum' => null])]);

        $stimme = $this->client()->testimonials()->all()->first();

        $this->assertInstanceOf(Testimonial::class, $stimme);
        $this->assertNull($stimme->firma);
        $this->assertNull($stimme->sterne);
        $this->assertNull($stimme->datum);
    }

    /** @return array<string, array{0: mixed, 1: ?int}> */
    public static function sterneWerte(): array
    {
        return [
            '1' => [1, 1],
            '5' => [5, 5],
            '0' => [0, null],
            '6' => [6, null],
            'negativ' => [-2, null],
        ];
    }

    // AK7 (Datenobjekt: sterne nur 1–5, sonst null)
    #[DataProvider('sterneWerte')]
    public function test_ak7_from_api_laesst_nur_sterne_1_bis_5_zu(mixed $roh, ?int $erwartet): void
    {
        $stimme = Testimonial::fromApi(['id' => 1, 'name' => 'N', 'firma' => null, 'text' => 'T', 'sterne' => $roh, 'datum' => null]);

        $this->assertSame($erwartet, $stimme->sterne);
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

    // AK7 (Regression #3832-Prüfung: datum „als Datum oder null“, nie Exception)
    #[DataProvider('ungueltigeDaten')]
    public function test_ak7_from_api_macht_ungueltiges_datum_zu_null(string $roh): void
    {
        $stimme = Testimonial::fromApi(['id' => 1, 'name' => 'N', 'firma' => null, 'text' => 'T', 'sterne' => null, 'datum' => $roh]);

        $this->assertNull($stimme->datum);
        $this->assertSame('N', $stimme->name);
    }

    // AK7
    public function test_ak7_echtheit_hinweis_liefert_den_hinweis(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload()]);

        $this->assertSame(self::HINWEIS, ConsentLaw::testimonials()->echtheitHinweis());
    }

    // AK7
    public function test_ak7_flush_verwirft_den_cache_und_der_naechste_abruf_fragt_die_api(): void
    {
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['name' => 'Alt-Name'])]);
        ConsentLaw::testimonials()->all();
        ConsentLaw::testimonials()->all();
        $this->assertCount(1, $this->testimonialsAufrufe(), 'Gegenprobe: Ohne flush greift der Cache.');

        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['name' => 'Neu-Name'])]);
        ConsentLaw::flush();
        $stimme = ConsentLaw::testimonials()->all()->first();

        $this->assertCount(2, $this->testimonialsAufrufe());
        $this->assertSame('Neu-Name', $stimme?->name);
    }

    // AK7
    public function test_ak7_neu_laden_endpunkt_nimmt_den_typ_testimonials_an(): void
    {
        $this->appNeuBauen('local', ['refresh_button' => true]);
        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['name' => 'Alt-Name'])]);
        $this->assertStringContainsString('Alt-Name', $this->rendere('<x-consentlaw::testimonials />'));

        $this->api(['/api/testimonials/' => $this->testimonialsPayload(['name' => 'Neu-Name'])]);
        $status = $this->postNeuLaden('testimonials');

        $this->assertSame(302, $status);
        $this->assertCount(2, $this->testimonialsAufrufe());
        $this->assertStringContainsString('Neu-Name', $this->rendere('<x-consentlaw::testimonials />'));
    }

    /** Schickt einen POST mit CSRF-Token an die Neu-laden-Route (wie NeuLadenButtonTest). */
    private function postNeuLaden(string $typ): int
    {
        $store = $this->app['session']->driver();
        $store->start();
        $token = (string) $store->token();
        $store->save();

        $anfrage = HttpRequest::create(
            'http://localhost/consentlaw/neu-laden/'.$typ,
            'POST',
            ['_token' => $token],
            [$store->getName() => $store->getId()],
            [],
            ['REMOTE_ADDR' => '203.0.113.5', 'HTTP_REFERER' => 'http://localhost/seite'],
        );
        $this->app->instance('request', $anfrage);

        try {
            return $this->app['router']->dispatch($anfrage)->getStatusCode();
        } catch (HttpExceptionInterface $e) {
            return $e->getStatusCode();
        }
    }
}
