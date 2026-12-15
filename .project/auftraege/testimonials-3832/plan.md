# Plan: testimonials-3832

Spec: [testimonials.md](../../specs/features/testimonials.md) · Branch: `task/testimonials-3832` · Ziel-Release: `1.6.0` · Task #3832

## Gehört in ein Paket für alle?
Nutzende Apps: access-programmierer.com, consentlaw, excel-programmierer.com, homepage-betreuung.com, it-entwickler-hilbert.de, it-hilbert.com, marketing, newLV, start.lan, vba-programmierer.com.
a) allgemein: jede Website mit Kundenstimmen aus consentLaw; Auftrag kommt aus consentLaw (#3744), nicht aus einer einzelnen App · b) kein geändertes Verhalten: Komponente nur bei Einbindung, `consentlaw:load` bewusst unverändert, `flush` verwirft nur einen Cache-Eintrag mehr · c) ja, opt-in.
Entscheidung: allgemein bauen, Minor 1.6.0. Moderator-Ablauf (test-writer → coder-pro), da über 100 Zeilen.

## Annahmen (automode)
- Fehlender `echtheit_hinweis` → keine Stimmen ausgeben (fail closed, Pflichtangabe), statt eines im Paket erfundenen Textes. Zurück: Standardtext im Paket ergänzen.
- `consentlaw:load` ohne Testimonials (keine Warnung in Apps ohne Stimmen). Zurück: Zeile im Load-Command ergänzen.
- Der Task-Text „wartet, bis consentLaw live ist“ betrifft den Einsatz in Apps, nicht den Bau: die Komponente bleibt bis dahin leer (404 → kein Inhalt).

## Aufgaben
- [x] T1 [pro] (AK1–AK7) Tests `tests/TestimonialsTest.php`, dann `Data/Testimonial`, `Endpoints/TestimonialsEndpoint`, `ConsentLawClient::testimonials()`, `flush`, `KomponentenInhalt::testimonials()`, Komponente `testimonials.blade.php`, `NeuLadenController` Typ, Facade-Doku, README, Changelog.

## Stand
T1 gebaut, Review 1 muss (ungültiges Datum → 500) und 1 sollte (Doppelabruf) behoben mit Regressionstests (980 Tests grün); Rest-Funde #3834 (Log-Drosselung), #3835 (Fallback nach 404). Nächster Schritt: Merge, Release 1.6.0, Host-Submodul.
