<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Illuminate\Http\Request as HttpRequest;
use ITHilbert\LaravelKit\Kit\MailSchutz;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Spec mail-schutz (#3242): Mit `consentlaw.mail_schutz.aktiv` läuft das Dokument-HTML
 * durch die Filterklasse aus `consentlaw.mail_schutz.klasse` (Standard laravel-kit MailSchutz).
 * Standard aus; fehlt die Klasse, bleibt die Ausgabe unverändert.
 */
final class MailSchutzTest extends AppTestCase
{
    private const ADRESSE = 'info@example.org';

    private const HTML_DOKUMENT = '<h1>Impressum</h1><p>Muster GmbH, Musterweg 1</p>'
        .'<p>E-Mail: <a href="mailto:info@example.org">info@example.org</a></p>'
        .'<p>Oder schreiben Sie an info@example.org.</p>';

    private const MARKDOWN_DOKUMENT = "# Impressum\n\nMuster GmbH, Musterweg 1\n\n"
        ."E-Mail: [info@example.org](mailto:info@example.org)\n\n"
        ."Oder schreiben Sie an info@example.org.";

    /** Baut die App mit der Option (vor dem Boot, falls der Provider sie dort liest). */
    private function mitOption(bool $aktiv, string $klasse = MailSchutz::class, bool $routen = false): void
    {
        $konfig = ['mail_schutz' => ['aktiv' => $aktiv, 'klasse' => $klasse]];

        if ($routen) {
            // mergeConfigFrom mischt flach: Teil-Arrays vollständig angeben.
            $konfig['routes'] = [
                'enabled' => true,
                'middleware' => ['web'],
                'prefix' => '',
                'layout' => null,
                'paths' => ['impressum' => 'impressum'],
            ];
        }

        $this->appNeuBauen('testing', $konfig);
    }

    /** @return array{0: int, 1: string} */
    private function seite(string $pfad): array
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

    private function pruefeUngeschuetzt(string $html): void
    {
        $this->assertStringContainsString('href="mailto:'.self::ADRESSE.'"', $html);
        // Link und freier Text (Markdown macht aus dem freien Text per Autolink ebenfalls einen Link).
        $this->assertGreaterThanOrEqual(3, substr_count($html, self::ADRESSE));
        $this->assertStringNotContainsString('data-kit-mail', $html);
    }

    private function pruefeGeschuetzt(string $html): void
    {
        $this->assertStringNotContainsString(self::ADRESSE, $html, 'Adresse steht im Klartext.');
        $this->assertStringNotContainsString('info%40example.org', $html);
        $this->assertStringNotContainsString('&#64;', $html);
        $this->assertStringNotContainsString(
            self::ADRESSE,
            html_entity_decode(rawurldecode($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'Adresse ist nur kodiert, nicht entfernt.',
        );
        $this->assertStringContainsString('data-kit-mail', $html);
        // Übriger Inhalt bleibt.
        $this->assertStringContainsString('<h1>Impressum</h1>', $html);
        $this->assertStringContainsString('Muster GmbH, Musterweg 1', $html);
        $this->assertStringContainsString('Oder schreiben Sie an', $html);
    }

    // AK1 – Option nicht gesetzt: Ausgabe wie bisher
    public function test_ohne_option_bleiben_adresse_und_mailto_unveraendert(): void
    {
        $this->api(['*' => $this->dokumentPayload(self::HTML_DOKUMENT, 'html')]);

        $html = $this->rendere('<x-consentlaw::impressum />');

        $this->pruefeUngeschuetzt($html);
        $this->assertStringContainsString(self::HTML_DOKUMENT, $html);
    }

    // AK1 – Option ausdrücklich false: exakt dieselbe Ausgabe wie ohne Option
    public function test_option_false_ergibt_exakt_die_ausgabe_ohne_option(): void
    {
        $this->api(['*' => $this->dokumentPayload(self::HTML_DOKUMENT, 'html')]);
        $ohneOption = $this->rendere('<x-consentlaw::impressum />');

        $this->mitOption(false);
        $this->api(['*' => $this->dokumentPayload(self::HTML_DOKUMENT, 'html')]);
        $mitFalse = $this->rendere('<x-consentlaw::impressum />');

        $this->pruefeUngeschuetzt($mitFalse);
        $this->assertSame($ohneOption, $mitFalse);
    }

    // AK1 – Env CONSENTLAW_MAIL_SCHUTZ schaltet die Option (Gegenstück zum Standard aus)
    public function test_env_schaltet_die_option_ein(): void
    {
        $this->setzeUmgebung('CONSENTLAW_MAIL_SCHUTZ', 'true');
        $this->appNeuBauen('testing');
        $this->api(['*' => $this->dokumentPayload(self::HTML_DOKUMENT, 'html')]);

        $this->assertTrue((bool) config('consentlaw.mail_schutz.aktiv'));
        $this->assertSame(MailSchutz::class, config('consentlaw.mail_schutz.klasse'));
        $this->pruefeGeschuetzt($this->rendere('<x-consentlaw::impressum />'));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function formate(): array
    {
        return [
            'html' => [self::HTML_DOKUMENT, 'html'],
            'markdown' => [self::MARKDOWN_DOKUMENT, 'markdown'],
        ];
    }

    // AK2 – Option an: Adresse verschwindet, data-kit-mail da, übriger Inhalt bleibt
    #[\PHPUnit\Framework\Attributes\DataProvider('formate')]
    public function test_option_an_entfernt_die_adresse_aus_dem_dokument(string $inhalt, string $format): void
    {
        // Gegenprobe: ohne Option steht die Adresse in genau diesem Dokument.
        $this->api(['*' => $this->dokumentPayload($inhalt, $format)]);
        $this->pruefeUngeschuetzt($this->rendere('<x-consentlaw::impressum />'));

        $this->mitOption(true);
        $this->api(['*' => $this->dokumentPayload($inhalt, $format)]);

        $this->pruefeGeschuetzt($this->rendere('<x-consentlaw::impressum />'));
    }

    /** @return array<string, array{0: string}> */
    public static function untauglicheKlassen(): array
    {
        return [
            'existiert nicht' => ['ITHilbert\\GibtEsNicht\\MailSchutz'],
            'ohne Methode html' => [\stdClass::class],
            'html nicht statisch' => [MailSchutzOhneStatischeMethode::class],
        ];
    }

    // AK3 – Filterklasse fehlt oder taugt nicht: Ausgabe wie AK1, kein Fehler
    #[\PHPUnit\Framework\Attributes\DataProvider('untauglicheKlassen')]
    public function test_untaugliche_filterklasse_laesst_die_ausgabe_unveraendert(string $klasse): void
    {
        $this->api(['*' => $this->dokumentPayload(self::HTML_DOKUMENT, 'html')]);
        $ohneOption = $this->rendere('<x-consentlaw::impressum />');

        $this->mitOption(true, $klasse);
        $this->api(['*' => $this->dokumentPayload(self::HTML_DOKUMENT, 'html')]);
        $html = $this->rendere('<x-consentlaw::impressum />');

        $this->pruefeUngeschuetzt($html);
        $this->assertSame($ohneOption, $html);
    }

    // AK4 – Komponente <x-consentlaw::document> direkt (alle Kurzformen laufen darüber)
    public function test_option_wirkt_in_der_dokument_komponente(): void
    {
        $this->mitOption(true);
        $this->api(['*' => $this->dokumentPayload(self::HTML_DOKUMENT, 'html')]);

        $this->pruefeGeschuetzt($this->rendere('<x-consentlaw::document type="datenschutz" />'));
    }

    // AK4 – Paket-Seite consentlaw::pages.document über die echte Route
    public function test_option_wirkt_in_der_paket_seite(): void
    {
        // Gegenprobe: Seite liefert das Dokument ohne Option mit Adresse.
        $this->mitOption(false, routen: true);
        $this->api(['*' => $this->dokumentPayload(self::HTML_DOKUMENT, 'html')]);
        [$status, $html] = $this->seite('impressum');
        $this->assertSame(200, $status);
        $this->pruefeUngeschuetzt($html);

        $this->mitOption(true, routen: true);
        $this->api(['*' => $this->dokumentPayload(self::HTML_DOKUMENT, 'html')]);
        [$status, $html] = $this->seite('impressum');

        $this->assertSame(200, $status);
        $this->pruefeGeschuetzt($html);
    }
}

/** AK3: hat `html`, aber nicht statisch – darf nicht aufgerufen werden. */
final class MailSchutzOhneStatischeMethode
{
    public function html(string $html): string
    {
        return '';
    }
}
