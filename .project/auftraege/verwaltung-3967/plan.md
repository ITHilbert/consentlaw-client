Stand: T1 grün (2cb9c35), T2 README; nächster Schritt Review, abschliessen
Bestehende Tests: tests/AppTestCase.php (Http-Fake-Helfer), tests/TokenSchutzTest.php, tests/SetupTest.php (Domain-Token unverändert)

## Gehört in ein Paket für alle?
- Nutzende Apps (composer.lock): access-programmierer.com, consentlaw, excel-programmierer.com, homepage-betreuung.com, it-entwickler-hilbert.de, it-hilbert.com, marketing, newLV, start.lan, vba-programmierer.com; neu: app-kanzlei (Projekt 64).
- a) Nur app-kanzlei braucht die Verwaltung heute; sie ist aber allgemein für jedes Konto nutzbar (kein App-Name im Paket).
- b) Ändert kein bestehendes Verhalten: neue Config-Gruppe `verwaltung`, keine Route, keine Migration, keine View.
- c) Ja: ohne `CONSENTLAW_VERWALTUNG_TOKEN` inaktiv.
- Entscheidung: als Option mit sicherem Standard im Paket bauen, Minor-Version (Joerg-Freigabe Telegram 375, Task #3967).

## Aufgaben
- [x] T1 (AK1–AK6) [senior] Port `Verwaltung` + `HttpVerwaltung` + Datenobjekte + `FakeVerwaltung` + Config + Provider-Bindung — Tests: tests/VerwaltungLesenTest.php, tests/VerwaltungFehlerTest.php, tests/VerwaltungTokenTest.php, tests/VerwaltungFakeTest.php
- [x] T2 (AK7) selbst: README Abschnitt „Verwaltung“, Changelog 1.9.0

## Annahmen
- Kein Cache/Fallback (Verwaltung zeigt aktuellen Stand).
- 401/403 → eigene `VerwaltungZugriffVerweigertException`, 404 → `ConsentLawResponseException` (wie bisher), sonst Störung → `ConsentLawUnavailableException`.
- Fake als Klasse im Container statt Facade-`fake()` (keine Facade nötig).
