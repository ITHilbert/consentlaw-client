# fallback-404-3835 (#3835)

Stand: T1 grün (FallbackNach404Test 7/7), nächster Schritt Nachweis und abschliessen
Bestehende Tests: tests/NichtVeroeffentlichtCacheTest.php, tests/KernablaufTest.php, tests/FehlerstatusTest.php, tests/TestimonialsTest.php

## Gehört in ein Paket für alle?
- Nutzende Apps: access-programmierer.com, consentlaw, excel-programmierer.com, homepage-betreuung.com, it-entwickler-hilbert.de, it-hilbert.com, marketing, newLV, start.lan, vba-programmierer.com
- a) Ja, alle Apps speichern Fallback-Dateien; ein 404 heißt überall „nichts veröffentlicht“.
- b) Ändert Verhalten aller Apps nur zum Sichereren: gelöscht wird nur ein Zwischenspeicher, angezeigt wurde der Inhalt nach 404 ohnehin nicht.
- c) Keine Option nötig.
- Entscheidung: allgemein bauen, Minor-Version, Changelog (Joerg per torrent-admin, Chat #1522).

- [x] T1 (AK11) [pro] ContentResolver::resolve() ruft bei 404 FallbackStore::forget($key) — Tests: tests/FallbackNach404Test.php
