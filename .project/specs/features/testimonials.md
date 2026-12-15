<!-- spec-status: ungeprueft -->
# Testimonials (Kundenstimmen)

## Zweck
Websites zeigen die in consentLaw gepflegten Kundenstimmen ihrer Domain (consentLaw #3744) über eine Blade-Komponente an, mit dem Pflichthinweis zur Echtheit (§ 5b Abs. 3 UWG). Task #3832.

## Regeln
- API: `GET /api/testimonials/{token}` (Vertrag: consentLaw `.project/doku/07_API-Definitionen.md` Abschnitt 4a). Antwort `{ domain_id, testimonials: [{ id, name, firma, text, sterne, datum }], total, echtheit_hinweis }`; `firma`, `sterne`, `datum` können `null` sein; 404 bei ungültigem Token, 429 bei Rate-Limit.
- Abruf über den `ContentResolver` wie Jobs: Cache, Fallback, Wartezeit nach Störung, „nicht veröffentlicht“ (404) wird gecacht; Typ für Störungsmeldungen `testimonials`. Cache-Key mit Locale und Token-Hash.
- Programmatisch: `ConsentLaw::testimonials()` liefert einen `TestimonialsEndpoint` mit `all()`, `echtheitHinweis()`, `abrufen()`, `neuLaden()`, `forget()`.
- `ConsentLaw::flush()` verwirft auch den Testimonials-Cache. „Neu laden“-Button (Hilfen-Schalter) kennt den Typ `testimonials`.
- `consentlaw:load` bleibt unverändert (ruft Testimonials nicht ab): Apps ohne Kundenstimmen bekämen sonst eine Warnung „nicht veröffentlicht“.
- Ausgabe: `name`, `firma`, `text` immer maskiert (`{{ }}`), Zeilenumbrüche im Text als `<br>` nach dem Maskieren. Kein „verifiziert“-Etikett, kein `AggregateRating`- oder anderes Schema.org-Markup.

## Akzeptanzkriterien
- **AK1 — Komponente:** Gegeben ein Token und Stimmen in consentLaw, wenn eine View `<x-consentlaw::testimonials />` rendert, dann ruft das Paket `…/api/testimonials/{token}` ab und zeigt je Stimme Text, Name und – nur wenn gesetzt – Firma, Datum (`d.m.Y`) und Sterne; ein zweites Rendern ruft die API nicht erneut ab (Cache).
- **AK2 — Hinweis zur Echtheit:** Gegeben Stimmen und ein `echtheit_hinweis`, wenn die Komponente rendert, dann steht der Hinweis maskiert unter den Stimmen. Fehlt der Hinweis (leer oder `null`), zeigt die Komponente keine Stimmen (stattdessen Slot bzw. nichts) und schreibt eine Warnung ins Log.
- **AK3 — Sterne:** Gegeben eine Stimme mit `sterne` 1–5, dann zeigt die Komponente so viele gefüllte Sterne mit Text-Alternative („4 von 5 Sternen“); bei `null` oder Werten außerhalb 1–5 keine Sterne.
- **AK4 — Maskierung:** Gegeben `<script>` oder HTML in `name`, `firma` oder `text`, wenn die Komponente rendert, dann erscheint es als Text, nicht als HTML.
- **AK5 — Kein Inhalt:** Gegeben consentLaw antwortet mit 404, mit leerer Liste oder es fehlt der Token, wenn die Komponente rendert, dann ist die Ausgabe leer bzw. zeigt den Slot; kein 500.
- **AK6 — Keine Echtheits-Etiketten:** Die Ausgabe enthält weder „verifiziert“/„verified“ noch `AggregateRating` oder `application/ld+json`.
- **AK7 — Programmatisch und Wartung:** `ConsentLaw::testimonials()->all()` liefert `Testimonial`-Objekte (`id`, `name`, `firma`, `text`, `sterne`, `datum` als Datum oder `null`), `echtheitHinweis()` den Hinweis; `ConsentLaw::flush()` verwirft den Cache, sodass der nächste Abruf die API erneut fragt; der „Neu laden“-Endpunkt nimmt den Typ `testimonials` an.

## Nicht-Ziele
- Schema.org/AggregateRating, Durchschnittsbewertung, Slider/JavaScript, Fertig-Seite mit Route, Aufnahme in `consentlaw:load`.

## Offene Punkte
- keine
