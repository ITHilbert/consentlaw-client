# Spec: mail-schutz — E-Mail-Adressen in Rechtstexten verschleiern (Release 1.3.0)

Anlass: Task #3242, Folge aus #3229 (laravel-kit 1.17.0). Entscheidung Joerg 2026-12-12 20:12: auch im Impressum verschleiert, mit Fallback auf das Kontaktformular; keine Rechtsprüfung nötig.
Risiko: normal (Option, Standard aus)
Freigabe: selbst freigegeben (automode 2026-12-12)

## Ziel
Webprojekte binden Impressum und andere Rechtstexte über `<x-consentlaw::document>` bzw. die Kurzformen ein und können das HTML dort nicht selbst filtern. Mit einer Option läuft das Dokument-HTML durch `ITHilbert\LaravelKit\Kit\MailSchutz::html()` (laravel-kit ≥ 1.17): Adressen stehen dann nicht mehr im ausgelieferten HTML, das Skript `<x-kit::mail-schutz-skript />` im Layout des Projekts macht daraus mailto-Links.

## Akzeptanzkriterien
- **AK1 — Standard aus:** Gegeben `consentlaw.mail_schutz.aktiv` ist nicht gesetzt oder `false` (Env `CONSENTLAW_MAIL_SCHUTZ`), wenn `<x-consentlaw::impressum />` mit einem Dokument gerendert wird, das `info@example.org` als mailto-Link und als freien Text enthält, dann ist die Ausgabe exakt wie bisher (Adresse und mailto-Link unverändert).
- **AK2 — Option an:** Gegeben `consentlaw.mail_schutz.aktiv = true` und die Filterklasse ist vorhanden, wenn dasselbe Dokument gerendert wird (HTML- und Markdown-Format), dann enthält die Ausgabe `info@example.org` nicht mehr (weder Klartext noch `info%40example.org` noch `&#64;`) und trägt `data-kit-mail`; der übrige Inhalt des Dokuments bleibt.
- **AK3 — Filterklasse fehlt:** Gegeben die Option ist an, aber die Klasse aus `consentlaw.mail_schutz.klasse` (Standard `ITHilbert\LaravelKit\Kit\MailSchutz`) existiert nicht oder hat keine statische Methode `html`, dann ist die Ausgabe unverändert wie AK1 und es entsteht kein Fehler.
- **AK4 — Alle Dokument-Ausgaben:** Die Option wirkt in der Komponente `<x-consentlaw::document>` (und damit in allen Kurzformen) und in der Paket-Seite `consentlaw::pages.document`.
- **AK5 — Doku:** README-Abschnitt „E-Mail-Adressen verschleiern“ (Option, Env, Voraussetzung laravel-kit ≥ 1.17 und `<x-kit::mail-schutz-skript />` im Layout, Fallback-Ziel über `LARAVELKIT_MAIL_SCHUTZ_FALLBACK_URL` oder Route `kontakt`), Changelog 1.3.0, `suggest` für `ithilbert/laravel-kit` in `composer.json`.

## Erweiterung #3252: Adresse sichtbar (Release 1.4.0)
Anlass: Task #3252 (Auftrag Joerg 2026-12-12 nach Auskunft Rechtsanwalt, Task #3234): Im Impressum muss die Adresse ohne JavaScript lesbar sein (§ 5 Abs. 1 Nr. 2 DDG). laravel-kit 1.18 bietet dafür `MailSchutz::html($html, 'sichtbar')` (Adresse als HTML-Entities, Skript macht nur den Link).
Freigabe: selbst freigegeben (automode 2026-12-12, Inhalt aus Task #3252)

- **AK6 — Modus sichtbar:** Gegeben `consentlaw.mail_schutz.aktiv = true` und kein abweichender Modus, wenn das Dokument aus AK2 gerendert wird (HTML- und Markdown-Format), dann enthält der Rohtext weder `info@example.org` noch `mailto:`, trägt `data-kit-mail`, und nach `html_entity_decode` steht die Adresse als Text darin (ohne JavaScript lesbar); kein Link „Kontaktformular“.
- **AK7 — Modus wählbar:** `consentlaw.mail_schutz.modus` (Env `CONSENTLAW_MAIL_SCHUTZ_MODUS`, Standard `sichtbar`) wird als zweites Argument an `klasse::html()` gegeben; mit `link` ist die Ausgabe wie in 1.3.0 (AK2). Mit Option aus bleibt AK1 unverändert.
- **AK8 — Doku:** README-Abschnitt „E-Mail-Adressen verschleiern“ nennt Modus, Env, Voraussetzung laravel-kit ≥ 1.18 für `sichtbar`; Changelog 1.4.0; `suggest` `^1.18`.

## Nicht-Ziele
- Keine harte Abhängigkeit auf laravel-kit.
- Keine Verschleierung in Jobs und Banner.
- Einsatz in den Webprojekten: Tasks #3233–#3238.

## Entscheidungsspielraum
- Ort der Filterung (z. B. Methode in `KomponentenInhalt` oder kleine Support-Klasse); Config-Struktur unter `consentlaw.mail_schutz`.
