<!-- spec-status: ungeprueft -->
# Widerrufsbelehrung

## Zweck
Kunden-Shops binden die in consentLaw erzeugte Widerrufsbelehrung (consentLaw #3516) wie die übrigen Rechtstexte ein.

## Regeln
- API: `GET /api/widerrufsbelehrung/{token}`, Antwort wie die übrigen Typen (`domain_id`, `content`, `format`, `generated_at`), 404 ohne Online-Version.
- Neuer Dokumenttyp `widerrufsbelehrung` in `ConsentLawClient::DOCUMENT_TYPES`; Cache, Fallback, `consentlaw:load`, `consentlaw:flush` und „Neu laden“ behandeln ihn wie `agb`.
- Nur Deutsch; eine englische Fassung folgt später (kein eigener Sonderweg für `locale`).
- Routen bleiben global AUS; der Pfad-Schlüssel `widerrufsbelehrung` wirkt nur bei `consentlaw.routes.enabled`.

## Akzeptanzkriterien
- **AK1 — Komponente:** Gegeben ein Token und eine Online-Version in consentLaw, wenn eine View `<x-consentlaw::widerrufsbelehrung />` rendert, dann ruft das Paket `…/api/widerrufsbelehrung/{token}` ab und zeigt den Inhalt wie `<x-consentlaw::agb />`.
- **AK2 — Programmatisch:** Gegeben dasselbe, wenn `ConsentLaw::widerrufsbelehrung()->content()` aufgerufen wird, dann liefert es den Inhalt; `ConsentLaw::document('widerrufsbelehrung')` ebenso.
- **AK3 — Optionale Route:** Gegeben `consentlaw.routes.enabled = true` und die Standard-Pfade, wenn `/widerrufsbelehrung` aufgerufen wird, dann zeigt die fertige Seite den Inhalt mit dem Titel „Widerrufsbelehrung“; die Route heißt `consentlaw.widerrufsbelehrung`. Bei ausgeschalteten Routen gibt es keine Route `consentlaw.widerrufsbelehrung`.
- **AK4 — Keine Online-Version:** Gegeben consentLaw antwortet mit 404, wenn die Komponente rendert, dann ist die Ausgabe leer bzw. zeigt den Slot – wie bei `agb` ohne Inhalt; keine Störungsmeldung.

## Nicht-Ziele
- Englische Fassung, Muster-Widerrufsformular.

## Offene Punkte
- keine
