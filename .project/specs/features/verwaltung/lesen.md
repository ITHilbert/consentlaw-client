<!-- spec-status: geprueft -->
# Verwaltung lesen (Domains und Rechtstext-Versionen)

## Zweck
Eigene Apps eines consentLaw-Kontos (erster Nutzer: app-kanzlei) zeigen je Domain alle Rechtstexte mit Versionen und Status. Stufe 1: nur lesend. Task #3967 (Freigabe Joerg 2026-12-16), API aus consentLaw #3972.

## Regeln
- API: consentLaw `/api/v1/verwaltung`, nur `GET` (Vertrag: consentLaw `.project/doku/07_API-Definitionen.md` Abschnitt 9):
  - `GET /domains` → `{ domains: [{ id, domain, name, rechtsrahmen }] }`; `name` und `rechtsrahmen` können `null` sein.
  - `GET /domains/{id}/rechtstexte` → `{ domain_id, rechtstexte: { <typ>: [{ version_id, status, versionsbezeichnung, erstellt_am, geaendert_am, online_seit }] } }`; Versionen älteste zuerst, Typ ohne Version = leere Liste.
  - `GET /domains/{id}/rechtstexte/{typ}/{version_id}` → `{ typ, version_id, status, versionsbezeichnung, inhalt, erstellt_am, geaendert_am, online_seit }` (`inhalt` HTML).
  - Datumsfelder (consentLaw #4295): ISO 8601 oder `null` (`online_seit` ist `null`, wenn die Version nie online war oder es aus dem Altbestand nicht bekannt ist). Ältere consentLaw-Stände liefern sie nicht: fehlendes Feld gilt als `null`.
  - Anmeldung `Authorization: Bearer <Token>` mit Fähigkeit `verwaltung:lesen`; Fehler 401, 403, 404, 429.
- Eigener Token, getrennt vom Domain-Token: Config `consentlaw.verwaltung.token` (`CONSENTLAW_VERWALTUNG_TOKEN`), Basis-URL `consentlaw.verwaltung.base_url` (`CONSENTLAW_VERWALTUNG_URL`, ohne Wert gilt `consentlaw.base_url`). Ohne Verwaltungs-Token ist der Teil aus: keine Route, kein Abruf, für bestehende Apps ändert sich nichts.
- Zugriff programmatisch über `ITHilbert\ConsentLaw\Verwaltung\Verwaltung` (Interface, aus dem Container) mit `domains()`, `rechtstexte(int $domainId)`, `version(int $domainId, string $typ, string $versionId)`; Rückgabe als unveränderliche Datenobjekte. Kein Cache, kein Fallback: Die Verwaltung soll den aktuellen Stand zeigen; ein Fehler wird als Exception gemeldet, nicht verschluckt.
- Wiederholung: Verbindungsfehler und 5xx werden nach `consentlaw.http.retries` wiederholt (wie bei den Domain-Endpunkten); 4xx (auch 401, 403, 429) nie.
- Meldung bei 401/403 nennt die möglichen Gründe laut Vertrag (Token ungültig oder ohne `verwaltung:lesen`, Konto gesperrt, fremde Domain, Typ außerhalb des Tarifs), ohne den Token.
- Status nur `online`, `entwurf`, `backup` (Enum); unbekannter Status aus der API → `ConsentLawResponseException` statt stiller Annahme.
- Token steht nur im Header, nie in URL, Log oder Exception-Meldung.
- Für Tests der Apps liefert das Paket `ITHilbert\ConsentLaw\Verwaltung\FakeVerwaltung` (im Container anstelle von `Verwaltung` gebunden) mit vorgegebenen Domains, Versionen und Inhalten, ohne HTTP.

## Akzeptanzkriterien
- **AK1 — Domains:** Gegeben ein Verwaltungs-Token und consentLaw liefert zwei Domains, wenn die App `domains()` aufruft, dann ruft das Paket `GET {base}/api/v1/verwaltung/domains` mit `Authorization: Bearer <Token>` und `Accept: application/json` auf und liefert zwei `VerwaltungDomain` mit `id`, `domain`, `name` (oder `null`) und `rechtsrahmen` (oder `null`) in der Reihenfolge der API.
- **AK2 — Versionen einer Domain:** Gegeben eine Domain mit Impressum (zwei Versionen, `online` und `entwurf`) und Datenschutz ohne Version, wenn die App `rechtstexte(12)` aufruft, dann ruft das Paket `…/domains/12/rechtstexte` ab und liefert je Typ eine Liste von `RechtstextVersion` (`versionId`, `typ`, `status` als Enum, `versionsbezeichnung`) in der Reihenfolge der API; `datenschutz` ist eine leere Liste.
- **AK3 — Eine Version lesen:** Gegeben eine Version, wenn die App `version(12, 'impressum', '<uuid>')` aufruft, dann ruft das Paket `…/domains/12/rechtstexte/impressum/<uuid>` ab (Typ und Version URL-kodiert) und liefert einen `RechtstextVersionInhalt` mit Metadaten und `inhalt` (HTML, unverändert).
- **AK4 — Fehler:** Gegeben consentLaw antwortet 401 oder 403, wenn die App eine Methode aufruft, dann wirft das Paket `VerwaltungZugriffVerweigertException` (mit Status); bei 404 `ConsentLawResponseException` mit Status 404; bei Verbindungsfehler, 429 oder 5xx `ConsentLawUnavailableException`; bei Antwort ohne erwartete Felder oder mit unbekanntem Status `ConsentLawResponseException`. Keine Meldung enthält den Token.
- **AK8 — Wiederholung:** Gegeben `consentlaw.http.retries = 2`, wenn consentLaw dauerhaft 503 liefert oder nicht erreichbar ist, dann fragt das Paket 3-mal an und wirft `ConsentLawUnavailableException`; bei 401, 403 und 429 fragt es genau einmal an.
- **AK9 — Meldung bei 403:** Gegeben consentLaw antwortet 403, dann nennt die Meldung der `VerwaltungZugriffVerweigertException` neben fehlender Fähigkeit auch gesperrtes Konto, fremde Domain und Tarif.
- **AK10 — Datum je Version:** Gegeben consentLaw liefert je Version `erstellt_am`, `geaendert_am` und `online_seit` (ISO 8601, `online_seit` auch `null`), wenn die App `rechtstexte()` oder `version()` aufruft, dann tragen `RechtstextVersion` und `RechtstextVersionInhalt` die Werte als `?CarbonImmutable` in `erstelltAm`, `geaendertAm` und `onlineSeit` (gleicher Zeitpunkt wie in der API); ein Wert, der kein Datum ist, wirft `ConsentLawResponseException` (Task #4296).
- **AK11 — Ohne Datumsfelder:** Gegeben eine Antwort ohne die drei Felder (älterer consentLaw-Stand), wenn die App `rechtstexte()` oder `version()` aufruft, dann sind `erstelltAm`, `geaendertAm` und `onlineSeit` `null`, ohne Exception; bestehende Aufrufe der Konstruktoren ohne die neuen Parameter funktionieren unverändert (Standard `null`).
- **AK5 — Getrennter Token, sicherer Standard:** Gegeben kein `CONSENTLAW_VERWALTUNG_TOKEN` (auch wenn `CONSENTLAW_TOKEN` gesetzt ist), wenn die App eine Methode aufruft, dann wirft das Paket `MissingTokenException` mit Hinweis auf `CONSENTLAW_VERWALTUNG_TOKEN` und stellt keine HTTP-Anfrage; der Domain-Token wird nie für die Verwaltung gesendet und der Verwaltungs-Token nie für die Domain-Endpunkte. Ohne `CONSENTLAW_VERWALTUNG_URL` gilt `CONSENTLAW_URL`.
- **AK6 — Fake für App-Tests:** Gegeben eine `FakeVerwaltung` im Container mit Domains, Versionen und Inhalten, wenn die App `app(Verwaltung::class)` nutzt, dann liefert das Fake diese Daten ohne HTTP-Anfrage; eine unbekannte Domain oder Version wirft `ConsentLawResponseException` mit Status 404.
- **AK7 — Doku:** Die README hat einen Abschnitt „Verwaltung“ mit Einrichtung (Token-Erzeugung in consentLaw per `php artisan consentlaw:verwaltung-token <e-mail>`, `.env`-Werte), Nutzung, Fehlern und Fake; Changelog nennt die Version.

## Nicht-Ziele
- Schreibende Funktionen (speichern, AVV erzeugen) – erst nach neuer Freigabe; Online-Stellen: [online-stellen](online-stellen.md) (#4363).
- Oberfläche, Routen, Blade-Komponenten für die Verwaltung; Cache und Fallback; Versionsvergleich (Diff) im Paket.

## Offene Punkte
- keine
