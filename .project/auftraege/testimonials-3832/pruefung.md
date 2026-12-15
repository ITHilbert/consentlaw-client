# Prüfung: testimonials-3832 — 2026-12-15
Branch `task/testimonials-3832` (2 Commits: a4efd4d, 0df229c). Spec `.project/specs/features/testimonials.md`, Vertrag consentLaw `07_API-Definitionen.md` §4a. Sonden in `/tmp/claude-1000/s/372408246349/scratchpad/sonde/SondeTestimonialsTest.php` (außerhalb des Repos, mit der Paketkonfiguration ausgeführt).

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| Regel „API: `GET /api/testimonials/{token}` … Antwort `{ domain_id, testimonials: [...], total, echtheit_hinweis }`“ | bestanden | `TestimonialsEndpoint::abruf()` nutzt `api/testimonials/{token}`; Felder wie in `TestimonialResource` (consentLaw). `datum` liefert consentLaw als `toDateString()` (Y-m-d), passt zum Parser |
| Regel „`firma`, `sterne`, `datum` können `null` sein“ | bestanden | `test_ak7_optionale_felder_null_werden_null`, `test_ak1_ohne_firma_und_datum_…` grün |
| Regel „404 bei ungültigem Token, 429 bei Rate-Limit“ | bestanden | 404 → `nichtVeroeffentlicht` (AK5-Test); 429 läuft im Resolver als Störung → Fallback (bestehender Pfad) |
| Regel „Abruf über den `ContentResolver` wie Jobs: Cache, Fallback, Wartezeit nach Störung, 404 wird gecacht; Typ `testimonials`“ | bestanden | Code: `resolve(typ: 'testimonials')`. Sonde `test_stoerung_mit_fallback_zeigt_stimmen_mit_hinweis` grün: 503 nach abgelaufenem Cache zeigt Stimmen und Hinweis aus dem Fallback |
| Regel „Cache-Key mit Locale und Token-Hash“ | bestanden | Key `testimonials.<locale>.<sha1(token)[0..8]>` wie Jobs. Sonden `test_tokenwechsel_neuer_inhalt` und `test_tokenwechsel_mit_stoerung_kein_alter_inhalt` grün: kein Inhalt der alten Domain, auch nicht bei Störung |
| Regel „`ConsentLaw::testimonials()` liefert `TestimonialsEndpoint` mit `all()`, `echtheitHinweis()`, `abrufen()`, `neuLaden()`, `forget()`“ | bestanden | Alle fünf Methoden vorhanden, Facade-Doku ergänzt; `all()`, `echtheitHinweis()` und `neuLaden()` durch Tests abgedeckt |
| Regel „`consentlaw:load` bleibt unverändert“ | bestanden | Diff enthält keine Änderung unter `src/Console` |
| Regel „Ausgabe: `name`, `firma`, `text` immer maskiert (`{{ }}`), Zeilenumbrüche … als `<br>` nach dem Maskieren“ | bestanden | Blade: `{{ }}` für name und firma, `{!! nl2br(e(text)) !!}`. AK4-Tests grün; Sonde: `" onmouseover=` im Namen kommt maskiert an |
| AK1 „ruft das Paket `…/api/testimonials/{token}` ab und zeigt je Stimme Text, Name“ | bestanden | `test_ak1_komponente_ruft_…` grün (Pfad geprüft) |
| AK1 „– nur wenn gesetzt – Firma, Datum (`d.m.Y`) und Sterne“ | **nicht bestanden** (Randfall) | Gesetzt bzw. `null`: grün. **Ein Datum im falschen Format (z. B. ISO `2026-11-02T10:00:00Z`, `02.11.2026`) wirft `Carbon\Exceptions\InvalidFormatException` → `ViewException`, die Seite antwortet mit 500.** `Testimonial::datum()` erwartet `null` von `createFromFormat`, Carbon 3 wirft aber. Sonde `test_datum_und_attribut_injection` rot, `php -r`-Probe bestätigt es |
| AK1 „ein zweites Rendern ruft die API nicht erneut ab (Cache)“ | bestanden | `test_ak1_zweites_rendern_nutzt_den_cache` grün (1 Aufruf). Bei abgeschaltetem Cache dagegen 2 Aufrufe je Render (Sonde), siehe sollte |
| AK2 „steht der Hinweis maskiert unter den Stimmen“ | bestanden | `test_ak2_hinweis_steht_maskiert_unter_den_stimmen` grün (Maskierung und Reihenfolge per Position) |
| AK2 „Fehlt der Hinweis (leer oder `null`), zeigt die Komponente keine Stimmen (stattdessen Slot bzw. nichts)“ | bestanden | Datenprovider null, leer, nur Leerzeichen und fehlender Schlüssel grün. Fail closed in `KomponentenInhalt::testimonials()` |
| AK2 „und schreibt eine Warnung ins Log“ | bestanden | Test prüft `WARNING` im Log. Meldung ohne Personendaten oder Token |
| AK3 „sterne 1–5 → so viele gefüllte Sterne mit Text-Alternative („4 von 5 Sternen“)“ | bestanden | `test_ak3_sterne_mit_text_alternative` 1–5 grün. `role="img"` mit `aria-label`, ★ mal n und ☆ für den Rest |
| AK3 „bei `null` oder Werten außerhalb 1–5 keine Sterne“ | bestanden | Provider null, 0, 6, -1 grün; `fromApi` filtert auch Strings und Floats |
| AK4 „`<script>` oder HTML in `name`, `firma` oder `text` … als Text“ | bestanden | `test_ak4_html_in_feldern_…` (3 Felder) und `test_ak4_zeilenumbruch_…` grün. `echtheit_hinweis` ebenfalls maskiert (AK2-Test) |
| AK5 „404 … Ausgabe leer bzw. Slot; kein 500“ | bestanden | Provider `404` grün |
| AK5 „leere Liste“ | bestanden | Provider `leer` grün |
| AK5 „es fehlt der Token“ | bestanden | Provider `token` grün (MissingTokenException wird in `KomponentenInhalt` abgefangen) |
| AK6 „weder „verifiziert“/„verified“ noch `AggregateRating` oder `application/ld+json`“ | bestanden | `test_ak6_…` grün, Gegenprobe mit gerenderter Stimme. Blade-Quelltext ohne Schema-Markup |
| AK7 „`all()` liefert `Testimonial`-Objekte (`id`, `name`, `firma`, `text`, `sterne`, `datum` als Datum oder `null`)“ | teilweise | Gültige Werte grün. „Datum oder `null`“ gilt nicht bei ungültigem Datum: Exception statt `null` (gleiche Ursache wie AK1) |
| AK7 „`echtheitHinweis()` den Hinweis“ | bestanden | `test_ak7_echtheit_hinweis_…` grün |
| AK7 „`ConsentLaw::flush()` verwirft den Cache, sodass der nächste Abruf die API erneut fragt“ | bestanden | `test_ak7_flush_…` grün |
| AK7 „der „Neu laden“-Endpunkt nimmt den Typ `testimonials` an“ | bestanden | `test_ak7_neu_laden_…` grün (302, frischer Abruf). Sonde: ungültige Locale `../x` → 422, `testimonialsX` → 404, ohne Schalter → 404 |
| Nicht-Ziele „Schema.org/AggregateRating, Durchschnitt, Slider/JS, Fertig-Seite mit Route, Aufnahme in `consentlaw:load`“ | bestanden | Nichts davon gebaut (Diff gesichtet) |
| README/Changelog | bestanden | README-Abschnitt „Kundenstimmen“, Programmatisch, Neu laden, Changelog 1.6.0, composer-Beschreibung |

