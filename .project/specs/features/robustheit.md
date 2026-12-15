<!-- spec-status: ungeprueft -->
# Robustheit und sichere Ausgabe

## Zweck
Rechtstexte und Jobs sind auf der Kunden-Homepage **immer** verfügbar, die Seite wird bei einem consentLaw-Ausfall nicht langsam, und Inhalte aus consentLaw können kein Skript in die Homepage einschleusen.

Abruf in der Reihenfolge Cache → API → Fallback-Datei; nur 404 heißt „nicht veröffentlicht“; Markdown aus consentLaw wird an einer Stelle gefiltert gerendert.

## Regeln
- Fallback-Datei vorhanden, aber beschädigt (kein JSON) → wie „kein Fallback“, keine Exception.
- Cache deaktiviert (`cache.enabled=false`) → AK3 gilt trotzdem (Wartezeit hängt nicht am Inhalts-Cache).
- HTML-Format (`format: html`, alte Daten) wird nicht durch den Markdown-Renderer geschickt; consentLaw filtert HTML beim Speichern.

## Akzeptanzkriterien
- **AK1 — Kernablauf abgesichert (bestehendes Verhalten):**
  - a) Gegeben ein frischer Cache-Eintrag, wenn ein Inhalt abgerufen wird, dann erfolgt kein HTTP-Aufruf.
  - b) Gegeben kein Cache-Eintrag und eine erfolgreiche API-Antwort, wenn abgerufen wird, dann wird der Inhalt geliefert, gecacht und als Fallback-Datei gespeichert.
  - c) Gegeben eine Störung (Timeout/Verbindungsfehler/5xx) und eine Fallback-Datei, wenn abgerufen wird, dann wird der Fallback-Inhalt geliefert und als veraltet (`isStale`) markiert.
  - d) Gegeben eine 404-Antwort, wenn abgerufen wird, dann wird nichts geliefert (null bzw. leere Job-Liste) — auch wenn eine Fallback-Datei existiert.
- **AK2 — Nur 404 heißt „nicht veröffentlicht“:** Gegeben eine Antwort mit einem anderen Fehlerstatus als 404 (z. B. 429, 401, 403) und eine Fallback-Datei, wenn abgerufen wird, dann wird wie bei einer Störung der Fallback geliefert (AK1c).
- **AK3 — Kein Dauer-Warten bei Ausfall:** Gegeben eine Störung (AK1c oder AK2), wenn innerhalb der Wartezeit `consentlaw.fallback.retry_after` (Standard 300 s) erneut abgerufen wird, dann erfolgt kein HTTP-Aufruf, sondern der Fallback wird direkt geliefert — auch wenn kein Fallback existiert (dann direkt nichts). Nach Ablauf der Wartezeit wird die API erneut gefragt.
- **AK4 — Sichere Markdown-Ausgabe:** Gegeben Markdown-Inhalt (Dokument oder Job-Beschreibung) mit rohem HTML (`<script>`, `<iframe>`, `<img onerror=…>`) oder einem `javascript:`-Link, wenn er gerendert wird (Komponente, Fertig-Seite, JSON-LD der Jobs), dann enthält die Ausgabe weder das Tag noch den Event-Handler noch den `javascript:`-Link. `<br>`, `<br/>`, `<br />` im Markdown werden zu einem Zeilenumbruch. Das Rendern geschieht an **einer** Stelle im Package.
- **AK5 — Format aus der API:** Gegeben eine Antwort mit `"format": "markdown"` bzw. `"html"`, wenn das Dokument erzeugt wird, dann gilt dieses Format, ohne Erkennung am Inhalt. *(bestehendes Verhalten, absichern)*
- **AK6 — Standard-URL:** Gegeben keine `CONSENTLAW_URL`, wenn der Client eine Anfrage baut, dann geht sie an `https://www.consentlaw.eu`.
- **AK7 — warm scheitert nur bei echten Problemen:** Gegeben `consentlaw:warm`, wenn ein Typ nicht veröffentlicht ist (404), dann wird er als Hinweis gemeldet, der Befehl endet aber mit SUCCESS. FAILURE nur, wenn ein Typ wegen einer Störung weder von der API noch aus dem Fallback geliefert werden konnte, oder ohne Token.

*Ergänzt nach Review (2026-10-16):*

- **AK8 — „Nicht veröffentlicht“ wird gecacht:** Gegeben eine 404-Antwort, wenn derselbe Inhalt innerhalb der Cache-TTL erneut abgerufen wird, dann erfolgt kein HTTP-Aufruf und es wird weiterhin nichts geliefert. Eine 404-Antwort wird nicht wiederholt (kein Retry) — ein Abruf = genau ein HTTP-Aufruf. Bei deaktiviertem Cache (`cache.enabled=false` oder TTL 0) wird nicht gecacht.
- **AK9 — Ungültiger Token fällt bei `warm` auf:** Gegeben `consentlaw:warm`, wenn **alle** Typen (Dokumente und Jobs) mit 404 antworten, dann endet der Befehl mit FAILURE und einem Hinweis, den Token zu prüfen. Sind nur einzelne Typen 404, gilt AK7 (SUCCESS).
- **AK10 — Kein ungefilterter Pfad ohne Formatangabe:** Gegeben eine Antwort ohne `format`, wenn das Dokument erzeugt wird, dann gilt `markdown` (→ Ausgabe läuft durch den Markdown-Filter nach AK4) — auch wenn der Inhalt wie HTML aussieht. Die Formaterkennung am Inhalt entfällt. **Allowlist** *(ergänzt nach Review Runde 2)*: Nur ein Format exakt `html` wird ungefiltert ausgegeben; jeder andere Wert (leer, `HTML`, `text`, unbekannt, falscher Datentyp) gilt als Markdown und läuft durch den Filter — für Dokumente (`format`) und Job-Beschreibungen (`description_format`) gleichermaßen.
- **AK11 — 404 löscht den Fallback** *(ergänzt #3835, Joerg 2026-12-15)*: Gegeben eine Fallback-Datei mit früherem Inhalt (z. B. Kundenstimmen mit Namen, Jobs mit Kontaktdaten), wenn consentLaw beim tatsächlichen Abruf mit 404 antwortet, dann wird die Fallback-Datei dieses Inhalts gelöscht — für jeden Typ (Dokumente, Jobs, Kundenstimmen); Fallback-Dateien anderer Inhalte bleiben, und eine spätere Störung liefert für diesen Inhalt nichts aus dem Fallback.
- **AK12 — Token-Wechsel räumt alte Fallback-Dateien auf** *(ergänzt #3839, Joerg 2026-12-15, Option A)*: Gegeben eine Fallback-Datei desselben Inhalts (gleicher Typ, gleiche Sprache) unter einem früheren Token, wenn mit dem aktuellen Token tatsächlich abgerufen wird und consentLaw den Inhalt liefert oder mit 404 antwortet, dann wird die Fallback-Datei des früheren Tokens gelöscht — für jeden Typ (Dokumente, Jobs, Kundenstimmen) und unabhängig von `fallback.enabled`. Fallback-Dateien anderer Typen und anderer Sprachen bleiben; bei einer Störung wird nichts gelöscht. Ein eigener Fallback-Speicher ohne Aufräum-Fähigkeit funktioniert unverändert weiter.

## Offene Punkte
- AK7 und AK9 nennen `consentlaw:warm`; der Command heißt heute `consentlaw:load` (`src/Console/ConsentLawLoadCommand.php`, siehe [load-command](load-command.md)). Wortlaut der AKs bleibt, bis die Spec geprüft ist.
