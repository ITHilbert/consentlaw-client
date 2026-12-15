<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

use Illuminate\Contracts\Filesystem\Filesystem;
use ITHilbert\ConsentLaw\Support\FileFallbackStore;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * #3845 (Review-Nacharbeit zu AK12, features/robustheit.md) – Fehler des
 * Fallback-Speichers brechen die Seite nicht ab, werden aber geloggt.
 *
 * Das Dateisystem ist eine Attrappe, die bei jedem Zugriff wirft. Geprüft wird
 * über den echten Log-Kanal des AppTestCase (TestHandler).
 */
final class FallbackSpeicherFehlerTest extends AppTestCase
{
    private const KLARTEXT_TOKEN = 'geheimer-klartext-token-7f3a';

    private const FEHLER = 'Datentraeger-Fehler-91c4';

    private string $hash;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hash = substr(sha1(self::KLARTEXT_TOKEN), 0, 8);
    }

    /** @return array<string, array{string}> */
    public static function schreibendeMethoden(): array
    {
        return [
            'pruneGroup' => ['pruneGroup'],
            'forget' => ['forget'],
            'put' => ['put'],
            'flush' => ['flush'],
        ];
    }

    // AK12 / #3845
    #[DataProvider('schreibendeMethoden')]
    public function test_fehler_des_dateisystems_wirft_nicht_und_wird_geloggt(string $methode): void
    {
        $speicher = $this->speicherMitWerfendemDateisystem();
        $key = 'jobs.de.'.$this->hash;
        $this->assertSame(0, $this->anzahlWarnungen(), 'Vorbedingung: noch keine Warnung im Log.');

        match ($methode) {
            'pruneGroup' => $speicher->pruneGroup('jobs.de', $key),
            'forget' => $speicher->forget($key),
            'put' => $speicher->put($key, ['data' => ['x']]),
            'flush' => $speicher->flush(),
        };

        $this->assertWarnungGeschrieben($methode === 'pruneGroup' ? 'jobs.de' : ($methode === 'flush' ? null : $key));
    }

    // AK12 / #3845 – Lesefehler: kein Fallback (null), aber eine Warnung
    public function test_lesefehler_liefert_null_und_wird_geloggt(): void
    {
        $speicher = $this->speicherMitWerfendemDateisystem(existiert: true);
        $key = 'agb.de.'.$this->hash;
        $this->assertSame(0, $this->anzahlWarnungen(), 'Vorbedingung: noch keine Warnung im Log.');

        $this->assertNull($speicher->get($key));
        $this->assertWarnungGeschrieben($key);
    }

    // ── Helfer ───────────────────────────────────────────────────────────────

    private function speicherMitWerfendemDateisystem(bool $existiert = false): FileFallbackStore
    {
        $fehler = new RuntimeException(self::FEHLER);
        $disk = $this->createStub(Filesystem::class);

        if ($existiert) {
            $disk->method('exists')->willReturn(true);
        } else {
            $disk->method('exists')->willThrowException($fehler);
        }

        foreach (['get', 'put', 'delete', 'files', 'allFiles', 'deleteDirectory'] as $name) {
            $disk->method($name)->willThrowException($fehler);
        }

        return new FileFallbackStore($disk, 'consentlaw');
    }

    /** @return list<LogRecord> */
    private function warnungen(): array
    {
        return array_values(array_filter(
            $this->logHandler->getRecords(),
            static fn (LogRecord $r): bool => $r->level === Level::Warning,
        ));
    }

    private function anzahlWarnungen(): int
    {
        return count($this->warnungen());
    }

    /** Warnung mit Präfix, Schlüssel bzw. Gruppe und Fehlermeldung – nie der Klartext-Token. */
    private function assertWarnungGeschrieben(?string $schluesselOderGruppe): void
    {
        $this->assertNotSame([], $this->warnungen(), 'Der Fehler des Fallback-Speichers muss als Warnung geloggt werden.');

        $text = $this->logText();
        $warnung = $this->warnungen()[0];
        $this->assertStringStartsWith('[consentlaw]', $warnung->message);
        $this->assertStringContainsString(self::FEHLER, $text, 'Die Fehlermeldung gehört in die Warnung.');

        if ($schluesselOderGruppe !== null) {
            $this->assertStringContainsString($schluesselOderGruppe, $text, 'Schlüssel bzw. Gruppe gehören in die Warnung.');
        }

        $this->assertStringNotContainsString(self::KLARTEXT_TOKEN, $text, 'Der Klartext-Token darf nie im Log stehen.');
    }
}
