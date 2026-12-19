<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Feature verwaltung/online-stellen – AK7: README-Abschnitt „Verwaltung“ und Changelog 1.11.0.
 */
final class VerwaltungOnlineStellenReadmeTest extends TestCase
{
    /** Text eines Abschnitts zweiter Ebene (Überschrift bis zur nächsten „## “-Überschrift). */
    private function abschnitt(string $titel): string
    {
        $readme = (string) file_get_contents(__DIR__.'/../README.md');

        if (preg_match('/^## '.preg_quote($titel, '/').'[^\n]*\n(.*?)(?=^## |\z)/ms', $readme, $m) !== 1) {
            $this->fail("Die README hat keinen Abschnitt „## {$titel}“.");
        }

        return $m[1];
    }

    // AK7
    public function test_verwaltung_nennt_methode_und_faehigkeit(): void
    {
        $abschnitt = $this->abschnitt('Verwaltung');

        $this->assertStringContainsString('onlineStellen', $abschnitt);
        $this->assertStringContainsString('rechtstexte:veroeffentlichen', $abschnitt);
        $this->assertStringNotContainsString('Online-Stellen gibt es nicht', $abschnitt, 'Veralteter Satz aus Stufe 1.');
    }

    // AK7
    public function test_verwaltung_nennt_hinweis_konflikt_und_fake(): void
    {
        $abschnitt = $this->abschnitt('Verwaltung');

        $this->assertMatchesRegularExpression('/`[^`\n]*hinweis[^`\n]*`|erbtGlobaleFassung/', $abschnitt, 'Hinweis zur globalen Fassung.');
        $this->assertStringContainsString('VerwaltungKonfliktException', $abschnitt);
        $this->assertStringContainsString('onlineGestellt', $abschnitt);
    }

    // AK7
    public function test_changelog_nennt_1_11_0_als_neuesten_eintrag(): void
    {
        $changelog = $this->abschnitt('Changelog');

        $this->assertSame(1, preg_match('/^### (\S+)/m', $changelog, $m), 'Changelog ohne Versionseintrag.');
        $this->assertSame('1.11.0', $m[1]);
    }
}
