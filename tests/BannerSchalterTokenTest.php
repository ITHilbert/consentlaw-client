<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use ITHilbert\ConsentLaw\Exceptions\MissingTokenException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Restpunkte #3507: Schalterwerte (banner AK10), getrimmter Token (banner AK11, rueckmeldung AK14),
 * keine doppelten Attribute an der Schaltfläche (banner AK12).
 */
final class BannerSchalterTokenTest extends AppTestCase
{
    private const BANNER = '<x-consentlaw::banner />';

    private const LINK = '<x-consentlaw::cookie-einstellungen />';

    private function mitToken(string $token = 'abc123'): void
    {
        $this->konfig('token', $token);
        $this->konfig('base_url', 'https://www.consentlaw.eu');
    }

    /** @return array<string, array{mixed}> */
    public static function ausWerte(): array
    {
        return [
            'false' => ['false'], '0' => ['0'], 'off' => ['off'], 'no' => ['no'], 'leer' => [''],
            'OFF' => ['OFF'], 'No' => ['No'], 'bool false' => [false], 'int 0' => [0],
        ];
    }

    /** @return array<string, array{mixed}> */
    public static function anWerte(): array
    {
        return [
            'true' => ['true'], '1' => ['1'], 'on' => ['on'], 'yes' => ['yes'], 'YES' => ['YES'],
            'bool true' => [true], 'unbekannt aus' => ['aus'], 'unbekannt foo' => ['foo'],
        ];
    }

    // AK10
    #[DataProvider('ausWerte')]
    public function test_ak10_ausschaltwerte_lassen_banner_und_schaltflaeche_leer(mixed $wert): void
    {
        $this->mitToken();
        $this->konfig('banner.enabled', $wert);

        $this->assertSame('', trim($this->rendere(self::BANNER)));
        $this->assertSame('', trim($this->rendere(self::LINK)));
    }

    // AK10
    #[DataProvider('anWerte')]
    public function test_ak10_einschaltwerte_und_unbekannte_werte_lassen_banner_an(mixed $wert): void
    {
        $this->mitToken();
        $this->konfig('banner.enabled', $wert);

        $this->assertStringContainsString('banner.js?token=abc123', $this->rendere(self::BANNER));
        $this->assertStringContainsString('<button', $this->rendere(self::LINK));
    }

    // AK11
    public function test_ak11_token_nur_aus_leerzeichen_gilt_als_nicht_gesetzt(): void
    {
        $this->mitToken("  \t ");
        $this->konfig('banner.enabled', true);

        $this->assertSame('', trim($this->rendere(self::BANNER)));
        $this->assertSame('', trim($this->rendere(self::LINK)));
    }

    // AK11
    public function test_ak11_token_mit_leerzeichen_aussen_steht_getrimmt_im_src(): void
    {
        $this->mitToken('  abc123 ');
        $this->konfig('banner.enabled', true);

        $this->assertStringContainsString('src="https://www.consentlaw.eu/banner.js?token=abc123"', $this->rendere(self::BANNER));
    }

    // AK12
    public function test_ak12_onclick_und_href_werden_nicht_uebernommen_andere_attribute_bleiben(): void
    {
        $this->mitToken();
        $this->konfig('banner.enabled', true);

        $html = $this->rendere('<x-consentlaw::cookie-einstellungen onclick="alert(1)" href="#x" class="x" />');

        $this->assertSame(1, preg_match_all('/<button\b[^>]*>/i', $html, $treffer));
        $button = $treffer[0][0];
        $this->assertStringNotContainsStringIgnoringCase('onclick', $button, 'kein onclick (#3559)');
        $this->assertStringContainsString('data-consentlaw-cookie-einstellungen', $button);
        $this->assertStringNotContainsString('alert(1)', $button);
        $this->assertStringNotContainsString('href=', $button);
        $this->assertStringContainsString('class="x"', $button);
    }

    // AK12 (#3638)
    public function test_ak12_onclick_und_href_in_anderer_schreibweise_werden_nicht_uebernommen(): void
    {
        $this->mitToken();
        $this->konfig('banner.enabled', true);

        $html = $this->rendere('<x-consentlaw::cookie-einstellungen onClick="alert(1)" ONCLICK="alert(2)" HREF="#x" Href="#y" class="x" />');

        $this->assertSame(1, preg_match_all('/<button\b[^>]*>/i', $html, $treffer));
        $button = $treffer[0][0];
        $this->assertStringNotContainsStringIgnoringCase('onclick', $button);
        $this->assertStringNotContainsStringIgnoringCase('href', $button);
        $this->assertStringNotContainsString('alert(', $button);
        $this->assertStringContainsString('class="x"', $button);
    }

    // AK12 (#3638)
    public function test_ak12_datenattribut_steht_genau_einmal_auch_wenn_der_host_es_mitgibt(): void
    {
        $this->mitToken();
        $this->konfig('banner.enabled', true);

        $html = $this->rendere('<x-consentlaw::cookie-einstellungen data-consentlaw-cookie-einstellungen="x" DATA-CONSENTLAW-COOKIE-EINSTELLUNGEN="y" class="x" />');

        $this->assertSame(1, preg_match_all('/<button\b[^>]*>/i', $html, $treffer));
        $button = $treffer[0][0];
        $this->assertSame(1, substr_count(strtolower($button), 'data-consentlaw-cookie-einstellungen'));
        $this->assertStringContainsString('class="x"', $button);
    }

    // AK7 (README zu AK10, AK12)
    public function test_ak7_readme_nennt_schalterwerte_und_gefilterte_attribute(): void
    {
        $readme = (string) file_get_contents(__DIR__.'/../README.md');

        $this->assertMatchesRegularExpression('/CONSENTLAW_BANNER_ENABLED[\s\S]{0,400}`off`[\s\S]{0,100}`no`/u', $readme);
        $this->assertMatchesRegularExpression('/`onclick`[^\n]*`href`[^\n]*nicht übernommen/u', $readme);
    }

    // rueckmeldung AK14
    public function test_ak14_token_nur_aus_leerzeichen_ist_nicht_konfiguriert_und_wirft_missing_token(): void
    {
        $this->konfig('token', '   ');

        $this->assertFalse($this->client()->isConfigured());
        $this->expectException(MissingTokenException::class);
        $this->client()->document('impressum');
    }

    // rueckmeldung AK14
    public function test_ak14_api_wird_mit_getrimmtem_token_aufgerufen(): void
    {
        $this->konfig('token', ' abc123  ');
        $this->api(['*' => $this->dokumentPayload('# Impressum')]);

        $this->client()->document('impressum')->get();

        $this->assertNotEmpty($this->aufrufe);
        foreach ($this->aufrufe as $url) {
            $this->assertStringEndsWith('/abc123', parse_url($url, PHP_URL_PATH) ?: '', $url);
        }
    }
}