## Sicherheit
- XSS: Name, Firma, Text und Hinweis maskiert, `nl2br` erst nach `e()`. `datetime` kommt aus dem geprüften Carbon-Objekt, Sterne sind int 1–5. Sonde Attribut-Injection im Namen: maskiert.
- § 5b Abs. 3 UWG: fail closed. Ohne Hinweis keine Stimmen, auch wenn die Stimmen aus dem Fallback kommen (Hinweis stammt dann aus demselben Fallback-Payload).
- Personendaten Dritter: `Testimonial` übernimmt nur die sechs Vertragsfelder. Gespeichert wird nur im bestehenden Cache und Fallback (wie bei Jobs). Altlast außerhalb der Spec: Nach einem 404 bleibt die Fallback-Datei mit Namen liegen (Sonde `test_404_nach_frueherem_inhalt`) → Task #3835.
- Neu-laden-Controller: Typ per Whitelist, Locale per Regex (422), CSRF und Schalter unverändert.
- Token: im Log nur als Teil des Keys (Hash), nicht im Klartext.
- Robustheit: ungültiges `datum` → 500 (muss, siehe AK1). Weil der Payload gecacht und im Fallback abgelegt wird, bleibt der Fehler bis zum Ablauf der TTL bzw. bis zur nächsten Antwort bestehen.

