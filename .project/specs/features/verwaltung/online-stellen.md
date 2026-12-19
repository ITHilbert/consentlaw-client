<!-- spec-status: geprueft -->
# Verwaltung: Rechtstext-Version online stellen

## Zweck
Eine eigene App eines consentLaw-Kontos (erster Nutzer: app-kanzlei #4294) stellt nach Bestätigung eines Menschen eine Entwurfsversion eines Rechtstexts online. Task #4363, API aus consentLaw #4362 (Spec dort `api/rechtstext-online-stellen`). Ergänzt [Verwaltung lesen](lesen.md); Token, Basis-URL, Token-Schutz und Fehlerbehandlung gelten von dort, soweit hier nichts anderes steht.

## Regeln
- API: `POST {base}/api/v1/verwaltung/domains/{domain}/rechtstexte/{typ}/{version}/online`, ohne Body, `Authorization: Bearer <Token>`, `Accept: application/json`; Typ und Version URL-kodiert.
- Token: derselbe `CONSENTLAW_VERWALTUNG_TOKEN`; consentLaw verlangt dafür die Fähigkeit `rechtstexte:veroeffentlichen` (ein Token kann sie zusätzlich zu `verwaltung:lesen` tragen).
- Antwort 200: die Version wie beim Lesen (`typ`, `version_id`, `status`, `versionsbezeichnung`, `erstellt_am`, `geaendert_am`, `online_seit`, `inhalt`) und optional `hinweis`, wenn die Domain für den Typ die globale Fassung erbt (die Version wird dann noch nicht ausgeliefert).
- Methode `Verwaltung::onlineStellen(int $domainId, string $typ, string $versionId): OnlineGestellteVersion` mit `version` (`RechtstextVersion`) und `hinweis` (`?string`); `erbtGlobaleFassung()` ist `true`, wenn ein Hinweis kam.
- Fehler wie beim Lesen (401/403 → `VerwaltungZugriffVerweigertException`, 404 → `ConsentLawResponseException` 404, 429/5xx/Verbindung → `ConsentLawUnavailableException`); zusätzlich 409 (Version nicht `entwurf`, Rechtsrahmen nicht abgedeckt) → `VerwaltungKonfliktException` mit Status 409 und dem Grund aus `message` der API in `grund` (ohne Token, höchstens 300 Zeichen).
- Meldung bei 403 nennt die Fähigkeit `rechtstexte:veroeffentlichen` (statt `verwaltung:lesen`).
- Keine Wiederholung: Der POST wird genau einmal gesendet, auch bei `consentlaw.http.retries > 0` und bei 5xx oder Verbindungsfehler (ein wiederholter Aufruf nach unklarem Ausgang ergäbe ein irreführendes 409).
- Kein automatisches Online-Stellen: Das Paket ruft den Endpunkt nur auf, wenn die App die Methode aufruft; die Bestätigung durch einen Menschen liegt bei der App.
- `FakeVerwaltung::onlineStellen` verhält sich wie consentLaw: unbekannte Domain, Typ oder Version → 404; Version nicht `entwurf` → `VerwaltungKonfliktException`; sonst wird sie `online` (mit `onlineSeit` = jetzt), die bisherige Online-Version und die übrigen Entwürfe desselben Typs der Domain werden `backup` (auch in `rechtstexte()` und `version()` sichtbar). `onlineGestellt()` liefert die Aufrufe in Reihenfolge als Liste `['domainId', 'typ', 'versionId']`. Erbt eine Domain laut Konstruktor-Parameter `globaleFassung` (`array<int, list<string>>` je Domain-ID) den Typ, liefert das Fake einen Hinweis.

## Nicht-Ziele
- Inhalt speichern, Version anlegen, Backup wiederherstellen, globale Fassungen, Widerrufsbelehrung.
- Oberfläche, Bestätigungsdialog, Routen im Paket.

## Akzeptanzkriterien
- **AK1 — Online stellen:** Gegeben ein Verwaltungs-Token und consentLaw antwortet auf `POST …/domains/12/rechtstexte/impressum/<uuid>/online` mit 200 und `status` `online`, wenn die App `onlineStellen(12, 'impressum', '<uuid>')` aufruft, dann sendet das Paket genau diesen POST mit `Authorization: Bearer <Token>` und `Accept: application/json` (Typ und Version URL-kodiert) und liefert `OnlineGestellteVersion` mit `version->status` `Online`, `version->onlineSeit` gesetzt und `hinweis` `null`.
- **AK2 — Hinweis globale Fassung:** Gegeben die Antwort enthält `hinweis`, dann trägt das Ergebnis den Text in `hinweis` und `erbtGlobaleFassung()` ist `true`.
- **AK3 — Konflikt:** Gegeben consentLaw antwortet 409 mit `message`, dann wirft das Paket `VerwaltungKonfliktException` mit Status 409 und `grund` aus `message`; keine Meldung enthält den Token.
- **AK4 — Übrige Fehler:** 401/403 → `VerwaltungZugriffVerweigertException` (403-Meldung nennt `rechtstexte:veroeffentlichen`), 404 → `ConsentLawResponseException` 404, 429 und 5xx → `ConsentLawUnavailableException`; ohne Verwaltungs-Token `MissingTokenException` ohne HTTP-Anfrage.
- **AK5 — Keine Wiederholung:** Gegeben `consentlaw.http.retries = 2` und consentLaw liefert 503 bzw. ist nicht erreichbar, dann sendet das Paket den POST genau einmal und wirft `ConsentLawUnavailableException`.
- **AK6 — Fake:** Gegeben eine `FakeVerwaltung` mit Impressum (Version A `online`, B und C `entwurf`), wenn die App `onlineStellen(12, 'impressum', B)` aufruft, dann ist B `online` mit `onlineSeit`, A und C `backup` (in `rechtstexte(12)` und `version()`), `onlineGestellt()` nennt den Aufruf; ein zweiter Aufruf für B wirft `VerwaltungKonfliktException` und ändert nichts; unbekannte Version → `ConsentLawResponseException` 404; mit `globaleFassung: [12 => ['impressum']]` hat das Ergebnis einen Hinweis.
- **AK7 — Doku:** README-Abschnitt „Verwaltung“ beschreibt Online-Stellen (Fähigkeit, Methode, Hinweis, Fehler, Fake); Changelog nennt 1.11.0.
