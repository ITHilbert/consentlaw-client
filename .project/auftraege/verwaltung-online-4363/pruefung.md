# Prüfung: verwaltung-online-4363 — 2026-12-19
Bereich: `1.10.0..HEAD` (Stapel-Review vor Release 1.11.0), Paket-Repo consentlaw-client, Branch `main` (fd82d89, db3eb7a, d934bc9, Merge 12a05ae).
Spec: `.project/specs/features/verwaltung/online-stellen.md` (neu), `lesen.md` (nur das Nicht-Ziel angepasst). Gegenseite gelesen: consentLaw `api/rechtstext-online-stellen.md`, `RechtstextOnlineController`, `RechtstextVersionResource` (`$wrap = null`), `bootstrap/app.php` (Version nicht `entwurf` → `ConflictHttpException`).

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| Regel „`POST {base}/api/v1/verwaltung/domains/{domain}/rechtstexte/{typ}/{version}/online`“ | bestanden | `test_online_stellen_sendet_genau_einen_post_mit_bearer_und_json` prüft Methode und volle URL; Route in consentLaw `routes/api.php:49` gleich |
| Regel „ohne Body“ | **nicht bestanden** | `HttpVerwaltung::sende()` ruft `$request->post($url)`; Sonde mit dem Laravel-HTTP-Client des Hosts (`withToken()->acceptJson()->post($url)`) sendet `BODY=[[]]`, `Content-Type: application/json`. Es geht also der JSON-Body `[]` mit. Kein Test prüft den Body. consentLaw wertet ihn nicht aus, darum heute ohne Folgen |
| Regel „`Authorization: Bearer <Token>`, `Accept: application/json`“ | bestanden | derselbe Test prüft beide Header; Token nicht in der URL |
| Regel „Typ und Version URL-kodiert“ | bestanden | `test_typ_und_version_werden_url_kodiert` (`typ%20mit%2Fstrich/a%20b%2F..%2Fc%3Fx%3D1/online`) |
| Regel „derselbe `CONSENTLAW_VERWALTUNG_TOKEN`“ | bestanden | `sende()` nutzt `$this->token` aus derselben Verdrahtung wie beim Lesen; Tests laufen über den Provider |
| Regel „Antwort 200: die Version wie beim Lesen … und optional `hinweis`“ | bestanden | `OnlineGestellteVersion::ausApi` → `RechtstextVersion::ausApi` + `hinweis`; deckt sich mit der Antwort von consentLaw (Resource ohne Wrap, `hinweis` nur bei globaler Fassung) |
| Regel „Methode `Verwaltung::onlineStellen(int, string, string): OnlineGestellteVersion` mit `version` und `hinweis` (`?string`)“ | bestanden | `src/Verwaltung/Verwaltung.php`, `OnlineGestellteVersion.php` |
| Regel „`erbtGlobaleFassung()` ist `true`, wenn ein Hinweis kam“ | bestanden | AK2-Test; leerer Hinweis gilt als `null` (sinnvoll) |
| Regel „Fehler wie beim Lesen (401/403, 404, 429/5xx/Verbindung)“ | bestanden | siehe AK4 |
| Regel „409 → `VerwaltungKonfliktException` mit Status 409 und dem Grund aus `message` in `grund` (ohne Token, höchstens 300 Zeichen)“ | bestanden | `test_409_wirft_konflikt…`, `test_409_mit_token_in_message…`, `test_409_kuerzt…`; Token wird vor dem Kürzen entfernt (`konfliktGrund()`) |
| Regel „Meldung bei 403 nennt die Fähigkeit `rechtstexte:veroeffentlichen`“ | bestanden | `test_403_meldung_nennt_rechtstexte_veroeffentlichen`; beim Lesen weiter `verwaltung:lesen` (VerwaltungFehlerTest grün) |
| Regel „Der POST wird genau einmal gesendet, auch bei `retries > 0` und bei 5xx oder Verbindungsfehler“ | bestanden | AK5-Test mit Gegenprobe: GET wird mit `retries=2` dreimal gesendet, POST danach genau einmal (Verbindungsfehler und 503) |
| Regel „Kein automatisches Online-Stellen: … nur, wenn die App die Methode aufruft“ | bestanden | `git grep onlineStellen -- src` nur Interface, Http und Fake; kein Aufruf aus Provider, Command, Job oder Listener |
| Regel Fake „unbekannte Domain, Typ oder Version → 404“ | bestanden | `test_unbekannte_domain_typ_oder_version_wirft_404_und_aendert_nichts` (DataProvider, alle drei Fälle) |
| Regel Fake „Version nicht `entwurf` → `VerwaltungKonfliktException`“ | bestanden | `test_zweiter_aufruf_wirft_konflikt_und_aendert_nichts` |
| Regel Fake „sonst wird sie `online` (mit `onlineSeit` = jetzt)“ | bestanden | Fake-Test mit fester Zeit `JETZT` |
| Regel Fake „die bisherige Online-Version und die übrigen Entwürfe desselben Typs … `backup` (auch in `rechtstexte()` und `version()` sichtbar)“ | bestanden | Assertions auf `rechtstexte(12)` und `version()` für A, B, C; anderer Typ (D) bleibt `entwurf` |
| Regel Fake „`onlineGestellt()` liefert die Aufrufe in Reihenfolge als Liste `['domainId', 'typ', 'versionId']`“ | bestanden | Liste wird geprüft; abgelehnte Aufrufe werden nicht aufgenommen, die README sagt dazu „erfolgreichen Aufrufe“ |
| Regel Fake „Konstruktor-Parameter `globaleFassung` … liefert das Fake einen Hinweis“ | bestanden | `test_mit_globaler_fassung_liefert_das_fake_einen_hinweis`, Gegenprobe anderer Typ ohne Hinweis |
| AK1 „sendet das Paket genau diesen POST mit Bearer und Accept (URL-kodiert)“ | bestanden | s. o., `assertCount(1, anfragen)` |
| AK1 „liefert `OnlineGestellteVersion` mit `version->status` `Online`, `onlineSeit` gesetzt und `hinweis` `null`“ | bestanden | `test_liefert_online_gestellte_version_ohne_hinweis` |
| AK2 „trägt das Ergebnis den Text in `hinweis`“ | bestanden | `test_hinweis_aus_der_antwort_wird_uebernommen…` |
| AK2 „und `erbtGlobaleFassung()` ist `true`“ | bestanden | ebenda |
| AK3 „wirft `VerwaltungKonfliktException` mit Status 409 und `grund` aus `message`“ | bestanden | `test_409_wirft_konflikt_mit_status_und_grund_aus_message` |
| AK3 „keine Meldung enthält den Token“ | bestanden | `assertOhneToken` prüft Meldung und Log; auch mit Token im `message` der API |
| AK4 „401/403 → `VerwaltungZugriffVerweigertException`“ | bestanden | DataProvider 401/403, `->status` geprüft |
| AK4 „(403-Meldung nennt `rechtstexte:veroeffentlichen`)“ | bestanden | s. o. |
| AK4 „404 → `ConsentLawResponseException` 404“ | bestanden | `test_404_wirft_response_exception_mit_status_404` |
| AK4 „429 und 5xx → `ConsentLawUnavailableException`“ | bestanden | DataProvider Verbindungsfehler/429/500/503 |
| AK4 „ohne Verwaltungs-Token `MissingTokenException` ohne HTTP-Anfrage“ | bestanden | nicht gesetzt und leer, 0 Aufrufe; Gegenprobe mit Token 1 Aufruf |
| AK5 „sendet das Paket den POST genau einmal“ | bestanden | s. o. (Gegenprobe zeigt, dass Retry sonst greift) |
| AK5 „und wirft `ConsentLawUnavailableException`“ | bestanden | ebenda |
| AK6 „B ist `online` mit `onlineSeit`, A und C `backup` (in `rechtstexte(12)` und `version()`)“ | bestanden | Fake-Test |
| AK6 „`onlineGestellt()` nennt den Aufruf“ | bestanden | Fake-Test |
| AK6 „ein zweiter Aufruf für B wirft `VerwaltungKonfliktException` und ändert nichts“ | bestanden | Vorher/Nachher-Vergleich von `rechtstexte()`, `version()` und `onlineGestellt()` |
| AK6 „unbekannte Version → `ConsentLawResponseException` 404“ | bestanden | Fake-Test |
| AK6 „mit `globaleFassung: [12 => ['impressum']]` hat das Ergebnis einen Hinweis“ | bestanden | Fake-Test |
| AK7 „README-Abschnitt beschreibt Online-Stellen (Fähigkeit, Methode, Hinweis, Fehler, Fake)“ | bestanden | README selbst gelesen (Einrichtung, „Online stellen“, Fehlertabelle mit 409, Fake-Absatz); `VerwaltungOnlineStellenReadmeTest` grün |
| AK7 „Changelog nennt 1.11.0“ | bestanden | `### 1.11.0 (2026-12-19)` als neuester Eintrag, nennt den Bruch für eigene Interface-Implementierungen |
| Nicht-Ziele (Speichern, Version anlegen, Backup wiederherstellen, globale Fassungen, Widerrufsbelehrung, Oberfläche, Routen) | bestanden | Diff enthält nichts davon; keine Route, kein View, kein Command |
| `lesen.md`: Nicht-Ziel angepasst | bestanden | nur Verweis auf online-stellen, kein fachlicher Widerspruch |

