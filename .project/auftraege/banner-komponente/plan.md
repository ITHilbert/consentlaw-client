# Plan: banner-komponente

Spec: [banner.md](../../specs/features/banner.md) · Branch: `feature/banner-komponente`

## Hinweise
- Komponenten unter `src/Resources/views/components/` (Namespace `consentlaw`, schon registriert im `ConsentLawServiceProvider`).
- Schalter in `src/Config/consentlaw.php` als neuer Block `banner` mit Kommentar im Stil der übrigen Blöcke.
- consentLaw-Task #99 (https://dashboard.lan/agentdashboard/tasks/99): `window.CookieScript` → `window.ConsentLaw`. Umgesetzt mit Task #1568 (2026-11-18): `cookie-einstellungen` ruft `window.ConsentLaw.open()` auf, der alte Alias ist abgelöst.
- `CONSENTLAW_BANNER_ENABLED=` (leer) ist in der Spec offen; über `env()` ergibt das `''` → ausgeschaltet. Bewusst nicht geregelt (Annahme Moderator 2026-10-26).
- Abnehmer danach: it-hilbert.com (eigenes Feature, bindet die Komponente ins Layout ein und ersetzt den toten Usercentrics-Link im Footer).

## Aufgaben
- [x] T0 TESTS: `test-writer` — AK1–AK7; rot: 26 (Banner 12, Link 10, README 4), übrige 790 grün (d5a406c).
- [x] T1 (AK1, AK2, AK3, AK4) [pro] Komponente `banner` + Schalter `banner.enabled` — Tests: `tests/BannerKomponenteTest.php` — 03b1022, GATE grün, NACHWEIS 12/12 grün; „Banner aktiv“ in `Support/BannerFreigabe`
- [x] T2 (AK5, AK6) [pro] Komponente `cookie-einstellungen` — Tests: `tests/CookieEinstellungenKomponenteTest.php` — GATE grün, NACHWEIS 10/10 grün
- [x] T3 (AK7) [junior] README, Changelog „Unveröffentlicht“ — Tests: `tests/BannerReadmeTest.php` — GATE grün, 4/4; Zeile in der Konfig-Tabelle vom Moderator ergänzt
- [x] NACHWEIS: ganze Suite 816/816 grün, Tests seit d5a406c unverändert. Pint `--test` meldet nur `tests/NeuLadenRueckmeldungTest.php` (Altlast, nicht Teil des Features)
- [x] REVIEW: freigegeben, alle AKs bestanden ([pruefung.md](pruefung.md)); 4 Beobachtungen außerhalb der AKs → Feature-Index „Geplant“
- DOKU: README/Changelog sind die Doku des Pakets (T3), kein Doku-Writer nötig

## Stand
Fertig, in `main` gemergt (2026-10-26). Abnehmer it-hilbert.com folgt als eigenes Feature.

## Nachtrag 2026-11-05: AK8 Schaltfläche (fix/cookie-link-button)
- Spec-Lücke aus homepage-betreuung.com (Review consentlaw: FooterTest verbietet href="#"), User: Variante A.
- GATE grün (16 passed, Paket-Suite 839 Tests, 0 rot).
- Offener Punkt acadf89f7f2192cea: AK-fremd (Changelog-Einträge 1.0.0 bleiben Historie; Gestaltung der Schaltfläche in den Homepages ist deren Sache — homepage-betreuung.com zieht `footer-link` nach).
- Review: entfällt (Spec-Lücke, ein Blade-Element, kein Sicherheitsbezug).

Offener Punkt a97c3b0111326aa17: AK-fremd (Changelog 1.2.0→1.2.2: Tag 1.2.1 existiert ohne Eintrag, 1.2.2 ist die nächste Patch-Version; AK9 verlangt eine mitgelieferte Stilregel, ein <style>-Block erfüllt sie, CSP-Hinweis zur README ist eine Kann-Ergänzung, kein AK)
Echtlauf: entfällt (reine Blade-Ausgabe, Paket-Suite 882 Tests grün; Darstellung im Host nicht prüfbar ohne Browser-Host)
Review: entfällt (Bugfix ohne Sicherheitsbezug, <50 Zeilen Produktivcode)

Stand 2026-11-18 (#1568): Umstellung auf window.ConsentLaw (Spec-Lücke/Anpassung). Review: entfällt (Text/Umbenennung ohne neues Verhalten). Echtlauf: entfällt (nur Attributwert im Blade, Test rendert HTML; Klick-Nachweis folgt in den Websites). Abweichung a5d8886a2978deb32: keine. Offener Punkt a5d8886a2978deb32: AK-fremd (GATE-Runner nutzt Host-phpunit.xml ohne Paket-Bootstrap, ROT 0 Tests; Nachweis per -c packages/consentlaw-client/phpunit.xml: 883 Tests grün).
