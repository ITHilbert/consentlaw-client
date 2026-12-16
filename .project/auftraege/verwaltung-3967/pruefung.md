# Prüfung: verwaltung-3967 — 2026-12-16
Bereich `main..task/verwaltung-3967` (5 Commits), Spec `.project/specs/features/verwaltung/lesen.md`, API-Vertrag consentLaw `07_API-Definitionen.md` Abschnitt 9 (Pfade, Felder, `null`-Felder, Statuswerte, Fehlercodes stimmen mit der Implementierung überein).

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| AK1 „ruft das Paket `GET {base}/api/v1/verwaltung/domains` … auf“ | bestanden | VerwaltungLesenTest `test_domains_ruft_den_endpunkt…`: Methode GET, URL exakt |
| AK1 „mit `Authorization: Bearer <Token>`“ | bestanden | gleicher Test, Header exakt `Bearer <Token>` |
| AK1 „und `Accept: application/json`“ | bestanden | gleicher Test, `assertContains('application/json', Accept)` |
| AK1 „liefert zwei `VerwaltungDomain` mit `id`, `domain`, `name` (oder `null`) und `rechtsrahmen` (oder `null`)“ | bestanden | `test_domains_liefert_datenobjekte…_auch_mit_null` |
| AK1 „in der Reihenfolge der API“ | bestanden | gleicher Test, Liste mit Schlüsseln [0,1] in API-Reihenfolge |
| AK2 „ruft das Paket `…/domains/12/rechtstexte` ab“ | bestanden | `test_rechtstexte_liefert_je_typ…` URL exakt |
| AK2 „liefert je Typ eine Liste von `RechtstextVersion` (`versionId`, `typ`, `status` als Enum, `versionsbezeichnung`)“ | bestanden | gleicher Test, Felder und `RechtstextStatus::Online/Entwurf` |
| AK2 „in der Reihenfolge der API“ | bestanden | gleicher Test, Typ-Schlüssel und Versionen in API-Reihenfolge |
| AK2 „`datenschutz` ist eine leere Liste“ | bestanden | `assertSame([], $rechtstexte['datenschutz'])` |
| AK3 „ruft … `…/domains/12/rechtstexte/impressum/<uuid>` ab“ | bestanden | `test_version_liefert_metadaten…` URL exakt |
| AK3 „(Typ und Version URL-kodiert)“ | bestanden | `test_version_kodiert_typ_und_version_in_der_url`; Code `rawurlencode` (`src/Verwaltung/HttpVerwaltung.php`) |
| AK3 „liefert einen `RechtstextVersionInhalt` mit Metadaten und `inhalt` (HTML, unverändert)“ | bestanden | gleicher Test, `assertSame($html, ->inhalt)` |
| AK4 „401 oder 403 → `VerwaltungZugriffVerweigertException` (mit Status)“ | bestanden | VerwaltungFehlerTest `test_401_und_403…` je Methode; Sonde: 401 → `status=401` |
| AK4 „bei 404 `ConsentLawResponseException` mit Status 404“ | bestanden | `test_404_wirft_response_exception_mit_status_404` |
| AK4 „bei Verbindungsfehler, 429 oder 5xx `ConsentLawUnavailableException`“ | bestanden | `test_verbindungsfehler_429_und_5xx…`; Sonde mit `http.retries=2`: 503 → 3 Anfragen dann Unavailable, Störung → 3 Anfragen dann Unavailable, 429 → 1 Anfrage (nicht wiederholt) |
| AK4 „bei Antwort ohne erwartete Felder … `ConsentLawResponseException`“ | bestanden | `test_antwort_ohne_erwartete_felder…` (5 Fälle) |
| AK4 „oder mit unbekanntem Status `ConsentLawResponseException`“ | bestanden | `test_unbekannter_status_wirft_response_exception` (rechtstexte, version) |
| AK4 „Keine Meldung enthält den Token.“ | bestanden | `test_zurueckgespiegelter_token_erscheint_in_keiner_meldung` (Token in URL/Body zurückgespiegelt); Code bereinigt per `TokenMaskierung`, kein `previous` |
| AK5 „kein `CONSENTLAW_VERWALTUNG_TOKEN` (auch wenn `CONSENTLAW_TOKEN` gesetzt ist) → `MissingTokenException` mit Hinweis auf `CONSENTLAW_VERWALTUNG_TOKEN`“ | bestanden | VerwaltungTokenTest `test_ohne_verwaltungs_token…` (je Methode, null/leer), `test_nur_domain_token_in_der_umgebung…`; Sonde: Token aus Leerzeichen → Missing |
| AK5 „und stellt keine HTTP-Anfrage“ | bestanden | gleiche Tests `anzahlAufrufe() === 0` |
| AK5 „der Domain-Token wird nie für die Verwaltung gesendet“ | bestanden | `test_domain_token_wird_nie_an_die_verwaltung_gesendet` (URLs und alle Header) |
| AK5 „und der Verwaltungs-Token nie für die Domain-Endpunkte“ | bestanden | `test_verwaltungs_token_wird_nie_an_domain_endpunkte_gesendet` mit Gegenprobe, auch Log |
| AK5 „Ohne `CONSENTLAW_VERWALTUNG_URL` gilt `CONSENTLAW_URL`.“ | bestanden | `test_ohne_verwaltungs_url_gilt_consentlaw_url`, `test_token_und_url_aus_der_umgebung` |
| AK6 „liefert das Fake diese Daten ohne HTTP-Anfrage“ | bestanden | VerwaltungFakeTest `test_fake_liefert…` über `app(Verwaltung::class)`, 0 Aufrufe |
| AK6 „unbekannte Domain oder Version wirft `ConsentLawResponseException` mit Status 404“ | bestanden | `test_unbekannte_domain_oder_version_wirft_404` |
| AK7 „README hat einen Abschnitt ‚Verwaltung‘ mit Einrichtung (… `php artisan consentlaw:verwaltung-token <e-mail>`, `.env`-Werte)“ | bestanden | README-Diff gelesen: Einrichtung mit Befehl und beiden `.env`-Werten, auch in der Config-Tabelle |
| AK7 „… Nutzung, Fehlern und Fake“ | bestanden | Unterabschnitte Nutzung, Fehler (Tabelle), Tests in der App (Fake) |
| AK7 „Changelog nennt die Version“ | bestanden | README Changelog `1.9.0 (2026-12-16)` |
| Regel „nur `GET`“ | bestanden | einziger Aufruf `$request->get($url)`; Tests prüfen Methode GET |
| Regel „Ohne Verwaltungs-Token ist der Teil aus: keine Route, kein Abruf, für bestehende Apps ändert sich nichts“ | bestanden | Diff registriert keine Route/View/Migration; Provider bindet nur lazy (`bind`); Sonde: veröffentlichte alte Config ohne Gruppe `verwaltung` → Missing, 0 Anfragen; Regressionen grün |
| Regel „Interface aus dem Container mit `domains()`, `rechtstexte(int)`, `version(int, string, string)`“ | bestanden | `src/Verwaltung/Verwaltung.php`, Tests lösen über Container auf |
| Regel „Rückgabe als unveränderliche Datenobjekte“ | bestanden | `final readonly class`; `test_domains_fragt_jedes_mal_neu_und_liefert_unveraenderliche_objekte` (Error beim Schreiben) |
| Regel „Kein Cache“ | bestanden | gleicher Test: 2 Aufrufe → 2 Anfragen |
| Regel „kein Fallback … ein Fehler wird als Exception gemeldet, nicht verschluckt“ | bestanden | AK4-Tests; kein try/catch ohne Rethrow im Code |
| Regel „Status nur `online`, `entwurf`, `backup` (Enum)“ | bestanden | `RechtstextStatus` mit genau drei Fällen |
| Regel „Token steht nur im Header, nie in URL, Log oder Exception-Meldung“ | bestanden | AK1-Test (nicht in URL), AK4-Test (Meldung), Token-Test (Log); Code loggt nichts |
| Regel „`FakeVerwaltung` (im Container anstelle von `Verwaltung` gebunden)“ | bestanden | AK6-Test über `app->instance` |
| Nicht-Ziel „Schreibende Funktionen“ | bestanden | nur GET, keine Schreibmethoden im Interface |
| Nicht-Ziel „Oberfläche, Routen, Blade-Komponenten; Cache und Fallback; Versionsvergleich“ | bestanden | nichts davon im Diff |

