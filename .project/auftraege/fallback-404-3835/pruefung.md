# Prüfung: fallback-404-3835 — 2026-12-15

Bereich: `main..task/fallback-404-3835` (0e2d259 Spec, 13c9dec Code). Kriterien: `.project/specs/features/robustheit.md` AK11 (neu), AK1d, AK2 und AK8 (berührt).

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| AK11 „wenn consentLaw beim tatsächlichen Abruf mit 404 antwortet, dann wird die Fallback-Datei dieses Inhalts gelöscht“ | bestanden | `FallbackNach404Test::test_404_nach_ablauf_der_ttl_loescht…` grün und prüft, ob die API wirklich aufgerufen wurde (`anzahlAufrufe() >= 2`) und ob die Datei fehlt. Gegenprobe: In einer Kopie ohne `$this->fallback->forget($key)` schlagen alle 7 Tests fehl. |
| AK11 „für jeden Typ (Dokumente, Jobs, Kundenstimmen)“ | bestanden | Der DataProvider deckt `agb`, `jobs` und `testimonials` ab, alle grün. Alle drei Endpoints laufen über `ContentResolver::resolve()` (`src/Endpoints/*Endpoint.php`). Weitere Dokumenttypen nutzen denselben `DocumentEndpoint`, daher sind sie nur durch Lesen geprüft. |
| AK11 „Fallback-Dateien anderer Inhalte bleiben“ | bestanden | `test_404_eines_inhalts_laesst_die_fallback_datei_eines_anderen_typs_stehen` grün: Die AGB-Datei bleibt mit Inhalt erhalten. Der Schlüssel enthält Typ, Locale und Token-Hash, daher löscht ein 404 auch keine andere Locale (geprüft durch Lesen von `cacheKey()`). |
| AK11 „eine spätere Störung liefert für diesen Inhalt nichts aus dem Fallback“ | bestanden | `test_spaetere_stoerung_liefert…` (alle 3 Typen) grün. Der Test lässt den 404-Vermerk ablaufen und erzeugt dann eine echte Störung (500) mit HTTP-Aufruf. |
| AK11 Randfall README „auch bei abgeschaltetem Fallback“ | bestanden (nur per Sonde) | Eigene Sonde: Die Fallback-Datei liegt, `fallback.enabled=false`, die API antwortet 404, danach ist die Datei gelöscht (grün). Im Branch fehlt dazu ein Test, siehe sollte. |
| AK11 Randfall Cache aus (`cache.enabled=false`) | bestanden (nur per Sonde) | Eigene Sonde: Nach 404 ist die Datei gelöscht, ein wiederholter 404 bringt keinen Fehler, eine anschließende Störung (503) liefert `null`. |
| AK1d „Gegeben eine 404-Antwort … dann wird nichts geliefert … auch wenn eine Fallback-Datei existiert“ | bestanden | `KernablaufTest` 17/17 und `FallbackNach404Test` grün |
| AK2 „anderer Fehlerstatus als 404 … dann wird wie bei einer Störung der Fallback geliefert“ | bestanden | `FehlerstatusTest` 10/10 grün. `forget()` steht nur im Zweig für Status 404 (`ContentResolver.php:110–119`). |
| AK8 „404 … innerhalb der Cache-TTL erneut abgerufen … kein HTTP-Aufruf“, „kein Retry“, „bei deaktiviertem Cache nicht gecacht“ | bestanden | `NichtVeroeffentlichtCacheTest` 20/20 grün. Die Reihenfolge Löschen → Log → Vermerk ist unverändert. |
| ZIEL „ohne andere Inhalte oder das Störungsverhalten zu beschädigen“ | bestanden | `AusfallWartezeitTest` 15/15 und `StoerungsEventsTest` 26/26 grün |

## Sicherheit
- Der Dateiname kommt aus dem bestehenden `FileFallbackStore::file()`, das den Schlüssel auf `[a-z0-9._-]` begrenzt. Dadurch ist kein Path Traversal möglich. Der Schlüssel stammt aus Typ, Locale und Token-Hash, nicht aus dem Request.
- `FileFallbackStore::forget()` fängt Fehler beim Löschen ab, sodass der 404-Pfad bei Dateisystemfehlern nicht abbricht. Ein eigener `FallbackStore`, dessen `forget()` wirft, würde den 404-Pfad dagegen abbrechen. Der Vertrag (`Contracts/FallbackStore.php`) legt das nicht fest. Derzeit bindet keine App unter `/home/joerg/projekte/*/app|module` einen eigenen Store (grep ohne Treffer), siehe kann.
- Personendaten: Die Löschung greift nur für den Token-Hash des aktuellen Tokens. Dateien eines alten Tokens bleiben bis `consentlaw:flush` liegen. Das liegt außerhalb der Spec, siehe Task #3839.

## Regressionen
Jede Datei wurde einmal mit `../../vendor/bin/phpunit <datei>` im Paketordner ausgeführt:
- tests/FallbackNach404Test.php: OK (7 Tests, 28 Assertions)
- tests/NichtVeroeffentlichtCacheTest.php: OK (20 Tests, 54 Assertions)
- tests/KernablaufTest.php: OK (17 Tests, 49 Assertions)
- tests/FehlerstatusTest.php: OK (10 Tests, 22 Assertions)
- tests/TestimonialsTest.php: OK (14 Tests, 34 Assertions)
- tests/AusfallWartezeitTest.php: OK (15 Tests, 33 Assertions)
- tests/StoerungsEventsTest.php: OK (26 Tests, 82 Assertions)
- tests/SetupTest.php: OK (1 Test, 1 Assertion)

Pint `--test` ist für `src/Support/ContentResolver.php` und `tests/FallbackNach404Test.php` bestanden.

## Funde: 0 muss, 1 sollte, 1 kann
- sollte: README und Code-Kommentar versprechen, dass die Datei „auch bei abgeschaltetem Fallback“ gelöscht wird. Kein Test im Branch prüft das; nur die Review-Sonde hat es bestätigt. Hinweis für den Test: Der `$konfig`-Parameter von `appNeuBauen()` ersetzt über `mergeConfigFrom` das ganze `fallback`-Array. `konfig()` muss deshalb nach dem Neubau aufgerufen werden. → #3838
- kann: In `FallbackStore::forget()` per PHPDoc festlegen, dass die Methode nicht wirft. Der 404-Pfad ruft sie jetzt bei jedem 404 auf. → mit erfasst in #3838

## Neue Tasks: #3838 ContentResolver – Nacharbeit aus Review fallback-404-3835 (freigabe) · #3839 Fallback – Dateien eines alten Tokens bleiben nach Token-Wechsel liegen (nachfragen, Kategorie B)
## Fazit: freigegeben
