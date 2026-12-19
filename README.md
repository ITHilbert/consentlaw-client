# consentLaw Client

Laravel-Client für die [consentLaw](https://www.consentlaw.eu)-API. Holt Rechtstexte
(Impressum, Datenschutz, AGB, Cookie-Richtlinie, AVV, Widerrufsbelehrung), Stellenangebote und Kundenstimmen in ein
beliebiges Laravel-Projekt – mit Cache und ausfallsicherem Fallback.

## Installation

Störungsmeldungen laufen über das Basis-Package `ithilbert/alerts` (auf Packagist, das Paket
verlangt `^1.0`). Ein eigener `repositories`-Eintrag ist nicht nötig. Installieren:

```bash
composer require ithilbert/consentlaw-client
```

`ithilbert/alerts` kommt dadurch als Abhängigkeit mit. Kanäle und Empfänger der
Störungsmeldungen stellt man in alerts über `ALERTS_*` ein (siehe dessen README).

In der `.env` den Token der Domain eintragen (zu finden in consentLaw unter
**Domain → Integration & Setup**):

```dotenv
CONSENTLAW_URL=https://www.consentlaw.eu
CONSENTLAW_TOKEN=dein-domain-token
```

Optional die Konfiguration veröffentlichen:

```bash
php artisan vendor:publish --tag=consentlaw-config
```

## Nutzung

### Blade-Komponenten (empfohlen)

Die Inhalte landen in **deinem** Layout, unter **deiner** URL:

```blade
{{-- Rechtstexte --}}
<x-consentlaw::impressum />
<x-consentlaw::datenschutz />
<x-consentlaw::agb />
<x-consentlaw::cookie-richtlinie />
<x-consentlaw::avv />
<x-consentlaw::widerrufsbelehrung />  {{-- für Shops; nur Deutsch --}}

{{-- oder generisch --}}
<x-consentlaw::document type="impressum" />

{{-- Stellenangebote (inkl. Schema.org JobPosting für Google for Jobs) --}}
<x-consentlaw::jobs />

{{-- Kundenstimmen (mit Hinweis zur Echtheit, siehe „Kundenstimmen“) --}}
<x-consentlaw::testimonials />
```

Ist kein Inhalt verfügbar, rendert `<x-consentlaw::jobs>` ohne eigenen Slot den Standardtext
`Zurzeit sind keine offenen Stellen ausgeschrieben.` in `<p class="consentlaw-jobs__leer">`
(übersetzbar über `__()`, Attribute der Komponente wie `class` gelten dort). Kein JSON-LD im leeren Fall.

Optional folgt der Satz `Initiativbewerbungen gern an <Adresse>.` (Adresse als `mailto:`-Link). Die
Adresse kommt aus der Konfiguration `consentlaw.jobs.initiativ_email` (Umgebungsvariable
`CONSENTLAW_JOBS_INITIATIV_EMAIL`, Standard `null`) oder aus dem Attribut `initiativ-email`; das
Attribut geht vor. Ohne gültige Adresse entfällt der Satz:

```blade
<x-consentlaw::jobs initiativ-email="jobs@example.de" />
```

Ein nicht leerer Slot ersetzt den Standardtext samt Initiativ-Satz (ein leerer Slot zählt als kein Slot):

```blade
<x-consentlaw::jobs>
    <p>Eigener Hinweis, wenn keine Stellen offen sind.</p>
</x-consentlaw::jobs>
```

Das Attribut `with-schema` von `<x-consentlaw::jobs>` steuert das JSON-LD für Google for Jobs
(Standard: an). Zum Unterdrücken die gebundene Form verwenden:

```blade
<x-consentlaw::jobs :with-schema="false" />
```

Die statische Form `with-schema="false"` unterdrückt das JSON-LD **nicht**: Blade übergibt dann
den String „false“, und der ist wahr – das JSON-LD wird trotzdem ausgegeben.

Andere Sprache:

```blade
<x-consentlaw::impressum locale="en" />
```

### Kundenstimmen

`<x-consentlaw::testimonials />` zeigt die in consentLaw gepflegten Kundenstimmen der Domain
(`GET /api/testimonials/{token}`). Je Stimme erscheinen Text, Name und – nur wenn gesetzt – Firma,
Datum (`d.m.Y`) und Sterne (1–5, mit Text-Alternative „4 von 5 Sternen“). Name, Firma und Text
werden maskiert ausgegeben, Zeilenumbrüche im Text werden zu `<br>`.

```blade
<x-consentlaw::testimonials />
<x-consentlaw::testimonials locale="en" class="meine-stimmen" />

<x-consentlaw::testimonials>
    <p>Noch keine Kundenstimmen.</p>
</x-consentlaw::testimonials>
```

Props: `locale` (Standard `null`), `class` (Standard `consentlaw-testimonials`). Markup:
`<figure class="consentlaw-testimonial">` mit `<blockquote>` und `<figcaption>`, darunter
`<p class="consentlaw-testimonials__hinweis">`.

**Pflichthinweis (§ 5b Abs. 3 UWG):** Unter den Stimmen steht der Hinweis aus consentLaw
(`echtheit_hinweis`), ob und wie die Echtheit der Bewertungen sichergestellt wird. Fehlt er
(leer oder `null`), zeigt die Komponente **keine** Stimmen, sondern den Slot bzw. nichts, und
schreibt die Warnung `[consentlaw] echtheit_hinweis fehlt – Kundenstimmen werden nicht angezeigt.`
ins Log. Kein 404, keine Stimmen oder kein Token → Slot bzw. leere Ausgabe.

Bewusst **ohne** Schema.org-Markup (kein `AggregateRating`, kein JSON-LD) und ohne Etikett wie
„verifiziert“. `consentlaw:load` ruft Kundenstimmen nicht ab (Apps ohne Stimmen bekämen sonst eine
Warnung „nicht veröffentlicht“); `consentlaw:flush` und der Button „Neu laden“ (Typ `testimonials`)
behandeln sie mit.

### Programmatisch

```php
use ITHilbert\ConsentLaw\Facades\ConsentLaw;

ConsentLaw::impressum()->content();          // string (HTML/Markdown-Quelle)
ConsentLaw::impressum()->get();              // ?Document (mit Format, Datum, isStale)
ConsentLaw::datenschutz()->exists();         // bool

ConsentLaw::jobs()->all();                   // Collection<Job>
ConsentLaw::jobs()->current();               // ohne abgelaufene Fristen
ConsentLaw::jobs()->find($id);               // ?Job

ConsentLaw::testimonials()->all();           // Collection<Testimonial> (id, name, firma, text, sterne, datum)
ConsentLaw::testimonials()->echtheitHinweis(); // ?string – Pflichthinweis zur Echtheit

ConsentLaw::widerrufsbelehrung()->content(); // Widerrufsbelehrung (nur Deutsch)
ConsentLaw::locale('en')->agb()->content();  // andere Sprache
ConsentLaw::isConfigured();                  // Token gesetzt?
```

Eigenes Markup für Jobs: siehe Abschnitt „Eigenes Markup“ weiter unten.

### Fertige Seiten (optional)

Standardmäßig registriert das Package **keine** Routen, um nicht mit bestehenden
Seiten zu kollidieren. Wer schnell starten will:

```dotenv
CONSENTLAW_ROUTES_ENABLED=true
```

Danach sind `/impressum`, `/datenschutz`, `/agb`, `/cookie-richtlinie`, `/avv`,
`/widerrufsbelehrung` und `/jobs` erreichbar. Pfade, Middleware, Prefix und Layout sind in
`config/consentlaw.php` frei einstellbar:

```php
'routes' => [
    'enabled' => true,
    'layout'  => 'layouts.app',      // eigenes Layout einhängen
    'paths'   => ['impressum' => 'legal-notice'],
],
```

### Consent-Banner (optional)

Der Consent-Banner von consentLaw ist eine Zeile im Layout, im `<head>`:

```blade
<head>
    {{-- ... --}}
    <x-consentlaw::banner />
</head>
```

Die Komponente lädt `banner.js` von consentLaw (`{CONSENTLAW_URL}/banner.js?token=…`, mit
`defer`) und verwendet dafür den vorhandenen `CONSENTLAW_TOKEN`. Ohne Token bleibt die
Ausgabe leer; es findet auch keine API-Abfrage statt.

Eine Schaltfläche (`<button type="button">`, kein Link), die den Banner erneut öffnet, z. B. im Footer:

```blade
<footer>
    <x-consentlaw::cookie-einstellungen class="text-light" />

    {{-- mit eigenem Text --}}
    <x-consentlaw::cookie-einstellungen class="text-light">
        Cookie-Einstellungen ändern
    </x-consentlaw::cookie-einstellungen>
</footer>
```

Ist der Banner nicht aktiv, bleibt die Ausgabe der Schaltfläche ebenfalls leer. Die Schaltfläche trägt das Attribut `data-consentlaw-cookie-einstellungen`, über das `banner.js` beim Klick den Banner öffnet; sie kommt ohne Inline-JavaScript (`onclick`) aus und wirkt darum auch bei einer Content-Security-Policy ohne `'unsafe-inline'` in `script-src`. Erlaubt die CSP unter `style-src` kein `'unsafe-inline'`, blockiert der Browser den mitgelieferten Inline-Stil: Die Schaltfläche funktioniert weiter, sieht aber wie ein normaler Button aus – dann eine eigene Klasse des Hosts setzen. Die Attribute `onclick` und `href` werden an der Schaltfläche nicht übernommen, auch nicht in anderer Schreibweise wie `onClick` (sie ist kein Link); alle anderen Attribute wie `class` landen am `<button>`. Die Komponente bringt einen Stil mit, der die Schaltfläche wie einen Text-Link darstellt (einmal je Seite); Klassen des Hosts gehen vor und können ihn überschreiben.

Mit dem Schalter `CONSENTLAW_BANNER_ENABLED` schaltet man beide Komponenten ab, z. B.
solange noch ein anderes Consent-Tool läuft. Der Standard ist eingeschaltet; der Wert
steht in der Konfiguration unter `consentlaw.banner.enabled`.
Aus schalten `false`, `0`, `off`, `no` und ein leerer Wert (Groß-/Kleinschreibung egal), an
schalten `true`, `1`, `on`, `yes`. Ein anderer Wert (z. B. `aus`) lässt den Banner eingeschaltet.
Ein `CONSENTLAW_TOKEN` nur aus Leerzeichen gilt als nicht gesetzt; Leerzeichen am Anfang
oder Ende werden entfernt.

```dotenv
CONSENTLAW_BANNER_ENABLED=false
```

**Hinweis:** Die Schaltfläche nutzt einen Inline-Klick-Handler. Bei einer Content-Security-Policy
ohne `unsafe-inline` wirkt er nicht.

#### Abstand des schwebenden Knopfs „Cookie-Einstellungen“

`banner.js` zeigt nach der Entscheidung einen schwebenden Knopf (`#cs-open-settings`), der den
Banner erneut öffnet. Seinen Abstand zum Fensterrand liest `banner.js` aus zwei CSS-Variablen, die
du am Host `consentlaw-banner` setzt:

| Variable | Bedeutung | Standard |
|---|---|---|
| `--cl-button-unten` | Abstand vom unteren Rand | `16px` |
| `--cl-button-links` | Abstand vom linken Rand | `16px` |

Hat die Seite unten eine feste Leiste, würde der Knopf sie verdecken. Beispiel für Websites mit
`<x-kit::kontakt-leiste />` (laravel-kit, 60 px hoch, nur auf Mobilgeräten sichtbar): Der Knopf
rückt darüber, inklusive Sicherheitsabstand für Geräte mit Home-Indikator.

```css
@media (max-width: 767px) {
    consentlaw-banner {
        --cl-button-unten: calc(76px + env(safe-area-inset-bottom));
    }
}
```

76 px sind die Höhe der Leiste (60 px) plus der Standardabstand (16 px). Bei einer anderen Leistenhöhe
den Wert anpassen. Die Variablen wirken erst mit einem `banner.js`-Stand von consentLaw, der sie liest
(consentLaw #2112, ab dem nächsten consentLaw-Release); vorher bleibt der Standard.

## Caching & Ausfallsicherheit

Ein Impressum darf nie von der Seite verschwinden, nur weil ein API-Aufruf
fehlschlägt. Der Ablauf jedes Abrufs:

| Schritt | Verhalten |
|---|---|
| 1. Cache frisch (TTL, Standard 1 h) | direkt ausliefern, **kein** HTTP-Request |
| 2. Wartezeit nach Störung aktiv | **kein** HTTP-Request, direkt Schritt 4 |
| 3. Cache alt/leer | API abrufen → Cache **und** Fallback-Datei aktualisieren |
| 4. API gestört (Timeout, DNS, 5xx, 429, 401, 403 …) | Wartezeit setzen, letzten Stand aus der Fallback-Datei ausliefern (`isStale = true`) |
| 5. Server antwortet mit **404** | `null` – der Token ist ungültig oder der Inhalt ist nicht veröffentlicht. Die Fallback-Datei dieses Inhalts wird gelöscht (auch bei abgeschaltetem Fallback), eine spätere Störung liefert dafür nichts mehr aus dem Fallback. Der Vermerk wird für die Cache-TTL gecacht (kein erneuter HTTP-Aufruf), 404 wird nicht wiederholt |
| 6. Kein Fallback vorhanden | `null`, die Komponente rendert den Slot |

Der Unterschied zwischen 4 und 5 ist beabsichtigt: Bei einer **Störung** ist ein
alter Inhalt besser als keiner. Nur eine **404** ist eine klare Aussage des Servers
(„nicht veröffentlicht“) – dann wäre es falsch, weiter alte Inhalte zu zeigen. Jeder
andere Fehlerstatus (z. B. 429 durch das Rate-Limit von consentLaw) gilt als Störung.

Nach einem Token-Wechsel löscht der nächste tatsächliche Abruf (Erfolg oder 404)
die Fallback-Dateien früherer Tokens desselben Inhalts (gleicher Typ, gleiche
Sprache) – auch bei abgeschaltetem Fallback; bei einer Störung wird nichts gelöscht.

### „Nicht veröffentlicht“ wird gecacht

Ein 404 wird für die Dauer von `CONSENTLAW_CACHE_TTL` vermerkt: Ein Kunde ohne AGB löst
nicht bei jedem Seitenaufruf einen HTTP-Aufruf aus. Ein 404 wird außerdem nicht
wiederholt (`http.retries` gilt nur für Störungen: Verbindungsfehler, 5xx, andere
Fehlerstatus). Bei `cache.enabled=false` oder TTL `0` wird nicht gecacht.
`forget()`, `refresh()`, `consentlaw:load` und `consentlaw:flush` verwerfen den Vermerk.

### Wartezeit nach einer Störung

Nach einer Störung wird die API für `CONSENTLAW_FALLBACK_RETRY_AFTER` Sekunden
(Standard `300`) **nicht erneut gefragt**, sondern direkt der Fallback ausgeliefert –
auch wenn keiner existiert (dann direkt nichts). Ohne diese Wartezeit würde nach jeder
abgelaufenen Cache-TTL jeder Seitenaufruf erneut auf den API-Timeout warten, und die
Homepage wäre bei einem Ausfall von consentLaw langsam. Nach Ablauf wird die API wieder
gefragt. Die Wartezeit gilt je Inhalt, liegt im Cache-Store und ist von
`CONSENTLAW_CACHE_TTL`/`cache.enabled` unabhängig; `0` schaltet sie ab.
`consentlaw:load` und `consentlaw:flush` heben sie auf.

Fallback-Dateien liegen auf der konfigurierten Disk unter `consentlaw/` (beim
Standard-Disk `local` ist das `storage/app/private/consentlaw/`) und enthalten den
Token-Hash im Namen – nach einem Token-Wechsel werden keine fremden Inhalte
wiederverwendet.

### Nach dem Deploy neu laden

Der `storage/`-Ordner ist üblicherweise nicht im Git. Damit direkt nach einem Deploy ein
Fallback-Stand bereitliegt:

```bash
php artisan consentlaw:load
php artisan consentlaw:flush   # Cache + Fallback verwerfen
```

`consentlaw:load` meldet einen nicht veröffentlichten Typ (404, z. B. ein Kunde ohne
AGB) nur als Hinweis und endet mit Exit-Code 0. Exit-Code 1 gibt es nur ohne Token oder
wenn ein Typ wegen einer **Störung** weder von der API noch aus dem Fallback geliefert
werden konnte – so scheitern Deploy-Skripte nur bei echten Problemen.

Antworten **alle** Typen (5 Dokumente und Jobs) mit 404, ist fast sicher der Token
ungültig: Dann endet der Befehl mit Exit-Code 1 und dem Hinweis, den Token zu prüfen.

## Störungsmeldung über alerts

Fehlende oder veraltete Rechtstexte sind abmahnfähig – ein Log liest niemand. Das Package
meldet deshalb drei Störungsfälle als **Event** (Namespace `ITHilbert\ConsentLaw\Events`):

| Event | Wann | Properties |
|---|---|---|
| `RechtstextNichtLieferbar` | API gestört (kein 404) und kein Fallback vorhanden bzw. Fallback abgeschaltet – der Inhalt fehlt auf der Seite | `typ`, `locale`, `fehler` |
| `NotstandVeraltet` | API gestört, ausgeliefert wird ein Fallback, der älter ist als `CONSENTLAW_FALLBACK_WARN_AFTER` (Standard 7 Tage). Der Inhalt bleibt sichtbar | `typ`, `locale`, `alterInSekunden`, `fehler` |
| `TokenVermutlichUngueltig` | `consentlaw:load`: **alle** Typen antworten mit 404 (Exit-Code und Ausgabe wie bisher) | – |

`RechtstextNichtLieferbar` und `NotstandVeraltet` entstehen beim Seitenaufruf, beim
„Neu laden“-Button und bei `consentlaw:load` – aber nur, wenn wirklich abgerufen wurde:
Während der Wartezeit nach einer Störung (`CONSENTLAW_FALLBACK_RETRY_AFTER`) wird nicht
abgerufen und deshalb auch nichts gemeldet. Ein einzelnes 404 („nicht veröffentlicht“,
z. B. ein Kunde ohne AGB) ist keine Störung. `fehler` enthält den Token nur maskiert.

Die Meldung übernimmt das Basis-Package `ithilbert/alerts`. Der Listener `MeldeStoerungAnAlerts`
ruft dafür den Port `AlertReporter` auf, genau einmal je Event. Der Listener ist immer aktiv.
Eine eigene Mail-Konfiguration gibt es im Package nicht mehr.

| Event | Schlüssel in alerts | Titel der Meldung |
|---|---|---|
| `RechtstextNichtLieferbar` | `consentlaw.nicht-lieferbar` | Rechtstext nicht lieferbar |
| `NotstandVeraltet` | `consentlaw.notstand-veraltet` | Veralteter Notstand |
| `TokenVermutlichUngueltig` | `consentlaw.token-vermutlich-ungueltig` | Token vermutlich ungültig |

- **Schlüssel:** Je Fall ein fester Schlüssel, unabhängig vom Typ. Die Drosselung von alerts
  gilt deshalb pro Fall. Weitere Typen mit demselben Fall erzeugen keine eigene Meldung,
  sondern zählen in der Sammelmeldung.
- **Inhalt:** Website (`APP_URL`), Typ und, falls gesetzt, Sprache. Bei `NotstandVeraltet`
  das Alter in Tagen (ab einem Tag; darunter in Stunden). Dazu kommen „Was ist passiert“
  und „Was ist zu tun“. Der Fehlertext (Token maskiert) steht bei `RechtstextNichtLieferbar`
  und `NotstandVeraltet`. `TokenVermutlichUngueltig` hat weder Typ, Sprache noch Fehlertext.
- **Freigabe:** `php artisan alerts:reset consentlaw.nicht-lieferbar` hebt die Sperre dieses
  Falls auf. Das nächste Auftreten wird sofort gemeldet. `php artisan alerts:reset --all`
  hebt alle Sperren auf, auch die anderer Packages.
- **Kanäle, Empfänger, Drosselung:** Stellt man in alerts über `ALERTS_*` ein, z. B.
  `ALERTS_MAIL_TO`, `ALERTS_MAILER`, `ALERTS_CHANNELS` und `ALERTS_SPERRE_STUNDEN`. Die
  vollständige Liste steht in der README von `ithilbert/alerts`.
- **Fallstrick:** Ein Kanal ohne vollständige Konfiguration wird von alerts still übersprungen.
  Ohne `ALERTS_MAIL_TO` geht also keine Mail raus, und es erscheint keine Fehlermeldung.
- **Fehlschlag:** Wirft der Port eine Exception, wird das als Warnung geloggt
  (`[consentlaw] Störungsmeldung an alerts fehlgeschlagen.`, Token maskiert). Seitenaufruf,
  Fallback und Exit-Code von `consentlaw:load` bleiben unverändert.
- **Abschalten:** Meldungen lassen sich in alerts abschalten, z. B. mit `ALERTS_ENABLED=false`.
  Das wirkt auf alle Meldungen des Hosts. Die Events werden dabei weiter ausgelöst.

Die Events bleiben unverändert und lassen sich zusätzlich abonnieren:

```php
Event::listen(\ITHilbert\ConsentLaw\Events\RechtstextNichtLieferbar::class, function ($event) {
    // $event->typ, $event->locale, $event->fehler
});
```

## Verwaltung (optional, lesen und online stellen)

Für eigene Apps eines consentLaw-Kontos (z. B. eine Kanzlei-Übersicht): alle Domains des Kontos
und je Domain alle Rechtstexte mit Versionen und Status (`online`, `entwurf`, `backup`); dazu
kann die App eine Entwurfsversion **online stellen** (ab 1.11.0). Speichern, Versionen anlegen und
Backups wiederherstellen gibt es nicht.

Ohne `CONSENTLAW_VERWALTUNG_TOKEN` ist der Teil aus: keine Route, kein Abruf. Bestehende Apps
merken nichts davon.

### Einrichtung

1. Token in consentLaw erzeugen (nur auf dem consentLaw-Server, Shell):
   ```bash
   php artisan consentlaw:verwaltung-token <e-mail-des-kontos> --name=meine-app
   ```
   Der Token trägt die Fähigkeit `verwaltung:lesen` und wird genau einmal angezeigt. Für
   `onlineStellen()` braucht er zusätzlich die Fähigkeit `rechtstexte:veroeffentlichen`
   (in consentLaw beim Erzeugen des Tokens vergeben).
2. In die `.env` der App (nie committen):
   ```dotenv
   CONSENTLAW_VERWALTUNG_TOKEN=<id>|<zeichen>
   # optional, ohne Wert gilt CONSENTLAW_URL
   CONSENTLAW_VERWALTUNG_URL=https://www.consentlaw.eu
   ```
   Der Verwaltungs-Token ist **getrennt** vom Domain-Token `CONSENTLAW_TOKEN`: Keiner der beiden
   wird für den anderen Zweck gesendet. Der Verwaltungs-Token steht nur im Header
   `Authorization: Bearer …`, nie in URL, Log oder Fehlermeldung.

### Nutzung

```php
use ITHilbert\ConsentLaw\Verwaltung\Verwaltung;

$verwaltung = app(Verwaltung::class);

foreach ($verwaltung->domains() as $domain) {          // list<VerwaltungDomain>
    // $domain->id, ->domain, ->name (?), ->rechtsrahmen (?)
}

$texte = $verwaltung->rechtstexte(12);                   // ['impressum' => list<RechtstextVersion>, …]
foreach ($texte['impressum'] as $v) {
    // $v->versionId, ->typ, ->status (RechtstextStatus::Online|Entwurf|Backup), ->versionsbezeichnung (?)
    // $v->erstelltAm, ->geaendertAm, ->onlineSeit (?CarbonImmutable)
}

$inhalt = $verwaltung->version(12, 'impressum', $v->versionId); // RechtstextVersionInhalt, ->inhalt = HTML
```

#### Online stellen

```php
// erst nach Bestätigung durch einen Menschen aufrufen
$ergebnis = $verwaltung->onlineStellen(12, 'impressum', $v->versionId); // OnlineGestellteVersion

$ergebnis->version;               // RechtstextVersion, ->status = RechtstextStatus::Online, ->onlineSeit gesetzt
if ($ergebnis->erbtGlobaleFassung()) {
    $ergebnis->hinweis;           // Domain erbt für den Typ die globale Fassung: Version wird noch nicht ausgeliefert
}
```

`POST …/domains/{domain}/rechtstexte/{typ}/{version}/online` (Fähigkeit `rechtstexte:veroeffentlichen`).
Nur eine Version im Status `entwurf` lässt sich online stellen; die bisherige Online-Version und
die übrigen Entwürfe desselben Typs werden `backup`. Das Paket stellt nie selbst etwas online, die
Bestätigung liegt bei der App. Der POST wird **genau einmal** gesendet, auch bei
`consentlaw.http.retries > 0`, 5xx oder Verbindungsfehler – im Zweifel mit `rechtstexte()` den
Stand prüfen statt erneut senden.

Es gibt **keinen Cache und keinen Fallback**: Jeder Aufruf fragt consentLaw, damit die Verwaltung
den aktuellen Stand zeigt. Die Datumsfelder (`erstelltAm`, `geaendertAm`, `onlineSeit`) liefert
consentLaw ab dem Stand von consentLaw #4295; bei älteren Ständen und bei Versionen, die nie online
waren, sind sie `null`. Den HTML-Inhalt nur in einer vertrauenswürdigen Umgebung (eigene
Verwaltungsoberfläche) ausgeben.

### Fehler

| Fall | Exception |
|---|---|
| kein Verwaltungs-Token | `MissingTokenException` (keine Anfrage) |
| 401 / 403 (Token ungültig, ohne `verwaltung:lesen` bzw. `rechtstexte:veroeffentlichen`, fremde Domain, Konto gesperrt) | `VerwaltungZugriffVerweigertException` (`->status`) |
| 409 bei `onlineStellen()` (Version nicht `entwurf`, Rechtsrahmen nicht abgedeckt) | `VerwaltungKonfliktException` (`->status === 409`, `->grund` aus `message` der API, ohne Token, höchstens 300 Zeichen) |
| 404 (Domain, Typ oder Version unbekannt) | `ConsentLawResponseException` (`->status === 404`) |
| nicht erreichbar, 429, 5xx | `ConsentLawUnavailableException` |
| Antwort ohne erwartete Felder, unbekannter Status, Datumsfeld kein ISO-8601-Datum | `ConsentLawResponseException` |

Alle erben von `ConsentLawException`.

### Tests in der App (Fake)

```php
use Carbon\CarbonImmutable;
use ITHilbert\ConsentLaw\Verwaltung\{FakeVerwaltung, Verwaltung, VerwaltungDomain,
    RechtstextVersion, RechtstextVersionInhalt, RechtstextStatus};

$this->app->instance(Verwaltung::class, new FakeVerwaltung(
    domains: [new VerwaltungDomain(id: 12, domain: 'https://kanzlei.test', name: null, rechtsrahmen: 'DE')],
    rechtstexte: [12 => ['impressum' => [
        new RechtstextVersion(versionId: 'v1', typ: 'impressum', status: RechtstextStatus::Online, versionsbezeichnung: 'Version 1',
            erstelltAm: CarbonImmutable::parse('2026-12-01 09:00'), onlineSeit: CarbonImmutable::parse('2026-12-02 08:00')),
    ]]],
    inhalte: [12 => [
        new RechtstextVersionInhalt(versionId: 'v1', typ: 'impressum', status: RechtstextStatus::Online,
            versionsbezeichnung: 'Version 1', inhalt: '<h1>Impressum</h1>'),
    ]],
));
```

Das Fake stellt keine HTTP-Anfrage; unbekannte Domain oder Version → `ConsentLawResponseException` mit Status 404.

`onlineStellen()` verhält sich im Fake wie consentLaw: Entwurf → `online` (`onlineSeit` = jetzt), die
übrigen Versionen desselben Typs → `backup` (sichtbar in `rechtstexte()` und `version()`); Version
nicht `entwurf` → `VerwaltungKonfliktException` ohne Änderung. `onlineGestellt()` liefert die
erfolgreichen Aufrufe als Liste `['domainId', 'typ', 'versionId']`. Mit
`globaleFassung: [12 => ['impressum']]` liefert das Ergebnis einen `hinweis`.

```php
$fake = new FakeVerwaltung(rechtstexte: [...], inhalte: [...], globaleFassung: [12 => ['impressum']]);
$this->app->instance(Verwaltung::class, $fake);
// … App stellt online …
$this->assertSame([['domainId' => 12, 'typ' => 'impressum', 'versionId' => 'v2']], $fake->onlineGestellt());
```

API-Vertrag: consentLaw `.project/doku/07_API-Definitionen.md`, Abschnitt 9 (`/api/v1/verwaltung`).

## Konfiguration

| ENV | Standard | Bedeutung |
|---|---|---|
| `CONSENTLAW_URL` | `https://www.consentlaw.eu` | Basis-URL der Instanz |
| `CONSENTLAW_TOKEN` | – | Domain-Token (**Pflicht**) |
| `CONSENTLAW_CACHE_TTL` | `3600` | Frische in Sekunden, `0` = Cache aus |
| `CONSENTLAW_CACHE_STORE` | Standard-Store | z.B. `redis` |
| `CONSENTLAW_TIMEOUT` | `5` | HTTP-Timeout in Sekunden |
| `CONSENTLAW_FALLBACK_DISK` | `local` | Disk für die Fallback-Dateien |
| `CONSENTLAW_FALLBACK_WARN_AFTER` | `604800` | Log-Warnung und Störungsmeldung `NotstandVeraltet` ab diesem Alter (Sekunden) |
| `CONSENTLAW_FALLBACK_RETRY_AFTER` | `300` | Wartezeit nach einer Störung, in der die API nicht erneut gefragt wird (Sekunden, `0` = aus) |
| `CONSENTLAW_ROUTES_ENABLED` | `false` | Fertige Seiten registrieren |
| `APP_TEST` | `false` | Zentraler Hilfen-Schalter: „Neu laden“-Button (wirkt in jeder Umgebung, auch Production) |
| `CONSENTLAW_LOCALE` | App-Locale | Sprache der Inhalte |
| `CONSENTLAW_BANNER_ENABLED` | `true` | Consent-Banner und Link „Cookie-Einstellungen“ (siehe „Consent-Banner“) |
| `CONSENTLAW_VERWALTUNG_TOKEN` | – | Token der Verwaltung (`verwaltung:lesen`, für `onlineStellen()` zusätzlich `rechtstexte:veroeffentlichen`), ohne Wert ist die Verwaltung aus (siehe „Verwaltung“) |
| `CONSENTLAW_VERWALTUNG_URL` | `CONSENTLAW_URL` | Basis-URL für die Verwaltung |

Kanäle, Empfänger und Drosselung der Störungsmeldungen stehen in den `ALERTS_*`-Variablen
von `ithilbert/alerts`.

## Neu laden per Button

Wer Texte in consentLaw ändert, kann sie auf einer Homepage sofort neu laden – ohne SSH und
ohne auf den stündlichen Abruf zu warten. Der Schalter ist der zentrale Hilfen-Schalter
`APP_TEST` in der `.env`; er wirkt in **jeder** Umgebung, auch auf Production:

```dotenv
APP_TEST=true
```

Ablauf: `APP_TEST=true` setzen → Texte neu laden → `APP_TEST=false` zurücksetzen. Ist die
Config gecacht, nach jeder Änderung `php artisan config:clear` ausführen (bzw. danach neu
`config:cache`).

Mit gesetztem Schalter erscheint **über** jeder Dokument-Komponente (`<x-consentlaw::impressum />`,
`<x-consentlaw::document />` …), über `<x-consentlaw::jobs />` und `<x-consentlaw::testimonials />` ein Button „Neu laden“
(auch, wenn gerade kein Inhalt oder ein Slot-Fallback angezeigt wird). Ein Klick holt genau
diesen Typ frisch von consentLaw (Cache und Wartezeit nach einer Störung werden umgangen,
Fallback-Datei wird aktualisiert) und leitet auf die vorherige Seite zurück. Eine Störung
führt nicht zu einer Fehlerseite; die Seite zeigt dann den bisherigen Stand.

- **Standard aus:** Die Route (`POST consentlaw/neu-laden/{typ}`, Name `consentlaw.neu-laden`)
  und das Limit sind immer registriert; ohne den Schalter antwortet die Aktion mit 404, ohne
  die API aufzurufen, und es erscheint kein Button.
- **Rückleitung:** Der Button sendet die aktuelle Adresse (Pfad und Query) im versteckten Feld
  `zurueck` mit; die Rückleitung funktioniert damit auch mit `Referrer-Policy: no-referrer`.
  Akzeptiert wird nur ein lokaler Pfad; ein ungültiger Wert verhindert das Neu laden nicht,
  die Rückleitung nutzt dann den Referer des eigenen Hosts bzw. die Startseite.
- **Alternative ohne Button:** `php artisan consentlaw:load`.
- **CSRF-Hinweis:** Homepages, deren `web`-Gruppe weder `StartSession` noch `VerifyCsrfToken`
  enthält, haben für diese Route keinen CSRF-Schutz. Solange `APP_TEST` an ist, kann dann eine
  fremde Seite das Neu laden auslösen (begrenzt auf 6 Anfragen pro Minute und IP). Den Schalter
  deshalb nur kurz eingeschaltet lassen.
- **Limit:** höchstens 6 Anfragen pro Minute und IP (sonst 429); der Aufruf braucht ein
  gültiges CSRF-Token (Middleware-Gruppe `web`, siehe CSRF-Hinweis). Die Rückleitung geht nur auf die eigene
  Domain. Hinter einem Reverse Proxy ohne konfigurierte Trusted Proxies teilen sich alle
  Besucher eine IP und damit das Limit.
- **Rückmeldung:** Hat die Seite eine Session (Gruppe `web`), zeigt die Komponente nach dem Neu laden
  einmalig eine Meldung (`role="status"`, Klassen `consentlaw-refresh-meldung` und `--ok` bzw. `--fehler`):
  Erfolg mit Stand, Störung mit gespeichertem Stand, Störung ohne Stand, „nicht veröffentlicht oder Token
  ungültig“ oder „kein Token konfiguriert“. Die Meldung erscheint nur bei der Komponente (Typ und Sprache),
  deren Button ausgelöst wurde, und enthält nie Token, URLs oder Exception-Texte. Ohne Session funktioniert
  das Neu laden wie bisher, nur ohne Meldung.
- **Ohne Token:** Fehlt `CONSENTLAW_TOKEN`, rendern die Komponenten (`document`, `impressum` …, `jobs`)
  ohne API-Aufruf wie bei „kein Inhalt verfügbar“ (leer bzw. Slot) und schreiben eine Warnung ins Log;
  die Seite antwortet mit 200. Die PHP-API (`ConsentLaw::document()`, `jobs()`) wirft weiterhin
  `MissingTokenException`. Die optionalen Package-Seiten verhalten sich ebenso: Dokument-Seite 404
  (wie fehlender Inhalt), Jobs-Seite 200 mit dem Standardtext „keine offenen Stellen“.
- **Darstellung:** dezentes Entwicklungswerkzeug (kleiner Button mit gestricheltem Rand); das
  Partial bringt einen eigenen `<style>`-Block mit niedriger Spezifität mit, das Formular trägt
  die Klasse `consentlaw-refresh` und lässt sich im Seiten-CSS überschreiben. Eigenes Markup
  über die veröffentlichten Views (`partials/neu-laden.blade.php`).
- **Sprache:** Hat die Komponente ein `locale`-Attribut (`<x-consentlaw::impressum locale="en" />`),
  sendet der Button diese Sprache mit (verstecktes Feld `locale`; erlaubt sind Angaben wie
  `de`, `en`, `en_GB`, `pt-BR` – andere Schreibweisen wie `DE` führen beim Klick zu 422) und lädt genau diese
  Sprachvariante neu. Ohne `locale`-Attribut wird die konfigurierte Standardsprache
  (`CONSENTLAW_LOCALE`) neu geladen. Eine ungültige Sprachangabe (erlaubt: `de`, `en`,
  `de_DE`, `pt-BR` …) wird mit 422 abgewiesen, ohne dass die API aufgerufen wird.
- **Freigabe auch in der Aktion:** Die Aktion prüft die Freigabe (Schalter `APP_TEST` an) bei jedem Aufruf erneut und antwortet sonst mit 404 ohne API-Aufruf – auch
  wenn die Route z. B. aus einem Route-Cache stammt.
- **Bekannte Grenze:** Ist der Fallback per `.env` abgeschaltet und das Neu-Laden scheitert,
  kann die Seite bis zum nächsten erfolgreichen Abruf ohne Inhalt sein (Standard: Fallback an).

## Eigenes Markup

Wer Stellenangebote im eigenen Layout ausgibt (z. B. als Aufklapp-Menü) und nicht
`<x-consentlaw::jobs />` nutzt, setzt drei Bausteine zusammen:

```blade
@php
    // Daten: wirft ohne CONSENTLAW_TOKEN nicht (leere Liste + Warnung im Log)
    $jobs = app(\ITHilbert\ConsentLaw\Support\KomponentenInhalt::class)->jobs(null, false);
@endphp

{{-- "Neu laden"-Button (erscheint nur bei APP_TEST=true) --}}
@include('consentlaw::components.partials.neu-laden', ['typ' => 'jobs', 'locale' => null])

@foreach($jobs as $job)
    <details>
        <summary>{{ $job->title }}</summary>
        {!! $job->descriptionHtml() !!}
    </details>
@endforeach

{{-- JSON-LD für Google for Jobs (je Stelle ein <script>, sonst keine Ausgabe) --}}
<x-consentlaw::jobs-schema :jobs="$jobs" />
```

- **Daten:** `KomponentenInhalt::jobs()` statt `ConsentLaw::jobs()`: Letzteres wirft ohne Token eine
  `MissingTokenException`.
- **Beschreibung:** `$job->descriptionHtml()` liefert ausgabefertiges HTML (Markdown gerendert, HTML unverändert) – keine eigene Fallunterscheidung nötig.
- **JSON-LD:** `<x-consentlaw::jobs-schema>` baut das Schema.org-`JobPosting`; `<x-consentlaw::jobs />` nutzt dieselbe Komponente.

### Felder je Stelle für Google for Jobs

Zusätzlich zu den bisherigen Feldern liefert die API je Stelle (alle optional, fehlende oder
falsch typisierte Werte ergeben die Standardwerte):

| API-Feld | `Job`-Eigenschaft | Standard | JSON-LD |
|---|---|---|---|
| `hiring_organization` (`name`, `url`, `logo`) | `hiringOrganization` (`?HiringOrganization`) | `null` | `hiringOrganization` (`sameAs`/`logo` nur bei absoluter http(s)-URL) |
| `remote` (bool) | `remote` | `false` | `jobLocationType: TELECOMMUTE` |
| `applicant_countries` (ISO-3166-1 alpha-2) | `applicantCountries` | `[]` | `applicantLocationRequirements` |
| `work_location` (`remote` \| `vor_ort`) | `workLocation` (`?string`) | `null` | `remote` → `jobLocationType: TELECOMMUTE` und kein `jobLocation`; `vor_ort` → weder `jobLocationType` noch `applicantLocationRequirements`; ohne Angabe gilt `remote` |
| `address` (`street_address`, `postal_code`, `address_locality`, `address_country`) | `address` (`?JobAddress`) | `null` | `jobLocation` (Place + PostalAddress, leere Teile entfallen; ohne `address` der Freitext `location`) |
| `base_salary` (`currency`, `unit`, `value` oder `min_value`/`max_value`) | `baseSalary` (`?BaseSalary`) | `null` | `baseSalary` (MonetaryAmount mit QuantitativeValue; Einheit `HOUR`, `DAY`, `WEEK`, `MONTH` oder `YEAR`) |

Ein Arbeitgeber ohne Namen gilt als fehlend; Ländercodes werden großgeschrieben, ungültige und doppelte entfallen. Ein ungültiges Gehalt (unbekannte Einheit, Währung kein 3-Buchstaben-Code, kein oder negativer Betrag) und eine unbrauchbare Adresse gelten als fehlend. Das Beispiel oben gibt Remote- und Vor-Ort-Stellen ohne weitere Logik korrekt aus: `<x-consentlaw::jobs-schema>` übernimmt Ort, Remote-Angaben und Gehalt.

## Format der Inhalte

consentLaw liefert Inhalte je Endpunkt als Markdown oder HTML. Das `format`-Feld der
API-Antwort (`markdown` bzw. `html`) gilt immer. Schickt die API kein `format` mit,
gilt `markdown` – es gibt **keine Erkennung am Inhalt** mehr. So läuft auch ein
HTML-artiger Inhalt ohne Formatangabe durch den Markdown-Filter (siehe unten) und nie
ungefiltert auf die Seite.

**Allowlist:** Nur ein Format, das exakt `html` lautet, wird ungefiltert ausgegeben.
Jeder andere Wert (leer, `HTML`, `Html`, `text`, unbekannt, falscher Datentyp) gilt als
Markdown und läuft durch den Filter. Das gilt für Dokumente (`format`) ebenso wie für
Job-Beschreibungen (`description_format`). Die Normalisierung passiert an einer Stelle
(`ITHilbert\ConsentLaw\Data\Inhaltsformat::ausApi()`); die Properties `format` und
`descriptionFormat` liefern danach immer `markdown` oder `html`.

**Zeilenumbrüche:** consentLaw pflegt Texte zeilenweise (z. B. Adressblöcke). Deshalb
gilt bei Markdown ein einfacher Zeilenumbruch (`\n` oder `\r\n`) als Zeilenumbruch und
wird als `<br />` ausgegeben – nicht als Leerzeichen wie im CommonMark-Standard. Eine
Leerzeile trennt weiterhin Absätze (`<p>`); Listen, Überschriften, Tabellen und
Code-Blöcke bleiben unverändert. Zwei Leerzeichen oder ein Backslash am Zeilenende sowie
ein `<br>` vor dem Zeilenende ergeben ebenfalls genau **ein** `<br />`. Das gilt an allen
Ausgabestellen (Dokumente, Job-Beschreibungen, JSON-LD). Inhalte mit `format: html`
sind nicht betroffen.

## E-Mail-Adressen verschleiern

Optional laufen Rechtstexte durch den E-Mail-Schutz von
`ithilbert/laravel-kit`: E-Mail-Adressen (Klartext und `mailto:`-Links) stehen dann nicht
mehr im Klartext im ausgelieferten HTML, ein Skript im Browser macht daraus klickbare
mailto-Links. Das wirkt in `<x-consentlaw::document>` (und damit in allen Kurzformen wie
`<x-consentlaw::impressum />`) und auf der Paket-Seite der Rechtstexte – nicht in Jobs und Banner.

```dotenv
CONSENTLAW_MAIL_SCHUTZ=true
# sichtbar (Standard) oder link
CONSENTLAW_MAIL_SCHUTZ_MODUS=sichtbar
```

```php
// config/consentlaw.php
'mail_schutz' => [
    'aktiv' => (bool) env('CONSENTLAW_MAIL_SCHUTZ', false),
    'klasse' => 'ITHilbert\\LaravelKit\\Kit\\MailSchutz',
    'modus' => env('CONSENTLAW_MAIL_SCHUTZ_MODUS', 'sichtbar'),
],
```

Modi (zweites Argument an `klasse::html()`):

- **`sichtbar`** (Standard, ab 1.4.0): Die Adresse steht als HTML-Entities im HTML. Der Browser
  zeigt sie auch ohne JavaScript als Text an, das Skript macht nur den mailto-Link daraus.
  Grund: Im Impressum muss die E-Mail-Adresse ohne JavaScript lesbar sein (§ 5 Abs. 1 Nr. 2 DDG);
  ein Kontaktformular ersetzt sie nicht. Das ist nur ein Teilschutz gegen einfache Crawler.
  Braucht laravel-kit ab **1.18** (ältere Versionen ignorieren den Modus und verhalten sich wie `link`).
- **`link`** (wie 1.3.0): Die Adresse steht nur kodiert im HTML und erscheint erst mit JavaScript;
  ohne JavaScript führt der Link auf ein Fallback-Ziel: `LARAVELKIT_MAIL_SCHUTZ_FALLBACK_URL`
  oder die Route `kontakt`, sonst steht ein Hinweis da. Für Rechtstexte nicht empfohlen.

Voraussetzungen:

- `ithilbert/laravel-kit` ab **1.18** ist installiert (`composer require ithilbert/laravel-kit:^1.18`).
  Das Paket ist keine harte Abhängigkeit: Fehlt die Klasse aus `klasse` oder hat sie keine
  statische Methode `html`, bleibt die Ausgabe unverändert, ohne Fehler.
- Im Layout des Projekts steht `<x-kit::mail-schutz-skript />` – ohne das Skript gibt es keinen
  klickbaren Link (im Modus `link` auch keine sichtbare Adresse).

Standard ist aus (`CONSENTLAW_MAIL_SCHUTZ=false`); dann ist die Ausgabe exakt wie bisher.

## Sicherheit der Markdown-Ausgabe

Markdown aus consentLaw wird an **einer** Stelle gerendert
(`ITHilbert\ConsentLaw\Support\MarkdownRenderer::render()`), genutzt von allen
Komponenten, den Fertig-Seiten und dem JSON-LD der Jobs. Der Renderer filtert:

- Rohes HTML (`<script>`, `<iframe>`, `<img onerror=…>`, Event-Handler) wird **entfernt**,
  nicht escaped.
- Unsichere Link-Ziele (`javascript:`, `data:`, `vbscript:`) werden entfernt.
- `<br>`, `<br/>` und `<br />` bleiben als Zeilenumbruch erhalten; einfache Zeilenumbrüche
  werden ebenfalls zu `<br />` (siehe „Format der Inhalte“).
- GitHub-Flavored Markdown (Tabellen, Durchgestrichenes, Autolinks) wird unterstützt.

Wer Markdown in eigenem Markup ausgibt, nutzt denselben Renderer statt `Str::markdown()`.
Inhalte mit `format: html` werden **nicht** durch den Renderer geschickt – consentLaw
filtert HTML beim Speichern.

## Sicherheit des Tokens

Der Domain-Token steht im URL-Pfad der API (`api/impressum/<token>`) und ist ein
Geheimnis. Er erscheint **nie** im Klartext in Exception-Meldungen, Log-Einträgen oder
der Ausgabe von `consentlaw:load`. Die Maskierung passiert an einer Stelle
(`ITHilbert\ConsentLaw\Support\TokenMaskierung`, genutzt vom `HttpTransport` und von der
Störungsmeldung an alerts) und gilt auch für Meldungen fremder Bibliotheken (Guzzle/cURL nennen die vollständige URL):

- URLs erscheinen mit maskiertem Token, z. B. `…/api/impressum/abcd…` – höchstens die
  ersten 4 Zeichen bleiben sichtbar.
- Tokens mit bis zu 4 Zeichen werden vollständig maskiert (`***`).
- Die URL ohne Token bleibt zur Diagnose in der Meldung.

Wer eine Logzeile mit Token aus einer älteren Version findet: Token in consentLaw
rotieren (Aufgabe des Betreibers) und alte Logs bereinigen.

## Anpassbare Views

```bash
php artisan vendor:publish --tag=consentlaw-views
```

Danach liegen die Templates unter `resources/views/vendor/consentlaw/`.

## Eigener Fallback-Speicher

Wer statt Dateien eine Datenbank nutzen will, implementiert
`ITHilbert\ConsentLaw\Contracts\FallbackStore` und bindet ihn im eigenen
ServiceProvider:

```php
$this->app->singleton(FallbackStore::class, DatabaseFallbackStore::class);
```

Optional implementiert der Speicher zusätzlich
`ITHilbert\ConsentLaw\Contracts\PrunableFallbackStore` (`pruneGroup($group, $keepKey)`,
darf nicht werfen) – dann räumt er nach einem Token-Wechsel die Einträge früherer
Tokens auf; ohne das Interface funktioniert er unverändert, es wird nur nicht aufgeräumt.

## Changelog

### 1.11.0 (2026-12-19)

- **Neu:** Verwaltung kann eine Entwurfsversion online stellen: `Verwaltung::onlineStellen()` liefert `OnlineGestellteVersion` (`version`, `hinweis`, `erbtGlobaleFassung()`); 409 → neue `VerwaltungKonfliktException` (`status`, `grund`). Der Token braucht dafür `rechtstexte:veroeffentlichen` (consentLaw #4362). Der POST wird nie wiederholt. `FakeVerwaltung` bildet das Online-Stellen nach (`onlineGestellt()`, Parameter `globaleFassung`). Eigene Implementierungen des Interfaces `Verwaltung` müssen `onlineStellen()` ergänzen (#4363).

### 1.10.0 (2026-12-18)

- **Neu:** Verwaltung liefert je Rechtstext-Version `erstelltAm`, `geaendertAm` und `onlineSeit` (`?CarbonImmutable`) aus `erstellt_am`, `geaendert_am`, `online_seit` (consentLaw #4295); fehlen die Felder (älterer consentLaw-Stand), sind sie `null`. Neue Konstruktor-Parameter am Ende mit Standard `null`, bestehende Aufrufe bleiben gültig (#4296).

### 1.9.1 (2026-12-16)

- **Fix:** Meldung der Verwaltung bei 401/403 nennt alle möglichen Gründe (Konto gesperrt, fremde Domain, Tarif); Wiederholung bei Störungen ist getestet (#3999).

### 1.9.0 (2026-12-16)

- **Neu:** Verwaltung, nur lesend: `Verwaltung::domains()`, `rechtstexte()`, `version()` mit eigenem Token `CONSENTLAW_VERWALTUNG_TOKEN`, dazu `FakeVerwaltung` für Tests; ohne Token aus, für bestehende Apps unverändert (#3967).

### 1.8.1 (2026-12-15)

- **Fix:** Fehler des Fallback-Speichers (Schreiben, Lesen, Löschen, Aufräumen) werden als Warnung geloggt statt still verschluckt (#3845).

### 1.8.0 (2026-12-15)

- **Neu:** Nach einem Token-Wechsel löscht der nächste Abruf (Erfolg oder 404) die Fallback-Dateien früherer Tokens desselben Inhalts; eigene Speicher können es über `PrunableFallbackStore` anbieten (#3839).

### 1.7.1 (2026-12-15)

- **Doku:** `FallbackStore::forget()` legt im PHPDoc fest, dass die Methode nicht wirft (der Resolver ruft sie bei jedem 404). Wer einen eigenen Fallback-Speicher bindet, fängt Speicherfehler dort selbst ab. Regressionstest: 404 löscht die Fallback-Datei auch bei `fallback.enabled=false` (#3838).

### 1.7.0 (2026-12-15)

- **Geändert:** Antwortet consentLaw mit 404, löscht der Resolver die Fallback-Datei dieses Inhalts. Bisher blieb der letzte Stand (bei Kundenstimmen und Jobs auch Personendaten Dritter) bis `consentlaw:flush` gespeichert. Gilt für alle Typen; eine spätere Störung liefert für diesen Inhalt nichts mehr aus dem Fallback (#3835).

### 1.6.0 (2026-12-15)

- **Neu:** Kundenstimmen aus consentLaw: `<x-consentlaw::testimonials />` und `ConsentLaw::testimonials()` (`all()`, `echtheitHinweis()`, `abrufen()`, `neuLaden()`, `forget()`) mit Datenobjekt `Testimonial`. Stimmen erscheinen nur zusammen mit dem Hinweis zur Echtheit (§ 5b Abs. 3 UWG); fehlt er, bleibt die Komponente leer und warnt im Log. Kein Schema.org-Markup. `consentlaw:flush` und „Neu laden“ (Typ `testimonials`) behandeln den Typ mit, `consentlaw:load` bleibt unverändert (#3832).

### 1.5.0 (2026-12-15)

- **Neu:** Rechtstext-Typ `widerrufsbelehrung` für Kunden-Shops: `<x-consentlaw::widerrufsbelehrung />`, `ConsentLaw::widerrufsbelehrung()`, optionale Route `/widerrufsbelehrung` (Schlüssel `widerrufsbelehrung` in `consentlaw.routes.paths`). Nur Deutsch. `consentlaw:load` und `consentlaw:flush` behandeln den Typ mit; ohne Widerrufsbelehrung in consentLaw meldet `consentlaw:load` „nicht veröffentlicht“ als Hinweis (Exit 0). Wer `config/consentlaw.php` veröffentlicht hat und die fertigen Seiten nutzt, ergänzt den Pfad dort selbst (#3690).

### 1.4.4 (2026-12-15)

- **Fix:** `<x-consentlaw::cookie-einstellungen>` lässt `onclick` und `href` auch in anderer Schreibweise (`onClick`, `HREF`) weg; ein vom Host mitgegebenes `data-consentlaw-cookie-einstellungen` steht nicht doppelt am Button. README nennt die CSP-Grenze (`script-src` ja, Inline-Stil braucht `style-src`) (#3638).

### 1.4.3 (2026-12-15)

- **Geändert:** `<x-consentlaw::cookie-einstellungen>` rendert die Schaltfläche ohne `onclick`, nur mit `data-consentlaw-cookie-einstellungen`; `banner.js` von consentLaw öffnet den Banner darüber. Damit wirkt sie auch bei einer CSP ohne `'unsafe-inline'` (#3559).

### 1.4.2 (2026-12-15)

- **Fix:** Ein Adressteil `"0"` (z. B. Postleitzahl oder Hausnummer) bleibt im JSON-LD `JobPosting` (`jobLocation.address`) erhalten; nur leere Teile entfallen (#3598).

### 1.4.1 (2026-12-14)

- **Fix:** `CONSENTLAW_BANNER_ENABLED=off`/`no`/`0` schalten Banner und Schaltfläche jetzt aus (vorher blieben sie an); nicht erkennbare Werte lassen den Banner wie bisher an (#3507).
- **Fix:** Ein `CONSENTLAW_TOKEN` nur aus Leerzeichen gilt als nicht gesetzt; Leerzeichen am Anfang oder Ende werden entfernt (Banner und Rechtstexte).
- **Fix:** `onclick` und `href` an `<x-consentlaw::cookie-einstellungen>` werden nicht mehr doppelt ausgegeben, sondern weggelassen.

### 1.4.0 (2026-12-12)

- **Neu:** `consentlaw.mail_schutz.modus` (`CONSENTLAW_MAIL_SCHUTZ_MODUS`, Standard `sichtbar`) wird an `MailSchutz::html()` gegeben. Mit `sichtbar` (laravel-kit ≥ 1.18) steht die Adresse als HTML-Entities im Rechtstext und ist ohne JavaScript lesbar; das Skript macht nur den Link. **Geändert** für Projekte mit `CONSENTLAW_MAIL_SCHUTZ=true`: kein Link „Kontaktformular“ mehr, die Adresse ist sichtbar. Wer das Verhalten von 1.3.0 will, setzt `CONSENTLAW_MAIL_SCHUTZ_MODUS=link` (#3252).

### 1.3.0 (2026-12-12)

- **Neu:** Option `consentlaw.mail_schutz.aktiv` (`CONSENTLAW_MAIL_SCHUTZ`, Standard aus): Das Dokument-HTML in `<x-consentlaw::document>` (alle Kurzformen) und auf der Paket-Seite läuft durch `ITHilbert\LaravelKit\Kit\MailSchutz::html()` (laravel-kit ≥ 1.17, nur `suggest`). Fehlt die Klasse, bleibt die Ausgabe unverändert. Siehe „E-Mail-Adressen verschleiern“.

### 1.2.2 (2026-11-17)

- **Fix:** Die Schaltfläche von `<x-consentlaw::cookie-einstellungen />` sieht ohne Host-Regel wie ein Text-Link aus; Klassen des Hosts gehen vor.

### 1.2.0 (2026-11-09)

- **Neu:** `<x-consentlaw::jobs />` gibt ohne Stelle und ohne Slot den Standardtext „Zurzeit sind keine offenen Stellen ausgeschrieben.“ aus, optional mit Satz zur Initiativbewerbung (`consentlaw.jobs.initiativ_email` bzw. `CONSENTLAW_JOBS_INITIATIV_EMAIL`, Attribut `initiativ-email`). Ein nicht leerer Slot ersetzt beides. Die Paket-Jobs-Seite zeigt den Standardtext. Wer bisher einen eigenen Slot nutzt, ändert nichts.
- **Sicherheit:** Enthält die Anforderungen von 1.1.1 (`league/commonmark` ab 2.10.2, siehe unten).

### 1.1.0 (2026-11-05)

- **Neu:** `Document::contentHtml()` liefert ausgabefertiges HTML (Markdown gerendert, HTML unverändert); die Komponenten- und Seiten-Views nutzen nur noch diese Methode.
- **Fix:** `<x-consentlaw::cookie-einstellungen />` rendert eine Schaltfläche (`<button type="button">`) statt `<a href="#">`; Text, Slot und Attribute wie `class` bleiben. Wer den Link per CSS gestaltet hat, passt die `class` an (Browser-Standardstil eines `<button>`, z. B. `cursor`).
- **Fix:** Die Paket-Jobs-Seite ruft die Stellen je Aufruf nur einmal ab; eine Störung steht nur einmal im Log.
- `ithilbert/alerts` jetzt `^1.0` statt `dev-main` (1.0.0 verlangte `dev-main`; Projekte konnten alerts dadurch nicht auf `^1.0` stellen). Kein `repositories`-Eintrag für alerts mehr nötig.

### 1.0.0

- **Neu:** Consent-Banner als Komponenten `<x-consentlaw::banner />` (lädt `banner.js` von consentLaw mit dem Token) und `<x-consentlaw::cookie-einstellungen />` (Link, der den Banner erneut öffnet) sowie der Schalter `CONSENTLAW_BANNER_ENABLED` (Config `consentlaw.banner.enabled`, Standard an). Eine veröffentlichte Config muss dafür nicht geändert werden.
- **Neu:** Arbeitsort, Adresse und Gehalt je Stelle: `Job::$workLocation`, `$address` (`JobAddress`), `$baseSalary` (`BaseSalary`); das JSON-LD enthält `jobLocation` als PostalAddress, bei `remote` nur TELECOMMUTE, und `baseSalary`.
- **Neu:** Jobs für Google for Jobs: `Job::$hiringOrganization`, `$remote`, `$applicantCountries` und die Komponente `<x-consentlaw::jobs-schema>` (siehe „Eigenes Markup“). Das JSON-LD wird in PHP gebaut; zuvor zerstörte die `@context`-Blade-Direktive es.
- **Fix:** Die Rückleitung des „Neu laden“-Buttons funktioniert auch ohne Referer (z. B.
  `Referrer-Policy: no-referrer`): Das Formular sendet die aktuelle Adresse im Feld `zurueck`,
  ausgewertet wird nur ein lokaler Pfad.
- **Breaking:** Die ENV-Variable `CONSENTLAW_REFRESH_BUTTON` entfällt. Der „Neu laden“-Button
  folgt dem zentralen Hilfen-Schalter `APP_TEST` (Config `refresh_button`). Der Schalter wirkt
  jetzt auch auf Production; die bisherige Sperre für `production` entfällt. Bei veröffentlichter
  Config `'refresh_button' => env('APP_TEST', false)` übernehmen, in der `.env`
  `CONSENTLAW_REFRESH_BUTTON` durch `APP_TEST` ersetzen.
- Der Button steht jetzt **vor** dem Inhalt bzw. Slot (auch bei Störung ohne Fallback) und bringt
  ein eigenes, überschreibbares Stylesheet (`.consentlaw-refresh`) mit. Bei veröffentlichten Views
  das Partial `partials/neu-laden.blade.php` neu übernehmen und das `@include` in eigenen Kopien
  von `document` und `jobs` an den Anfang setzen.
- `NeuLadenFreigabe` hängt nicht mehr von `Application` ab.
- Route und Limiter `consentlaw-neu-laden` sind jetzt immer registriert; die Freigabe prüft nur
  noch die Aktion (ohne Schalter 404 ohne API-Aufruf) und das Partial (Button). Damit ist es
  egal, ob die Routen gecacht sind (`route:cache`). Bei gecachter Config nach einer Änderung an
  `APP_TEST` `php artisan config:clear` ausführen.
- Neu: Störungsmeldung (siehe „Störungsmeldung über alerts“). Events `RechtstextNichtLieferbar`,
  `NotstandVeraltet` und `TokenVermutlichUngueltig`; ein mitgelieferter Listener schickt dazu
  eine Mail (höchstens eine je Fall und 24 h). Neue ENV-Variablen `CONSENTLAW_ALERT_MAIL`,
  `CONSENTLAW_ALERT_MAILER`, `CONSENTLAW_ALERT_LISTENER`. Ohne `CONSENTLAW_ALERT_MAIL` geht keine
  Mail raus. Bei veröffentlichter Config den Block `alerts` ergänzen (sonst gelten die
  Standardwerte); bei veröffentlichten Views kommt `mail/stoerung.blade.php` neu hinzu.
- `ContentResolver::resolve()` erwartet zusätzlich `typ` und `locale` (für die Störungsmeldung),
  der Konstruktor zusätzlich den Event-Dispatcher. Betrifft nur, wer den Resolver direkt nutzt.
- **Breaking:** Die Störungsmeldung läuft über das Basis-Package `ithilbert/alerts` (Port
  `AlertReporter`). Die eigene Mail-Infrastruktur des Packages entfällt. Umstellung:
  - `.env`: `CONSENTLAW_ALERT_MAIL` → `ALERTS_MAIL_TO`, `CONSENTLAW_ALERT_MAILER` → `ALERTS_MAILER`.
    Die Werte bleiben gleich.
  - `CONSENTLAW_ALERT_LISTENER` entfällt ersatzlos. Der Listener ist immer aktiv. Meldungen
    lassen sich in alerts abschalten, z. B. mit `ALERTS_ENABLED=false`.
  - Die Schlüssel der Meldungen lauten `consentlaw.nicht-lieferbar`, `consentlaw.notstand-veraltet`
    und `consentlaw.token-vermutlich-ungueltig`. Freigabe: `php artisan alerts:reset <schlüssel>`.
  - `composer update ithilbert/consentlaw-client ithilbert/alerts` (alerts kommt von Packagist, ab consentlaw-client 1.0.1 als `^1.0`).
  - Bei veröffentlichter Config (`config/consentlaw.php`) den Block `alerts` löschen.
  - Die veröffentlichte Vorlage `resources/views/vendor/consentlaw/mail/stoerung.blade.php` wird
    nicht mehr genutzt und kann gelöscht werden.
  - Eine eigene 24-h-Sperre gibt es nicht mehr. Die Drosselung macht alerts
    (`ALERTS_SPERRE_STUNDEN`, Standard 24).

## Upgrade auf 1.2

- Neu: „Neu laden“-Button für Entwicklung und Test (siehe „Neu laden per Button
  (Entwicklung)“). Er ist standardmäßig **aus** und auf Production nie aktiv – bestehende
  Installationen ändern sich nicht.
- Neuer Config-Schlüssel `refresh_button` (ENV `CONSENTLAW_REFRESH_BUTTON`, Standard
  `false`). Bei veröffentlichter Config (`vendor:publish`) den Schlüssel ergänzen.
- Bei veröffentlichten Views (`consentlaw-views`) die neue Teilansicht
  `components/partials/neu-laden.blade.php` übernehmen und in eigenen Kopien von
  `components/document.blade.php` und `components/jobs.blade.php` am Ende einbinden:
  `@include('consentlaw::components.partials.neu-laden', ['typ' => $type, 'locale' => $locale])` (Jobs: `['typ' => 'jobs', 'locale' => $locale]`). Ohne `locale` lädt der Button bei Komponenten mit Sprachangabe die falsche Variante.
- Die Route nutzt die Middleware-Gruppe `web` und den Alias `throttle`; beides bringt jede
  Laravel-App mit.

## Sicherheits-Update 1.1.1

Verlangt `league/commonmark` ab 2.10.2. Ältere Versionen haben einen DoS in der GFM-Tabellen-Erweiterung ([GHSA-3q6v-r5mr-hxv8](https://github.com/advisories/GHSA-3q6v-r5mr-hxv8)) und einen Bypass von `DisallowedRawHtml` ([GHSA-97jj-33gv-5xf9](https://github.com/advisories/GHSA-97jj-33gv-5xf9)). Nach dem Update im Kundenprojekt: `composer update ithilbert/consentlaw-client league/commonmark`.

## Upgrade auf 1.1

- **Verhaltensänderung:** Ein einfacher Zeilenumbruch im Markdown wird jetzt als
  `<br />` ausgegeben (vorher: Leerzeichen, Text lief in einer Zeile zusammen). Texte, die
  über mehrere Zeilen umbrochen im Markdown stehen (Fließtext mit fester
  Zeilenbreite), erscheinen dadurch mit Zeilenumbrüchen – Absätze gehören in consentLaw
  durch Leerzeilen getrennt. Betroffen sind Dokumente, Job-Beschreibungen und JSON-LD.
  Eigene, veröffentlichte Views müssen nicht angepasst werden.
- Der Token wird in Exception-Meldungen und Logs maskiert (siehe „Sicherheit des Tokens“).
  Code, der den Token aus Meldungen herausliest, funktioniert nicht mehr.

## Upgrade auf 1.0

Änderungen, die bestehenden Code betreffen können:

- `ContentResolver::resolve()` liefert jetzt `ITHilbert\ConsentLaw\Data\Abruf` (Status,
  Payload, Abrufzeitpunkt) statt `?array`. Nur relevant, wenn der Resolver direkt
  verwendet oder ersetzt wird; die Endpoints (`get()`, `all()` …) sind unverändert und
  bieten zusätzlich `abrufen()`.
- Die Standard-URL ist `https://www.consentlaw.eu` (vorher `https://consentlaw.eu`, das
  per 301 weiterleitete). Eine eigene `CONSENTLAW_URL` bleibt unberührt.
- Die Formaterkennung am Inhalt entfällt: Ohne `format` in der API-Antwort gilt `markdown`.
- Neuer Config-Schlüssel `fallback.retry_after` (ENV `CONSENTLAW_FALLBACK_RETRY_AFTER`,
  Standard `300`): Wartezeit nach einer Störung. Bei veröffentlichter Config
  (`vendor:publish`) den Schlüssel ergänzen.
- Nur ein 404 gilt als „nicht veröffentlicht“ (wird gecacht, nicht wiederholt); jeder
  andere Fehlerstatus gilt als Störung und liefert den Fallback.
- Markdown wird gefiltert gerendert (`MarkdownRenderer`), rohes HTML und
  `javascript:`-Links werden entfernt.
- `consentlaw:load` endet bei „nicht veröffentlicht“ mit Exit-Code 0, außer alle Typen
  sind 404 (Token prüfen).

## Tests

Die Tests laufen ohne Projekt-Datenbank (`phpunit.xml` setzt SQLite `:memory:` fest). Im Workspace
`packages_dev` aus dem Host-Ordner, ein Befehl:

```bash
php vendor/bin/phpunit -c packages/consentlaw-client/phpunit.xml
```

Eigenständig im Paket: `composer install && vendor/bin/phpunit`.

## Lizenz

MIT – IT-Hilbert GmbH
