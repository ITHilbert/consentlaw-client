# Plan mail-sichtbar-3252 (Task #3252)
Stand: Spec-Diff, wartet auf laravel-kit 1.18 (Modus sichtbar)
Bestehende Tests: tests/MailSchutzTest.php

Gehört in ein Paket für alle? Auftrag direkt von Joerg. Nutzer consentlaw-client: 10 Apps (lokal nur it-hilbert.com mit CONSENTLAW_MAIL_SCHUTZ=true). a) alle Impressen brauchen die sichtbare Adresse; b) ändert nur Apps mit Option an, und das ist der Zweck (Rechtslage); c) Modus per Config wählbar, `link` stellt 1.3.0 her. Entscheidung: allgemein bauen, Minor 1.4.0.

- [ ] T1 (AK6, AK7) [pro] Config `modus`, Filter gibt ihn an html() — Tests: tests/MailSchutzTest.php
- [ ] T2 (AK8) README, Changelog, suggest — selbst
