# Plan: zeilenumbruch-token

Spec: [zeilenumbruch-token.md](../../specs/features/zeilenumbruch-token.md) · Branch: `feature/zeilenumbruch-token` · Ziel-Release: `1.1.0`

## Hinweise
- AK1: im zentralen `Support\MarkdownRenderer` (CommonMark-Option `renderer.soft_break` = `"<br />\n"`), keine zweite Render-Stelle.
- AK2: Maskierung an einer Stelle (z. B. im `HttpTransport` beim Bau der Meldungs-URL); auch Log-Kontexte im `ContentResolver` prüfen. Tests über einen Log-Fake in `tests/AppTestCase.php`.
- Agent-Hooks greifen in diesem Repo nicht → Moderator prüft „Tests unverändert“ per `git diff`.

## Aufgaben
- [x] T0 TESTS: `test-writer` — AK1, AK2, Rot-Nachweis.
- [x] T1 (AK1, AK2) [pro] Soft-Break im Renderer, Token-Maskierung; README (Format, Sicherheit), Upgrade-Hinweis 1.1.
- [x] NACHWEIS · REVIEW freigegeben (pruefung.md) · Release-Tag `1.1.0`

## Stand
Fertig, Release 1.1.0.

## Restrisiken (aus Review)
- `TokenMaskierung::ausEndpunkt()` nimmt das letzte Pfadsegment als Token — ein künftiger Endpunkt mit Segment nach dem Token hebelt die Maskierung aus; dann Token explizit übergeben.
- Folgezeilen in Listen/Zitaten erhalten ebenfalls `<br />` (gewollt).