## Sicherheit
- Token nur im Header `Authorization`, nicht in der URL. Meldungen bereinigt, der Grund aus 409 wird vor dem Kürzen über `TokenMaskierung::bereinige` geführt; Tests prüfen Meldung und Log.
- Der einzige übernommene Fehler-Antwortinhalt ist `message` bei 409, wie die Spec es erlaubt. Die Escaping-Verantwortung für `grund` und `hinweis` bei der Ausgabe liegt in der App (README nennt das nicht ausdrücklich; Fehlertabelle/Docblock sagen „bereinigt, gekürzt“).
- Kein doppeltes Online-Stellen durch Retry (AK5 mit Gegenprobe).
- Rechtegrenze (fremde Domain, fehlende Fähigkeit) liegt auf der Seite von consentLaw. Das Paket bildet 403/404 korrekt ab. Ein echter Lauf gegen consentLaw ist nicht erfolgt, weil das einen Token in der Entwicklungs-DB anlegen würde. Den API-Vertrag (Pfad, Antwortform ohne `data`-Wrap, `hinweis`, 409 als JSON `message`) habe ich am Code der Gegenseite gelesen.
- Mandantentrennung, Mass-Assignment, Validierung: im Paket nicht berührt.

## Regressionen
Aus dem Paketordner mit `../../vendor/bin/phpunit -c phpunit.xml`, je einmal:
- tests/VerwaltungOnlineStellenTest.php — OK (19 Tests, 84 Assertions)
- tests/VerwaltungOnlineStellenFakeTest.php — OK (7, 36)
- tests/VerwaltungOnlineStellenReadmeTest.php — OK (3, 8)
- tests/VerwaltungLesenTest.php — OK (6, 26)
- tests/VerwaltungFehlerTest.php — OK (52, 174)
- tests/VerwaltungFakeTest.php — OK (5, 13)
- tests/VerwaltungTokenTest.php — OK (11, 33)
- tests/VerwaltungDatumTest.php — OK (6, 27)
Pint `--test` auf den geänderten Dateien: passed.
Nutzer des Interfaces: Keine App implementiert `Verwaltung` selbst (grep über `/home/joerg/projekte/*/app|module|tests`). app-kanzlei nutzt `new FakeVerwaltung(...)`, der neue Parameter steht am Ende mit Standardwert, deshalb kein Bruch.

