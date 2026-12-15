# fallback-token-3839 (#3839)

Stand: T1 grün (FallbackTokenWechselTest 20/20, Paket-Suite 1010 OK), nächster Schritt abschliessen
Bestehende Tests: tests/FallbackNach404Test.php, tests/KernablaufTest.php, tests/NichtVeroeffentlichtCacheTest.php

## Gehört in ein Paket für alle?
- Nutzende Apps: wie #3835 (alle Apps mit consentlaw-client; Task kommt aus dem Review des Pakets, nicht aus einer App)
- a) Ja, jede App kann den Token wechseln; alte Fallback-Dateien (Personendaten) betreffen alle.
- b) Gelöscht wird nur Zwischenspeicher früherer Tokens, der ohnehin nie mehr ausgeliefert wird; Port `FallbackStore` bleibt unverändert.
- c) Aufräumen als optionales Zusatz-Interface: eigene Speicher ohne es laufen wie bisher.
- Entscheidung: allgemein bauen, Minor-Version, Changelog (Joerg per torrent-admin, Chat #1527, Option A).

## Annahmen (selbst entschieden)
- Neues optionales Interface `Contracts\PrunableFallbackStore` statt neuer Methode in `FallbackStore` — sonst Major für eigene Speicher. Zurück: Interface entfernen.
- Aufräumen bei Erfolg und 404 auch bei `fallback.enabled=false` (wie AK11), nicht bei Störung.

- [x] T1 (AK12) [pro] Endpoints geben dem Resolver die Gruppe `<typ>[.<locale>]` mit; ContentResolver ruft bei Erfolg/404 `pruneGroup(gruppe, key)` am Store, falls er `PrunableFallbackStore` ist; FileFallbackStore löscht `<gruppe>.<ein Segment>.json` außer dem eigenen Key — Tests: tests/FallbackTokenWechselTest.php
