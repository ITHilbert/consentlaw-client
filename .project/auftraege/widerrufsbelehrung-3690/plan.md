# Plan: widerrufsbelehrung-3690

Spec: [widerrufsbelehrung.md](../../specs/features/widerrufsbelehrung.md) · Branch: `task/widerrufsbelehrung-3690` · Ziel-Release: `1.5.0` · Task #3690

## Gehört in ein Paket für alle?
Nutzende Apps: access-programmierer.com, consentlaw, excel-programmierer.com, homepage-betreuung.com, it-entwickler-hilbert.de, it-hilbert.com, marketing, newLV, start.lan, vba-programmierer.com.
a) allgemein (jeder Shop mit Widerrufsbelehrung) · b) kein geändertes Verhalten: Komponente nur bei Einbindung, Routen global aus (in keiner App an), `consentlaw:load` holt einen Typ mehr (404 = Hinweis, Exit 0) · c) ja, sicherer Standard.
Entscheidung: allgemein bauen, Minor 1.5.0. Solo (kleine Änderung, Rolle moderator „Dauerhaft frei“).

## Aufgaben
- [x] T1 (AK1–AK4) Tests `tests/WiderrufsbelehrungTest.php`, dann Typ, Methode, Komponente, Seitentitel, Config-Pfad, Facade-Doku, README, Changelog.

## Stand
T1 gebaut (933 Tests grün); nächster Schritt Stapel-Review 1.4.4..HEAD, dann Merge und Release 1.5.0.

## Hinweis
Vier bestehende Tests zählten die Dokumenttypen fest (5 Dokumente + Jobs): `LoadCommandTest`, `NichtVeroeffentlichtCacheTest`, `StoerungsEventsTest` (2×). Laut Spec-Regel behandelt `consentlaw:load` den neuen Typ mit → Erwartung auf 6 Dokumente + Jobs nachgezogen, Prüfinhalt unverändert.
