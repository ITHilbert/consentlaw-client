# Plan verwaltung-online-4363 (Task #4363)
Stand: umgesetzt (coder-senior), Nachweis
Spec: .project/specs/features/verwaltung/online-stellen.md
Bestehende Tests: tests/VerwaltungLesenTest.php, tests/VerwaltungFehlerTest.php, tests/VerwaltungFakeTest.php, tests/VerwaltungTokenTest.php, tests/VerwaltungDatumTest.php
- [x] T1 (AK1–AK5) [pro] HttpVerwaltung::onlineStellen, OnlineGestellteVersion, VerwaltungKonfliktException — Tests: tests/VerwaltungOnlineStellenTest.php
- [x] T2 (AK6) [pro] FakeVerwaltung::onlineStellen, onlineGestellt(), globaleFassung — Tests: tests/VerwaltungOnlineStellenFakeTest.php
- [x] T3 (AK7) README Verwaltung + Changelog 1.11.0 — Tests: tests/VerwaltungOnlineStellenReadmeTest.php

## Gehört in ein Paket für alle? (#4363, aus app-kanzlei #4294)
- Nutzende Apps: access-programmierer.com, app-kanzlei, app-marketing, app-start, consentlaw.eu, excel-programmierer.com, homepage-betreuung.com, it-entwickler-hilbert.de, it-hilbert.com, newLV, vba-programmierer.com; Teil Verwaltung nutzt nur app-kanzlei.
- a) derzeit nur app-kanzlei, Funktion aber allgemein (jedes Konto mit Token `rechtstexte:veroeffentlichen`) · b) kein bestehendes Verhalten geändert (neue Methode; keine App implementiert `Verwaltung` selbst) · c) Opt-in, ohne Aufruf/Token nichts.
- Entscheidung: allgemein im Paket, Minor 1.11.0 (im Task-Protokoll 2026-12-19 02:30).
