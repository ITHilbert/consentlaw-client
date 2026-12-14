<!-- spec-status: ungeprueft -->
# Command consentlaw:load

## Zweck
Der Command, der Cache und Sperrvermerk verwirft und alle Inhalte frisch lädt, heißt `consentlaw:load` (User-Vorgabe 2026-10-21).

Vorgänger: `consentlaw:warm` → `consentlaw:reload` (2026-10-20) → `consentlaw:load` (2026-10-21).

## Akzeptanzkriterien
- **AK1 — Laden:** Gegeben das Package ist installiert, wenn `php artisan consentlaw:load` (optional `--locale=…`) aufgerufen wird, dann lädt er alle Inhalte frisch – Ausgaben, Exit-Codes, Token-Hinweis, Fallback-Stand und Störungsmeldungen wie bisher.
- **AK2 — Ein Name:** Code, Meldungstexte (`Stoerungsfall`), Code-Kommentare und README nennen den Command nur als `consentlaw:load`. Im Changelog „Unveröffentlicht“ steht kein Eintrag zur Umbenennung.

### Vorgänger reload-command
*Aus der früheren Spec `reload-command` (Umbenennung `consentlaw:warm` → `consentlaw:reload`); eigene AK-Nummern, durch AK1/AK2 oben überholt.*

- **AK1 — Neuer Name:** Gegeben das Package ist installiert, wenn `php artisan consentlaw:reload` (optional `--locale=…`) aufgerufen wird, dann verhält er sich exakt wie bisher `consentlaw:warm` (Ausgaben, Exit-Codes, Token-Hinweis, Fallback-Stand).
- **AK2 — Alter Name weg:** Gegeben das Package ist installiert, wenn `consentlaw:warm` aufgerufen wird, dann ist der Command unbekannt (kein Alias).
- **AK3 — Doku:** README und Code-Kommentare nennen nur noch `consentlaw:reload`; Changelog unter „Unveröffentlicht“ als Breaking Change. Abschnitte zu bereits veröffentlichten Versionen („Upgrade auf …“) bleiben unverändert.

## Offene Punkte
- Abschnitt „Vorgänger reload-command“ AK1 und AK3 sind durch AK1/AK2 oben überholt (`consentlaw:reload` existiert nicht mehr, `src/Console/ConsentLawLoadCommand.php`); AK2 dort (`consentlaw:warm` unbekannt) gilt weiter. Beim Prüfen bereinigen.
