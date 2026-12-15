# Prüfung: widerrufsbelehrung-3690 — 2026-12-15 (Stapel-Review 1.4.4..task/widerrufsbelehrung-3690)

Commits: `9e070cf` spec, `8a7b399` feat (#3690). Spec: `.project/specs/features/widerrufsbelehrung.md`.

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| Regel „API: `GET /api/widerrufsbelehrung/{token}`“ | bestanden | `DOCUMENT_TYPES['widerrufsbelehrung'] => 'widerrufsbelehrung'` (`src/ConsentLawClient.php:33`); `test_ak1_komponente_ruft_den_widerrufsbelehrung_endpunkt_ab…` zählt genau einen Aufruf auf `/api/widerrufsbelehrung/` – grün |
| Regel „Antwort wie die übrigen Typen (`domain_id`, `content`, `format`, `generated_at`)“ | bestanden | gleicher `DocumentEndpoint`/Payload-Parser wie `agb`; Tests nutzen `dokumentPayload()` – grün |
| Regel „404 ohne Online-Version“ | bestanden | `test_ak4_…` mit `'*' => 404` – grün |
| Regel „Neuer Dokumenttyp `widerrufsbelehrung` in `ConsentLawClient::DOCUMENT_TYPES`“ | bestanden | Diff `src/ConsentLawClient.php` |
| Regel „Cache, Fallback … behandeln ihn wie `agb`“ | bestanden | generisch über `document($type)`; `LoadCommandTest` erwartet 7 Fallback-Dateien (6 Dokumente + Jobs) – grün |
| Regel „`consentlaw:load` … wie `agb`“ | bestanden | Schleife über `DOCUMENT_TYPES` (`ConsentLawLoadCommand.php:47`); `StoerungsEventsTest` listet `widerrufsbelehrung` – grün; 404 → Warnung „nicht veröffentlicht“, kein Fehlercode (außer alle Typen 404) |
| Regel „`consentlaw:flush` … wie `agb`“ | bestanden | `ConsentLawClient::flush()` iteriert `DOCUMENT_TYPES` (Z. 138); kein typ-spezifischer Test |
| Regel „„Neu laden“ … wie `agb`“ | bestanden | `NeuLadenController` prüft `array_key_exists($typ, DOCUMENT_TYPES)` (Z. 39); kein typ-spezifischer Test |
| Regel „Nur Deutsch … (kein eigener Sonderweg für `locale`)“ | bestanden | Komponente identisch zu `agb.blade.php` bis auf den Typ (`diff`); kein Sonderzweig im Code |
| Regel „Routen bleiben global AUS“ | bestanden | `test_ak3_ohne_eingeschaltete_routen_keine_route` – grün; Config-Standard `enabled` unverändert |
| Regel „der Pfad-Schlüssel `widerrufsbelehrung` wirkt nur bei `consentlaw.routes.enabled`“ | bestanden | Schlüssel in `routes.paths` (`src/Config/consentlaw.php:96`), Registrierung nur im `enabled`-Zweig (`ConsentLawServiceProvider.php:124–132`) |
| AK1 „ruft das Paket `…/api/widerrufsbelehrung/{token}` ab“ | bestanden | `test_ak1_komponente_ruft_den_widerrufsbelehrung_endpunkt_ab_und_zeigt_den_inhalt` – grün |
| AK1 „und zeigt den Inhalt wie `<x-consentlaw::agb />`“ | bestanden | `test_ak1_komponente_rendert_wie_agb` vergleicht HTML nach Typ-Normalisierung – grün |
| AK2 „`ConsentLaw::widerrufsbelehrung()->content()` … liefert es den Inhalt“ | bestanden | `test_ak2_programmatischer_abruf` (Facade und Client) – grün; Facade-`@method` ergänzt |
| AK2 „`ConsentLaw::document('widerrufsbelehrung')` ebenso“ | bestanden | derselbe Test, `document('widerrufsbelehrung')` – grün |
| AK3 „wenn `/widerrufsbelehrung` aufgerufen wird, dann zeigt die fertige Seite den Inhalt“ | bestanden | `test_ak3_optionale_route_mit_standard_pfaden`: Dispatch → 200, Inhalt enthalten – grün |
| AK3 „mit dem Titel „Widerrufsbelehrung““ | bestanden | derselbe Test prüft `<title>Widerrufsbelehrung`; Titel-Map in `pages/document.blade.php` |
| AK3 „die Route heißt `consentlaw.widerrufsbelehrung`“ | bestanden | `router->has('consentlaw.widerrufsbelehrung')` im Test – grün |
| AK3 „Bei ausgeschalteten Routen gibt es keine Route `consentlaw.widerrufsbelehrung`“ | bestanden | `test_ak3_ohne_eingeschaltete_routen_keine_route` – grün |
| AK4 „dann ist die Ausgabe leer bzw. zeigt den Slot – wie bei `agb` ohne Inhalt“ | bestanden | `test_ak4_…` vergleicht Ausgabe mit Slot gegen `agb` – grün |
| AK4 „keine Störungsmeldung“ | bestanden | derselbe Test: 0 Störungs-Events bei 404 |
| Nicht-Ziel „Englische Fassung, Muster-Widerrufsformular“ | bestanden (nicht gebaut) | Diff enthält weder Formular noch EN-Sonderweg |
| ZIEL „ohne geändertes Verhalten für bestehende Apps“ | bestanden mit Hinweis | Komponente/Route nur bei Einbindung bzw. `enabled`; veröffentlichte Configs ohne Schlüssel → keine Route. Einzige Änderung: `consentlaw:load`/`flush` behandeln einen Typ mehr (eine Warnzeile „widerrufsbelehrung: nicht veröffentlicht“, ein API-Aufruf mehr, bei Ausfall ein Störungs-Event mehr) – von der Spec-Regel ausdrücklich verlangt, im Changelog 1.5.0 dokumentiert |

## Sicherheit
- Keine neue Eingabe: Route-Pfade und Typ kommen aus Config/Konstante; `NeuLadenController` lässt weiterhin nur Schlüssel aus `DOCUMENT_TYPES` zu (sonst 404).
- Escaping/Rendering unverändert über die bestehende `document`-Komponente.
- Keine Mandanten-/Rechtefragen berührt (Client-Paket ohne eigene Rechte).

## Regressionen
- `cd /home/joerg/projekte/tool-packages-dev && php vendor/bin/phpunit -c packages/consentlaw-client/phpunit.xml` → OK (933 Tests, 4160 Assertions), einmal gelaufen.
- Angepasste Bestandstests (`LoadCommandTest`, `NichtVeroeffentlichtCacheTest`, `StoerungsEventsTest`): nur Zählerwerte 6→7 bzw. Typliste um `widerrufsbelehrung` erweitert; Prüfinhalt unverändert – folgt aus der Spec-Regel.

## Funde: 0 muss, 0 sollte, 1 kann
- kann: Für `consentlaw:flush` und „Neu laden“ gibt es keinen Test, der `widerrufsbelehrung` namentlich nennt; die Abdeckung ergibt sich nur aus der generischen Schleife über `DOCUMENT_TYPES` und den Bestandstests.

## Rechtshinweise
- keine geprüft (Inhalt der Widerrufsbelehrung kommt aus consentLaw, nicht aus dem Paket).

## Neue Tasks: keine

## Fazit: freigegeben
