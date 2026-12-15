# Prüfung: fallback-token-3839 — 2026-12-15

Branch `task/fallback-token-3839` (ausgecheckt), 3 Commits über `main` (Spec, Test, Code). Spec: `.project/specs/features/robustheit.md` AK12 (Kontext AK11).
Tests aus dem Host: `php vendor/bin/phpunit -c packages/consentlaw-client/phpunit.xml <datei>`.

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| AK12 „wenn mit dem aktuellen Token tatsächlich abgerufen wird und consentLaw den Inhalt liefert …, dann wird die Fallback-Datei des früheren Tokens gelöscht“ | bestanden | `FallbackTokenWechselTest::test_erfolgreicher_abruf_mit_neuem_token_loescht_die_datei_des_frueheren_tokens` grün (echte Datei auf Disk, Merkmal-Suche in allen Fallback-Dateien); Code `ContentResolver.php` Aufruf nach `put` |
| AK12 „… oder mit 404 antwortet, dann wird die Fallback-Datei des früheren Tokens gelöscht“ | bestanden | `test_404_mit_neuem_token_loescht_die_datei_des_frueheren_tokens` grün, Vorbedingung „tatsächlich abgerufen“ über Aufrufzähler geprüft |
| AK12 „für jeden Typ (Dokumente, Jobs, Kundenstimmen)“ | bestanden | DataProvider `typen` (agb, jobs, testimonials) in allen Haupttests; alle drei Endpoints übergeben `group:` (`DocumentEndpoint`, `JobsEndpoint`, `TestimonialsEndpoint`); `grep resolve(` zeigt keine weiteren Aufrufer |
| AK12 „und unabhängig von `fallback.enabled`“ | bestanden | `test_aufraeumen_auch_bei_abgeschaltetem_fallback` (3 Typen × Erfolg/404) grün; Aufruf steht außerhalb `if ($this->fallbackEnabled)` |
| AK12 „Fallback-Dateien anderer Typen … bleiben“ | bestanden | `test_abruf_ohne_locale_laesst_andere_typen_…` / `test_abruf_mit_locale_…` (testimonials bleibt); Regex-Sonde: Gruppe `agb` trifft nicht `agbx.<hash>`, `cookie-richtlinie` nur sich selbst. Getestet nur über Dokument-Abrufe im Erfolgsfall (siehe sollte 2) |
| AK12 „… und anderer Sprachen bleiben“ | bestanden | Tests: `agb` ohne Locale lässt `agb.de`/`agb.en` stehen, `agb.de` lässt `agb.<hash>`/`agb.en` stehen; Regex-Sonde: `jobs.de` trifft nur `jobs.de.<hash>`, nicht `jobs.<hash>`; Muster erlaubt genau ein Segment nach der Gruppe |
| AK12 „bei einer Störung wird nichts gelöscht“ | bestanden | `test_stoerung_mit_neuem_token_loescht_nichts` (500, 3 Typen) grün; Störungspfad `beiStoerung` ruft kein Aufräumen; Sperrvermerk- und Cache-Pfad (kein tatsächlicher Abruf) ebenfalls nicht |
| AK12 „Ein eigener Fallback-Speicher ohne Aufräum-Fähigkeit funktioniert unverändert weiter“ | bestanden | `test_eigener_fallback_speicher_ohne_aufraeumen_funktioniert_weiter` (nur `FallbackStore`, 3 Typen, Erfolg und 404) grün; `FallbackStore` unverändert, Aufräumen über optionales `PrunableFallbackStore` per `instanceof` |
| Kontext AK11 „404 löscht den Fallback … Fallback-Dateien anderer Inhalte bleiben“ | bestanden | `FallbackNach404Test` grün (10); `forget($key)` unverändert vor dem Aufräumen |
| Randfall: eigene Datei des aktuellen Tokens bleibt | bestanden | `pruneGroup` überspringt `basename(file($keepKey))`; Test prüft `assertFileExists(... TOKEN_B)` |
| Randfall: Altbestand ohne Hash-Segment (z. B. `agb.de.json`) | nicht zutreffend | Schlüssel enthielt seit dem ersten Commit (`4b14206`) den Token-Hash (`git log -S`) |

## Sicherheit
- Kein Request-Eingang, keine Mandanten- oder Rechtegrenze berührt (Paket mit einem konfigurierten Token je App; keine App baut `ConsentLawClient` mit zweitem Token, `grep` über `/home/joerg/projekte/*/app|routes|config`).
- Löschen nur innerhalb `consentlaw.fallback`-Pfad und nur Dateinamen nach Muster `^<gruppe>\.[^./]+\.json$`, Gruppe per `preg_quote` und `safe()` entschärft – kein Pfad-Ausbruch.
- Kein Token im Log oder in Dateinamen (nur 8 Zeichen SHA1).
- Ziel des Tasks (Personendaten früherer Tokens nicht liegen lassen) ist erfüllt.

## Regressionen
- `tests/FallbackTokenWechselTest.php` — OK (20 Tests, 88 Assertions)
- `tests/FallbackNach404Test.php` — OK (10)
- `tests/KernablaufTest.php` — OK (17)
- `tests/NichtVeroeffentlichtCacheTest.php` — OK (20)
- `tests/AusfallWartezeitTest.php` — OK (15)
- `tests/SetupTest.php` — OK (1)
- `tests/StoerungsEventsTest.php` — OK (26)
- Pint `--test` auf geänderte Dateien: passed

## Funde: 0 muss, 2 sollte, 0 kann
- sollte: `FileFallbackStore::pruneGroup()` hat einen leeren `catch (Throwable)` nur mit Kommentar (Rule `programmieren/fehlerbehandlung.md`: nie leerer catch). Nicht werfen ist per Interface richtig, ein `Log::warning` würde aber ein stilles Scheitern sichtbar machen; gleiches Muster in der übrigen Klasse ist Altlast.
- sollte: „andere Typen und anderer Sprachen bleiben“ ist im Test nur über Dokument-Abrufe im Erfolgsfall abgedeckt, nicht im 404-Pfad und nicht für Jobs/Kundenstimmen mit Locale (Code-Pfad identisch, per Regex-Sonde bestätigt).

## Neue Tasks: #3845 FileFallbackStore – Nacharbeit aus Review fallback-token-3839

## Fazit: freigegeben
