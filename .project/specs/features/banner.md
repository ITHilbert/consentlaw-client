<!-- spec-status: ungeprueft -->
# Consent-Banner

## Zweck
Eine Homepage bindet den Consent-Banner von consentLaw mit einer Zeile im Layout ein, ohne den Token oder die Script-Adresse selbst zusammenzubauen. Ein Link „Cookie-Einstellungen“ öffnet den Banner erneut. Das Script selbst bleibt bei consentLaw und wird von dort geladen (User 2026-10-26).

- consentLaw liefert den Banner als `<script src="{CONSENTLAW_URL}/banner.js?token={api_token}" defer></script>` aus (Snippet im consentLaw-Dashboard, Modul `banner`). Der Token ist derselbe Domain-Token wie für die Rechtstexte (`CONSENTLAW_TOKEN`).
- `banner.js` stellt `window.ConsentLaw.open()` bereit (der alte Alias `window.CookieScript` ist abgelöst, Task #1568, 2026-11-18; Spec-Lücke: Umbenennung, kein neues Verhalten).
- `banner.js` öffnet den Banner bei Klick auf jedes Element mit dem Attribut `data-consentlaw-cookie-einstellungen` (Event-Delegation, auch Kind-Elemente und nachträglich eingefügte; consentlaw #3552, Spec banner-widerruf AK14, ausgerollt mit #3562). Die Schaltfläche braucht darum kein Inline-JavaScript und wirkt auch bei einer CSP ohne `'unsafe-inline'` (#3559, 2026-12-15).

## Regeln
- **Randfall 1:** `CONSENTLAW_URL` mit abschließendem `/` → kein doppelter `/` vor `banner.js` (AK1).
- **Randfall 2:** Komponente zweimal im Layout → zweimal ausgegeben. Verhindern ist Sache des Layouts, nicht der Komponente.
- **Randfall 3:** Schaltfläche geklickt, bevor `banner.js` geladen ist → kein Klick-Handler da, der Klick tut nichts und erzeugt keinen JavaScript-Fehler (AK5: die Schaltfläche trägt kein Inline-JavaScript).
- Die Bedingung „Banner aktiv“ (AK1–AK3, AK6) steht nur an einer Stelle.

## Akzeptanzkriterien
- **AK1 — Script-Tag:** Gegeben `CONSENTLAW_TOKEN` ist gesetzt und der Banner ist eingeschaltet, wenn `<x-consentlaw::banner />` gerendert wird, dann enthält die Ausgabe genau ein `<script>` mit `src="{base_url}/banner.js?token={token}"` und dem Attribut `defer`. `base_url` steht ohne abschließenden `/` (auch wenn `CONSENTLAW_URL` mit `/` endet), der Token ist URL-kodiert und HTML-maskiert.
- **AK2 — Ohne Token nichts:** Gegeben `CONSENTLAW_TOKEN` ist leer oder nicht gesetzt, wenn `<x-consentlaw::banner />` gerendert wird, dann ist die Ausgabe leer (kein Script, kein Fehler, keine Exception).
- **AK3 — Schalter:** Gegeben `CONSENTLAW_BANNER_ENABLED=false`, wenn `<x-consentlaw::banner />` gerendert wird, dann ist die Ausgabe leer, auch bei gesetztem Token. Ist die Variable nicht gesetzt, ist der Banner eingeschaltet. Der Wert steht in der Konfiguration unter `consentlaw.banner.enabled`.
- **AK10 — Schalterwerte (#3507):** Gegeben `consentlaw.banner.enabled` ist `false`, `0`, `off`, `no` oder leer (`''`), auch in anderer Groß-/Kleinschreibung (`OFF`, `No`), wenn `<x-consentlaw::banner />` oder `<x-consentlaw::cookie-einstellungen />` gerendert wird, dann ist die Ausgabe leer. `true`, `1`, `on`, `yes` schalten ein; ein anderer, nicht erkennbarer Wert (z. B. `aus`) lässt den Banner wie bisher eingeschaltet (sicherer Standard: kein stilles Abschalten der Einwilligung). Gelesen wird wie `filter_var(…, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE)`.
- **AK11 — Token getrimmt (#3507):** Gegeben `CONSENTLAW_TOKEN` besteht nur aus Leerzeichen, dann gilt er als nicht gesetzt (AK2, AK6: Ausgabe leer). Gegeben der Token hat Leerzeichen am Anfang oder Ende, dann steht er in `src` ohne diese Leerzeichen (AK1).
- **AK12 — Keine doppelten Attribute (#3507):** Gegeben `<x-consentlaw::cookie-einstellungen onclick="…" href="…" class="x" />`, wenn die Komponente gerendert wird, dann hat die Schaltfläche kein `onclick` und kein `href`; übrige Attribute wie `class` bleiben. *(#3559: vorher „genau ein `onclick`, das eigene“; das eigene entfällt mit AK5.)*
- **AK4 — Kein API-Aufruf:** Gegeben AK1, AK2 oder AK3, wenn die Komponente gerendert wird, dann ruft der Client die consentLaw-API nicht auf (kein HTTP-Request, kein Cache-, kein Fallback-Zugriff).
- **AK5 — Link „Cookie-Einstellungen“:** Gegeben der Banner ist laut AK1 aktiv, wenn `<x-consentlaw::cookie-einstellungen />` gerendert wird, dann entsteht ein Link mit dem Text „Cookie-Einstellungen“ und dem Attribut `data-consentlaw-cookie-einstellungen`, über das `banner.js` beim Klick den Banner öffnet; der Link trägt kein Inline-JavaScript (kein `onclick`, kein `window.ConsentLaw.open()` im HTML) und lädt die Seite weder neu noch springt er zum Seitenanfang. Mit Slot ersetzt der Slot den Text; übergebene Attribute (z. B. `class`) landen am Link. *(#3559, 2026-12-15: vorher Aufruf von `window.ConsentLaw.open()` per `onclick`.)*
- **AK6 — Link nur bei aktivem Banner:** Gegeben kein Token (AK2) oder `CONSENTLAW_BANNER_ENABLED=false` (AK3), wenn `<x-consentlaw::cookie-einstellungen />` gerendert wird, dann ist die Ausgabe leer.
- **AK8 — Schaltfläche statt Platzhalter-Link:** Gegeben der Banner ist laut AK1 aktiv, wenn `<x-consentlaw::cookie-einstellungen />` gerendert wird, dann ist das Element ein `<button type="button">` ohne `href`-Attribut (kein `<a href="#">`, kein `javascript:`); AK5 gilt für die Schaltfläche (Text, Slot, Attribute wie `class`, Datenattribut statt Inline-JavaScript). *(2026-11-05 ergänzt, User: homepage-betreuung.com verbietet Platzhalter-Links im Footer; eine Aktion ohne Ziel ist semantisch eine Schaltfläche.)*
- **AK9 — Eigener Linkstil (#1417):** Gegeben der Banner ist laut AK1 aktiv, wenn `<x-consentlaw::cookie-einstellungen />` gerendert wird, dann liefert die Komponente eine Stilregel mit, die die Schaltfläche ohne Zutun des Hosts wie einen Text-Link darstellt (`background: none`, `border: 0`, `padding: 0`, `font: inherit`, `color: inherit`, `cursor: pointer`). Die Regel hat die Spezifität null (`:where(...)`), sodass Klassen des Hosts sie überschreiben; mehrere Komponenten auf einer Seite liefern die Regel nur einmal. Ausgeschaltet (AK2, AK3) bleibt die Ausgabe leer, auch ohne Stilregel. *(2026-11-17 ergänzt, Spec-Lücke aus Task #1417.)*
- **AK7 — README:** Die README beschreibt beide Komponenten, den Schalter `CONSENTLAW_BANNER_ENABLED` mit den erkannten Werten (AK10), dass `onclick` und `href` an der Schaltfläche nicht übernommen werden (AK12), dass die Schaltfläche über `data-consentlaw-cookie-einstellungen` ohne Inline-JavaScript öffnet (AK5), und dass `banner.js` von consentLaw geladen wird.

## Offene Punkte
- keine
