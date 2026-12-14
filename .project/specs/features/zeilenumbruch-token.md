<!-- spec-status: ungeprueft -->
# Zeilenumbrüche und Token-Schutz

## Zweck
Rechtstexte werden so dargestellt, wie sie in consentLaw zeilenweise gepflegt sind, und der Domain-Token erscheint nie in Logs oder Fehlermeldungen.

## Regeln
- Zeilenende mit zwei Leerzeichen (klassischer harter Umbruch) → genau ein `<br />`, kein doppelter.
- `<br>` im Text (bestehendes Verhalten) → weiterhin genau ein `<br />`.
- `<br>` direkt vor einem Zeilenende (`Zeile1<br>\nZeile2`, auch `\r\n` und `<br />`) → genau ein `<br />`, kein doppelter Umbruch.
- Token kürzer als 5 Zeichen → vollständig maskiert.
- Die Filterung nach AK4/AK10 steht in [robustheit](robustheit.md).

## Akzeptanzkriterien
- **AK1 — Einfacher Zeilenumbruch = Zeilenumbruch:** Gegeben Markdown mit einfachen Zeilenumbrüchen (`\n` oder `\r\n`) innerhalb eines Absatzes, wenn es gerendert wird (Dokumente und Job-Beschreibungen, alle Ausgabestellen inkl. JSON-LD), dann steht an jeder dieser Stellen ein `<br />`. Leerzeilen trennen weiterhin Absätze (`<p>`), Listen/Überschriften/Tabellen/Code-Blöcke bleiben unverändert, die Filterung nach AK4/AK10 (Feature robustheit) gilt unverändert.
- **AK2 — Kein Token in Meldungen:** Gegeben eine Störung, ein 404 oder ein sonstiger Fehler beim Abruf, wenn das Package eine Exception-Meldung erzeugt oder ins Log schreibt, dann enthält keine Meldung und kein Log-Kontext den Token im Klartext. URLs erscheinen mit maskiertem Token (z. B. `…/api/impressum/abcd…`, höchstens die ersten 4 Zeichen).

## Offene Punkte
- keine
