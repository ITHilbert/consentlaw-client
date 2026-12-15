# fallback-log-3845 (#3845)

Stand: T1+T2 grün, nächster Schritt abschliessen
Bestehende Tests: tests/FallbackTokenWechselTest.php, tests/FallbackNach404Test.php

## Gehört in ein Paket für alle?
Nacharbeit aus dem Paket-Review #3839, keine App beteiligt; nur Log-Zeile und Tests, Verhalten für Apps unverändert → allgemein, Patch.

## Annahmen (selbst entschieden)
- Spec bleibt (AK12 deckt es; Log ist Fehlerbehandlung, kein neues AK). Log::warning mit Schlüssel/Gruppe (Hash, nie Token) und Fehlermeldung in pruneGroup und forget; übrige catch-Blöcke (put/get/flush) ebenfalls, gleiches Muster.

- [x] T1 (AK12) [pro] FileFallbackStore: Log::warning in den catch-Blöcken — Tests: tests/FallbackSpeicherFehlerTest.php
- [x] T2 (AK12) Tests: 404-Pfad mit anderen Typen/Sprachen, Jobs/Kundenstimmen mit Locale — Tests: tests/FallbackTokenWechselTest.php
