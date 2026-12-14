<!-- spec-status: ungeprueft -->
# Rechtstext-HTML an einer Stelle, Jobs-Seite, with-schema

## Zweck
Rechtstexte werden an genau einer Stelle als HTML aufbereitet (`Document::contentHtml()`), die Paket-Jobs-Seite ruft die Stellen einmal ab, und die README beschreibt `with-schema`. Anlass: Punkte aus den Reviews (2026-10-27).

## Regeln
1. Leerer Inhalt (`Document::isEmpty()`): `contentHtml()` liefert einen leeren String, die Views verhalten sich wie bisher.
2. Unbekanntes oder fehlendes Format: wie bisher behandelt (`Inhaltsformat::ausApi`), `contentHtml()` folgt `isMarkdown()`.
- Statisches `with-schema="false"` wird nicht technisch umgewandelt (nur dokumentiert).

## Akzeptanzkriterien
- **AK1 — Rechtstext-HTML an einer Stelle:** Gegeben ein `Document` — Dann liefert `Document::contentHtml()` bei Markdown die Ausgabe von `MarkdownRenderer::render($content)` und bei HTML den Inhalt unverändert; `components/document.blade.php` und `pages/document.blade.php` geben den Inhalt nur noch über `contentHtml()` aus (keine eigene Unterscheidung Markdown/HTML im Blade). Die gerenderte Ausgabe beider Views ist für Markdown- und HTML-Dokumente gleich wie vorher.
- **AK2 — Paket-Jobs-Seite holt die Stellen einmal:** Gegeben die Paket-Route für Stellen (`consentlaw.routes.enabled`) — Wenn die Seite aufgerufen wird — Dann werden die Stellen je Aufruf genau einmal abgerufen (ein Aufruf von `KomponentenInhalt::jobs` bzw. eine Anfrage an die Jobs-API bei leerem Cache), und bei einer Störung steht die zugehörige Warnung genau einmal im Log. Die Ausgabe der Seite (Stellen, JSON-LD, Leertext „Zurzeit sind keine Stellen ausgeschrieben.“) bleibt gleich.
- **AK3 — `with-schema` dokumentiert:** Gegeben die README — Dann beschreibt sie das Attribut `with-schema` von `<x-consentlaw::jobs>` mit der gebundenen Form `:with-schema="false"` als Weg, das JSON-LD zu unterdrücken, und weist darauf hin, dass die statische Form `with-schema="false"` das JSON-LD **nicht** unterdrückt.

## Offene Punkte
- AK2 nennt als Leertext „Zurzeit sind keine Stellen ausgeschrieben.“; Code (`src/Resources/views/components/jobs.blade.php`) und [jobs/standardtext](jobs/standardtext.md) AK1 nutzen „Zurzeit sind keine offenen Stellen ausgeschrieben.“
