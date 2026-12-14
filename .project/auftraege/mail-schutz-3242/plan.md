# Plan mail-schutz (#3242)
Stand: fertig, gemergt cbb67a5 (ABSCHLUSS: OK, 893 Tests grün), Tag 1.3.0
Spec: .project/specs/features/mail-schutz.md (AK1–AK5) — selbst freigegeben (automode 2026-12-12)
Bestehende Tests: tests/DocumentFormatTest.php, tests/MarkdownAusgabeTest.php, tests/KernablaufTest.php

## Gehört in ein Paket für alle?
Nutzende Apps: access-programmierer.com, consentlaw, excel-programmierer.com, homepage-betreuung.com, it-entwickler-hilbert.de, it-hilbert.com, newLV, start.lan, upload, vba-programmierer.com.
a) Alle Webprojekte (Auftrag Joerg #3229, Folge-Tasks #3233–#3238). b) Nein, Option Standard aus. c) Ja.
Entscheidung: als Option mit sicherem Standard bauen, Minor 1.3.0.

## Aufgaben
- [x] T1 (AK1–AK4) test-writer — Tests: tests/MailSchutzTest.php
- [x] T2 (AK1–AK5) [pro] Filter, Config, README, composer suggest
- [x] T3 NACHWEIS