## Sicherheit
- Token nur per `withToken` im Header, Meldungen per `TokenMaskierung` bereinigt, fremde Exception nicht als `previous`, Antwortinhalt nicht in Meldungen; durch Tests mit zurückgespiegeltem Token belegt.
- Trennung der Tokens in beide Richtungen getestet; leerer/Leerzeichen-Token gilt als nicht gesetzt (`Token::aus`).
- Pfadbestandteile `typ`/`versionId` mit `rawurlencode`, `domainId` als `int` typisiert → keine Pfadmanipulation.
- Mandantentrennung liegt bei consentLaw (Token des Kontos); das Paket gibt 403/404 korrekt als Exception weiter. Keine Oberfläche, daher kein Escaping im Paket; README weist darauf hin, den HTML-Inhalt nur in vertrauenswürdiger Umgebung auszugeben.
- CRUD-, Upload-, Rechtegruppen-Regeln: nicht anwendbar (Nicht-Ziel Oberfläche, keine Seeder).

## Regressionen
Je einmal mit `../../vendor/bin/phpunit tests/<datei>` (Paket-`phpunit.xml`), alle grün:
- Auftrag: VerwaltungLesenTest (6), VerwaltungFehlerTest (34), VerwaltungTokenTest (11), VerwaltungFakeTest (5)
- `Bestehende Tests:` aus plan.md: TokenSchutzTest (128), SetupTest (1); AppTestCase über alle genutzt
- Dateien, die geänderte Dateien nennen (`ConsentLawServiceProvider`, `MissingTokenException`): BannerSchalterTokenTest (25), JobsStandardtextTest (34), NeuLadenButtonTest (261), NeuLadenRueckmeldungTest (48), StandardUrlTest (4), WiderrufsbelehrungTest (6), LoadTokenHinweisTest (8), KernablaufTest (17)
- Pint `--test` auf geänderte Dateien: passed
- Sonde (Scratchpad, danach gelöscht): Retry mit `http.retries=2`, alte Config ohne `verwaltung`, Leerzeichen-Token → alles wie spezifiziert.

## Funde: 0 muss, 2 sollte, 0 kann
- sollte: Retry-Pfad (`http.retries > 0`: 5xx/Verbindungsfehler wiederholt, 4xx nicht) ohne Test im Repo — nur per Sonde bestätigt.
- sollte: Meldung der `VerwaltungZugriffVerweigertException` bei 403 nennt nur „Token ungültig oder ohne Fähigkeit verwaltung:lesen“; laut API-Vertrag kommt 403 auch bei gesperrtem Konto, fremder Domain und Typ außerhalb des Tarifs (README-Tabelle ist korrekt) — `src/Verwaltung/HttpVerwaltung.php` `auswerten()`.

## Neue Tasks: #3999 Verwaltung – Nacharbeit aus Review verwaltung-3967
## Fazit: freigegeben