## Regressionen
- `php vendor/bin/phpunit -c packages/consentlaw-client/phpunit.xml` (gesamte Paket-Suite inkl. `TestimonialsTest`, `TestimonialsKomponenteTest`, NeuLaden-, Flush- und Jobs-Tests): **OK (971 Tests, 4257 Assertions)**.
- Sonden (8): 7 grün, 1 rot (Datumsformat, siehe muss).

## Funde: 1 muss, 3 sollte, 0 kann
- muss: Ein ungültiges `datum` in der API-Antwort führt zu einer unbehandelten `InvalidFormatException` und damit zu 500 auf jeder Seite mit der Komponente; auch `ConsentLaw::testimonials()->all()` wirft. `src/Data/Testimonial.php:70` (`createFromFormat` wirft in Carbon 3, die `null`-Prüfung danach greift nie). Widerspricht AK1/AK7 („nur wenn gesetzt“, „Datum oder `null`“) und dem Muster „kein 500“. Nachweis: Sonde `test_datum_und_attribut_injection`, `php -r` mit `2026-11-02T10:00:00Z` und `02.11.2026`. Es fehlt ein Test mit ungültigem Datumsformat.
- sollte: Bei abgeschaltetem Cache fragen `all()` und `echtheitHinweis()` die API je einmal ab, also 2 Aufrufe je Render (Sonde). Folge: doppelte Last bzw. halber Spielraum bis zum Rate-Limit, und Stimmen und Hinweis können aus verschiedenen Antworten stammen (bleibt fail closed) → #3834.
- sollte: Die Warnung „echtheit_hinweis fehlt“ wird bei jedem Rendern geloggt, ohne Drosselung → #3834.
- sollte: Fallback behält nach 404 alte Personendaten. Altlast im `ContentResolver`, nicht durch diesen Branch entstanden → #3835 (Kategorie B).

## Neue Tasks: #3834 Testimonials – Nacharbeit aus Review testimonials-3832 · #3835 ContentResolver – Fallback-Datei nach 404 behält alten Inhalt (Personendaten)

## Rechtshinweise
- Den Wortlaut des `echtheit_hinweis` (§ 5b Abs. 3 UWG) liefert consentLaw. Hier nicht geprüft, nur dass er erscheint und fail closed greift.

## Fazit: nicht freigegeben

## Nachtrag Moderator (2026-12-15)
- muss „ungültiges Datum → 500“: behoben (Regex + try/catch in `Testimonial::datum()`), Regressionstests `test_ak7_from_api_macht_ungueltiges_datum_zu_null`, `test_ak1_ungueltiges_datum_rendert_die_stimme_ohne_datum`.
- sollte „Doppelabruf ohne Cache“: behoben (`TestimonialsEndpoint::stimmenMitHinweis()`), Regressionstest `test_ak1_ohne_cache_ruft_ein_rendern_die_api_genau_einmal_ab`.
- sollte „Log-Drosselung“ → #3834, „Fallback nach 404“ → #3835.
