<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Feature banner-komponente, Aufgabe T2: `<x-consentlaw::cookie-einstellungen />` (AK5, AK6, AK8, Randfall 3).
 *
 * AK8: Das Element ist ein <button type="button"> ohne href (kein <a href="#">, kein javascript:).
 * AK5 gilt für die Schaltfläche: Text, Slot, Attribute, Datenattribut data-consentlaw-cookie-einstellungen
 * statt Inline-JavaScript (#3559).
 */
final class CookieEinstellungenKomponenteTest extends AppTestCase
{
    private const LINK = '<x-consentlaw::cookie-einstellungen />';

    private function aktiv(): void
    {
        $this->konfig('token', 'abc123');
        $this->konfig('banner.enabled', true);
    }

    /** Die Schaltfläche samt Inhalt. */
    private function element(string $html): string
    {
        $this->assertSame(1, preg_match('/<button\b[^>]*>.*?<\/button>/s', $html, $m), 'Ein <button> in der Ausgabe.');

        return $m[0];
    }

    /** Starttag der Schaltfläche. */
    private function starttag(string $html): string
    {
        preg_match('/<button\b[^>]*>/', $html, $m);

        return $m[0] ?? '';
    }

    /** @return array<string, array{mixed}> */
    public static function tokenLeer(): array
    {
        return ['nicht gesetzt (null)' => [null], 'leer gesetzt' => ['']];
    }

    // AK5
    public function test_rendert_link_mit_text_cookie_einstellungen(): void
    {
        $this->aktiv();

        $element = $this->element($this->rendere(self::LINK));

        $this->assertSame('Cookie-Einstellungen', trim(strip_tags($element)));
    }

    // AK5 (#3559)
    public function test_ak5_schaltflaeche_traegt_das_datenattribut_fuer_banner_js(): void
    {
        $this->aktiv();

        $start = $this->starttag($this->rendere(self::LINK));

        $this->assertMatchesRegularExpression('/\sdata-consentlaw-cookie-einstellungen(\s|=|>)/', $start, 'banner.js öffnet den Banner über dieses Attribut.');
    }

    // AK5 (#3559), Randfall 3
    public function test_ak5_kein_inline_javascript_an_der_schaltflaeche(): void
    {
        $this->aktiv();

        $html = $this->rendere(self::LINK);

        $this->assertStringNotContainsStringIgnoringCase('onclick', $html, 'Kein onclick: wirkt sonst nicht bei CSP ohne unsafe-inline.');
        $this->assertStringNotContainsString('window.ConsentLaw', $html, 'Kein Aufruf im HTML; banner.js übernimmt den Klick.');
        $this->assertStringNotContainsStringIgnoringCase('javascript:', $html);
        $this->assertDoesNotMatchRegularExpression('/<script\b/i', $html, 'Auch kein eigenes Script-Tag.');
    }

    // AK5, Randfall 3
    public function test_html_enthaelt_kein_window_cookiescript_mehr(): void
    {
        $this->aktiv();

        $html = $this->rendere(self::LINK);

        $this->assertStringContainsString('data-consentlaw-cookie-einstellungen', $html, 'Gegenprobe: Die Schaltfläche ist da.');
        // einzelwort: Die Komponenten-Ausgabe ist nur Style und Button, der Begriff steht dort sonst nie.
        $this->assertStringNotContainsString('window.CookieScript', $html);
    }

    // AK8
    public function test_element_ist_button_type_button(): void
    {
        $this->aktiv();

        $start = $this->starttag($this->rendere(self::LINK));

        $this->assertNotSame('', $start, 'Ein <button> in der Ausgabe.');
        $this->assertSame(1, preg_match('/\stype="button"/', $start), 'type="button" verhindert das Absenden umgebender Formulare.');
    }

    // AK8
    public function test_kein_link_und_kein_href_oder_javascript_ziel(): void
    {
        $this->aktiv();

        $html = $this->rendere(self::LINK);

        $this->assertSame(1, preg_match('/<button\b/', $html), 'Gegenprobe: Die Schaltfläche wird gerendert.');
        $this->assertSame(0, preg_match('/<a\b/i', $html), 'Kein <a>-Element.');
        $this->assertSame(0, preg_match('/\shref\s*=/i', $html), 'Kein href-Attribut.');
        $this->assertStringNotContainsStringIgnoringCase('javascript:', $html);
    }

    // AK8
    public function test_mit_slot_und_attributen_bleibt_es_eine_schaltflaeche_ohne_href(): void
    {
        $this->aktiv();

        $html = $this->rendere('<x-consentlaw::cookie-einstellungen class="x" data-test="c">Eigener Text</x-consentlaw::cookie-einstellungen>');
        $start = $this->starttag($html);

        $this->assertSame(1, preg_match('/\stype="button"/', $start));
        $this->assertSame(0, preg_match('/<a\b/i', $html));
        $this->assertSame(0, preg_match('/\shref\s*=/i', $html));
        $this->assertStringNotContainsStringIgnoringCase('javascript:', $html);
    }

    // AK5
    public function test_slot_ersetzt_den_text(): void
    {
        $this->aktiv();

        $element = $this->element($this->rendere('<x-consentlaw::cookie-einstellungen>Cookies verwalten</x-consentlaw::cookie-einstellungen>'));

        $this->assertSame('Cookies verwalten', trim(strip_tags($element)));
        $this->assertStringNotContainsString('Cookie-Einstellungen', $element);
    }

    // AK5
    public function test_attribute_landen_am_link(): void
    {
        $this->aktiv();

        $html = $this->rendere('<x-consentlaw::cookie-einstellungen class="footer-link text-muted" data-test="cookie-link" />');
        $start = $this->starttag($html);

        $this->assertStringContainsString('footer-link text-muted', $start);
        $this->assertSame(1, preg_match('/\sclass="[^"]*footer-link text-muted[^"]*"/', $start));
        $this->assertStringContainsString('data-test="cookie-link"', $start);
    }

    // AK6
    #[DataProvider('tokenLeer')]
    public function test_ohne_token_ist_die_ausgabe_leer(mixed $token): void
    {
        // Gegenprobe: aktiv gibt es den Link.
        $this->aktiv();
        $this->assertStringContainsString('Cookie-Einstellungen', $this->rendere(self::LINK));

        $this->konfig('token', $token);

        $this->assertSame('', trim($this->rendere(self::LINK)));
    }

    // AK6
    public function test_ausgeschaltet_ist_die_ausgabe_leer_auch_mit_token(): void
    {
        // Gegenprobe: eingeschaltet gibt es den Link.
        $this->aktiv();
        $this->assertStringContainsString('Cookie-Einstellungen', $this->rendere(self::LINK));

        $this->konfig('banner.enabled', false);

        $this->assertSame('', trim($this->rendere(self::LINK)));
    }

    // AK6
    public function test_ausgeschaltet_ist_auch_mit_slot_leer(): void
    {
        $this->aktiv();
        $this->assertStringContainsString('Eigener Text', $this->rendere('<x-consentlaw::cookie-einstellungen>Eigener Text</x-consentlaw::cookie-einstellungen>'));

        $this->konfig('banner.enabled', false);

        $this->assertSame('', trim($this->rendere('<x-consentlaw::cookie-einstellungen>Eigener Text</x-consentlaw::cookie-einstellungen>')));
    }
}