## Funde: 1 muss, 1 sollte, 2 kann
- muss: Der POST sendet entgegen der Spec-Regel „ohne Body“ den JSON-Body `[]` mit `Content-Type: application/json`. Nachweis: Sonde mit dem Laravel-HTTP-Client (`->post($url)` → `BODY=[[]]`). Ursache ist die Zeile `$request->post($url)` in `src/Verwaltung/HttpVerwaltung.php` (Methode `sende`). Für die Behebung gibt es zwei Wege: den Body wirklich leer senden (z. B. `$request->send('POST', $url)` ohne `json`-Option, per Test auf `$anfrage->body() === ''` absichern) oder die Spec-Regel mit Begründung anpassen. Funktional heute ohne Folgen, weil consentLaw den Body ignoriert.
- sollte: In `.project/auftraege/verwaltung-online-4363/plan.md` fehlt das Protokoll „Gehört in ein Paket für alle?“ (nutzende Apps, a–c, Entscheidung), das die Host-`CLAUDE.md` bei Paketänderungen aus einer Anwendung (app-kanzlei #4294) verlangt. Im Task-Protokoll konnte ich es nicht prüfen, weil ich keinen Lesezugriff auf das Protokoll habe. → #4374
- kann: `TokenMaskierung::bereinige` ersetzt nur den ganzen Token `<id>|<geheim>`. Stünde nur der geheime Teil in einer 409-`message`, bliebe er stehen. Das ist dasselbe Verhalten wie beim Lesen und nach dem Code von consentLaw ausgeschlossen.
- kann: Die neue Methode im Interface `Verwaltung` bricht eigene Implementierungen in einer Minor-Version. Der Changelog nennt das, eine solche Implementierung gibt es in keiner App.

## Neue Tasks: #4374 Verwaltung – Nacharbeit aus Review verwaltung-online-4363
## Fazit: nicht freigegeben
