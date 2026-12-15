# Prüfung: release-1.4.3 — 2026-12-15 (Stapel-Review 1.4.2..HEAD)

Bereich: c4c79ac (Spec), 69d091e (Komponente/Tests), 60f1948 (Merge), 5a93747 (Changelog), alle #3559.
Hinweis: Ausgecheckt war `task/release-1.4.3` (Release-Branch = main 60f1948 + Changelog-Commit), nicht `main`; laut Moderator so gewollt, geprüft wurde HEAD des Release-Branches.

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| AK5 „dann entsteht ein Link mit dem Text „Cookie-Einstellungen““ | bestanden | `CookieEinstellungenKomponenteTest::test_rendert_link_mit_text_cookie_einstellungen` grün |
| AK5 „und dem Attribut `data-consentlaw-cookie-einstellungen`“ | bestanden | `test_ak5_schaltflaeche_traegt_das_datenattribut_fuer_banner_js` grün; Sonde-Render zeigt Attribut am `<button>` |
| AK5 „über das `banner.js` beim Klick den Banner öffnet“ | teilweise | Delegation in consentlaw `public/build/banner/banner.296421570f.js` und live `https://consentlaw.eu/build/banner/banner.296421570f.js` gelesen (`document.addEventListener("click", …)`, läuft Eltern hoch, `hasAttribute("data-consentlaw-cookie-einstellungen")` → `preventDefault`, `x()`), #3562 (Rollout) erledigt; Browser-Lauf mit echtem banner.js und CSP `script-src 'self'`: Klick auf Kind-`<span>` ausgelöst, keine CSP-Verletzung, Öffnen des Banners nicht sichtbar prüfbar (Konfig-API lokal 404) |
| AK5 „der Link trägt kein Inline-JavaScript (kein `onclick`, kein `window.ConsentLaw.open()` im HTML)“ | bestanden | `test_ak5_kein_inline_javascript_an_der_schaltflaeche` grün (auch kein `javascript:`, kein `<script>`); Diff der Blade-Datei |
| AK5 „und lädt die Seite weder neu noch springt er zum Seitenanfang“ | bestanden | `<button type="button">` ohne href (AK8-Tests grün); Sonde in `<form>`: `type="button"`, kein Submit; banner.js ruft `preventDefault` |
| AK5 „Mit Slot ersetzt der Slot den Text“ | bestanden | Komponenten-Tests grün; Sonde mit Slot `Meine <b>Einst</b>` |
| AK5 „übergebene Attribute (z. B. `class`) landen am Link“ | bestanden | Tests grün; Sonde `class="a"` am Button |
| AK7 „…dass die Schaltfläche über `data-consentlaw-cookie-einstellungen` ohne Inline-JavaScript öffnet (AK5)“ | bestanden | README.md:159; `BannerReadmeTest::test_readme_nennt_datenattribut_ohne_inline_javascript` grün |
| AK7 übrige Aussagen (beide Komponenten, Schalterwerte, onclick/href nicht übernommen, banner.js von consentLaw) | bestanden | `BannerReadmeTest` 5/5 grün; veralteter Satz „eigenen Klick-Handler“ entfernt |
| AK8 „ein `<button type="button">` ohne `href`-Attribut (kein `<a href="#">`, kein `javascript:`)“ | bestanden | Komponenten-Tests grün |
| AK8 „AK5 gilt für die Schaltfläche (… Datenattribut statt Inline-JavaScript)“ | bestanden | wie AK5 |
| AK12 „Gegeben `… onclick="…" href="…" class="x" />` … dann hat die Schaltfläche kein `onclick`“ | bestanden | `BannerSchalterTokenTest` (AK12) grün: `assertStringNotContainsStringIgnoringCase('onclick', $button)` |
| AK12 „und kein `href`“ | bestanden | derselbe Test |
| AK12 „übrige Attribute wie `class` bleiben“ | bestanden | derselbe Test (`class="x"`) |
| Randfall 3 „Schaltfläche geklickt, bevor `banner.js` geladen ist → kein Klick-Handler da, der Klick tut nichts“ | bestanden | kein Inline-Handler im HTML (Test grün); `type="button"` ohne Formular-Submit |
| Randfall 3 „und erzeugt keinen JavaScript-Fehler“ | bestanden | ohne Handler kein Code, der fehlschlagen kann; Browser-Lauf: Klick ohne JS-Fehler (die 2 Konsolenmeldungen stammen nur vom fehlenden Konfig-Endpunkt der Sonde) |
| Changelog/README 1.4.3 (ZIEL) | bestanden | README.md:570–573 Abschnitt `### 1.4.3 (2026-12-15)` mit #3559 |
| Hintergrund-Aussage „wirkt auch bei einer CSP ohne `'unsafe-inline'`“ | teilweise | für `script-src` im Browser bestätigt (keine CSP-Verletzung); der mitgelieferte Inline-`<style>` (AK9) würde bei `style-src` ohne `'unsafe-inline'` blockiert, Schaltfläche funktioniert dann, aber im Browser-Standardstil |

## Sicherheit
- Escaping: Slot und Attribute laufen über Blade `{{ }}`/`ComponentAttributeBag` (escaped); Datenattribut ist fest.
- Groß-/Kleinschreibung: `except(['onclick','href'])` filtert nur kleingeschriebene Namen. Sonde: `onClick="alert(1)"`, `ONCLICK="…" HREF="#"` landen unverändert am `<button>`. Wert stammt aus dem Template des Hosts (kein Nutzereingang), daher keine Lücke, aber AK5 „kein Inline-JavaScript“ ist für diese Schreibweise umgehbar; Verhalten besteht seit #3507 (1.4.x), nicht neu im Bereich.
- Keine Mandanten-, Rechte-, Upload- oder Datenbankänderung im Bereich.

## Regressionen
- `tests/CookieEinstellungenKomponenteTest.php`: OK (13 Tests)
- `tests/BannerSchalterTokenTest.php`: OK (23 Tests)
- `tests/BannerReadmeTest.php`: OK (5 Tests)
- `tests/CookieEinstellungenStilTest.php` (nennt die geänderte Datei): OK (9 Tests)
- Ganze Paket-Suite `phpunit -c phpunit.xml`: OK (924 Tests, 4137 Assertions)

## Funde: 0 muss, 2 sollte, 1 kann
- sollte: `except(['onclick','href'])` ist case-sensitiv; `onClick`/`ONCLICK`/`HREF` werden übernommen — Sonde-Render (Scratchpad-Test), Altlast seit #3507
- sollte: README-Satz „wirkt auch bei einer CSP ohne 'unsafe-inline'“ gilt nur für `script-src`; Inline-`<style>` wird bei striktem `style-src` blockiert — Blade-Datei Zeile 4, README.md:159
- kann: vom Host übergebenes `data-consentlaw-cookie-einstellungen="x"` steht doppelt am Button (harmlos) — Sonde-Render

## Neue Tasks: #3638 cookie-einstellungen – Nacharbeit aus Review release-1.4.3

## Fazit: freigegeben
