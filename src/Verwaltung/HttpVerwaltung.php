<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawResponseException;
use ITHilbert\ConsentLaw\Exceptions\ConsentLawUnavailableException;
use ITHilbert\ConsentLaw\Exceptions\MissingTokenException;
use ITHilbert\ConsentLaw\Exceptions\VerwaltungKonfliktException;
use ITHilbert\ConsentLaw\Exceptions\VerwaltungZugriffVerweigertException;
use ITHilbert\ConsentLaw\Support\TokenMaskierung;
use Throwable;

/**
 * Verwaltung über die consentLaw-API `/api/v1/verwaltung` (GET lesen, POST online stellen).
 *
 * Der Token steht nur im Header `Authorization: Bearer`. Fremde Meldungen werden
 * bereinigt, die fremde Exception wird nicht als `previous` durchgereicht, und der
 * Antwortinhalt eines Fehlers erscheint in keiner Meldung – einzige Ausnahme ist
 * `message` einer 409-Antwort (bereinigt, gekürzt). Kein Cache, kein Fallback;
 * wiederholt werden höchstens Störungen beim GET, nie 4xx und nie ein POST.
 */
final readonly class HttpVerwaltung implements Verwaltung
{
    private const PFAD = '/api/v1/verwaltung';

    /** Höchstlänge des Grunds aus einer 409-Antwort. */
    private const GRUND_MAX = 300;

    public function __construct(
        private HttpFactory $http,
        private string $baseUrl,
        private ?string $token,
        private int $timeout,
        private int $connectTimeout,
        private int $retries = 0,
        private int $retryDelay = 0,
    ) {}

    public function domains(): array
    {
        $daten = $this->hole('/domains');

        return array_map(
            static fn (mixed $eintrag): VerwaltungDomain => VerwaltungDomain::ausApi(ApiFelder::eintrag($eintrag, 'domains')),
            array_values(ApiFelder::liste($daten, 'domains')),
        );
    }

    public function rechtstexte(int $domainId): array
    {
        $daten = $this->hole("/domains/{$domainId}/rechtstexte");
        $ergebnis = [];

        foreach (ApiFelder::liste($daten, 'rechtstexte') as $typ => $versionen) {
            $typ = (string) $typ;
            $ergebnis[$typ] = array_map(
                static fn (mixed $eintrag): RechtstextVersion => RechtstextVersion::ausApi($typ, ApiFelder::eintrag($eintrag, 'rechtstexte')),
                array_values(ApiFelder::eintrag($versionen, 'rechtstexte')),
            );
        }

        return $ergebnis;
    }

    public function version(int $domainId, string $typ, string $versionId): RechtstextVersionInhalt
    {
        $daten = $this->hole(self::versionPfad($domainId, $typ, $versionId));

        return RechtstextVersionInhalt::ausApi($daten);
    }

    public function onlineStellen(int $domainId, string $typ, string $versionId): OnlineGestellteVersion
    {
        $daten = $this->sende('POST', self::versionPfad($domainId, $typ, $versionId).'/online', 'rechtstexte:veroeffentlichen');

        return OnlineGestellteVersion::ausApi($typ, $daten);
    }

    private static function versionPfad(int $domainId, string $typ, string $versionId): string
    {
        return "/domains/{$domainId}/rechtstexte/".rawurlencode($typ).'/'.rawurlencode($versionId);
    }

    /** Lesender Abruf (GET), bei Störungen bis zu `retries` Mal wiederholt. @return array<mixed> */
    private function hole(string $pfad): array
    {
        return $this->sende('GET', $pfad, 'verwaltung:lesen');
    }

    /**
     * Sendet eine Anfrage; nur GET wird bei Störungen wiederholt, ein POST genau einmal
     * (ein wiederholter Aufruf nach unklarem Ausgang ergäbe ein irreführendes 409).
     *
     * @param  'GET'|'POST'  $methode
     * @param  string  $faehigkeit  Fähigkeit des Tokens, die die Meldung bei 403 nennt
     * @return array<mixed>
     */
    private function sende(string $methode, string $pfad, string $faehigkeit): array
    {
        if ($this->token === null) {
            throw MissingTokenException::fuerVerwaltung();
        }

        $url = rtrim($this->baseUrl, '/').self::PFAD.$pfad;
        $anzeigeUrl = TokenMaskierung::bereinige($url, $this->token);

        try {
            $request = $this->http
                ->withToken($this->token)
                ->acceptJson()
                ->timeout($this->timeout)
                ->connectTimeout($this->connectTimeout);

            if ($methode === 'GET' && $this->retries > 0) {
                $request = $request->retry(
                    $this->retries + 1,
                    $this->retryDelay,
                    static fn (Throwable $e): bool => ! ($e instanceof RequestException && $e->response->clientError()),
                    throw: false,
                );
            }

            $response = $methode === 'GET' ? $request->get($url) : $request->send('POST', $url);
        } catch (ConnectionException $e) {
            throw new ConsentLawUnavailableException(
                "consentLaw-Verwaltung ist nicht erreichbar ({$anzeigeUrl}): ".TokenMaskierung::bereinige($e->getMessage(), $this->token)
            );
        } catch (Throwable $e) {
            throw new ConsentLawUnavailableException(
                "Unerwarteter Transportfehler bei {$anzeigeUrl}: ".TokenMaskierung::bereinige($e->getMessage(), $this->token)
            );
        }

        return $this->auswerten($response, $anzeigeUrl, $methode, $faehigkeit);
    }

    /** @return array<mixed> */
    private function auswerten(Response $response, string $anzeigeUrl, string $methode, string $faehigkeit): array
    {
        $status = $response->status();

        if ($status === 401 || $status === 403) {
            $grund = $status === 401
                ? 'Token ungültig, widerrufen oder nicht gesetzt.'
                : "Token ohne Fähigkeit {$faehigkeit}, Konto gesperrt, fremde Domain oder Rechtstext-Typ außerhalb des Tarifs.";

            throw new VerwaltungZugriffVerweigertException(
                "consentLaw-Verwaltung verweigert den Zugriff (Status {$status}, {$anzeigeUrl}): {$grund}",
                $status,
            );
        }

        if ($status === 404) {
            throw new ConsentLawResponseException("consentLaw-Verwaltung: nicht gefunden ({$anzeigeUrl}).", 404);
        }

        if ($status === 409 && $methode === 'POST') {
            $grund = $this->konfliktGrund($response);

            throw new VerwaltungKonfliktException(
                "consentLaw-Verwaltung lehnt die Aktion ab (Status 409, {$anzeigeUrl})".($grund === null ? '.' : ": {$grund}"),
                409,
                $grund,
            );
        }

        if (! $response->successful()) {
            throw new ConsentLawUnavailableException("consentLaw-Verwaltung antwortete mit Status {$status} ({$anzeigeUrl}).");
        }

        $daten = $response->json();

        if (! is_array($daten)) {
            throw new ConsentLawResponseException("consentLaw-Verwaltung lieferte keine gültige JSON-Antwort ({$anzeigeUrl}).", $status);
        }

        return $daten;
    }

    /** Einziger übernommener Antwortinhalt eines Fehlers: `message` bei 409, ohne Token, gekürzt. */
    private function konfliktGrund(Response $response): ?string
    {
        $daten = $response->json();
        $message = is_array($daten) ? ($daten['message'] ?? null) : null;

        if (! is_string($message) || trim($message) === '') {
            return null;
        }

        return mb_substr(TokenMaskierung::bereinige(trim($message), (string) $this->token), 0, self::GRUND_MAX);
    }
}
