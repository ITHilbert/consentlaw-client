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
use ITHilbert\ConsentLaw\Exceptions\VerwaltungZugriffVerweigertException;
use ITHilbert\ConsentLaw\Support\TokenMaskierung;
use Throwable;

/**
 * Verwaltung über die consentLaw-API `/api/v1/verwaltung` (nur GET).
 *
 * Der Token steht nur im Header `Authorization: Bearer`. Fremde Meldungen werden
 * bereinigt, die fremde Exception wird nicht als `previous` durchgereicht, und der
 * Antwortinhalt eines Fehlers erscheint in keiner Meldung. Kein Cache, kein Fallback;
 * wiederholt werden höchstens Störungen, nie 4xx.
 */
final readonly class HttpVerwaltung implements Verwaltung
{
    private const PFAD = '/api/v1/verwaltung';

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
        $daten = $this->hole("/domains/{$domainId}/rechtstexte/".rawurlencode($typ).'/'.rawurlencode($versionId));

        return RechtstextVersionInhalt::ausApi($daten);
    }

    /** @return array<mixed> */
    private function hole(string $pfad): array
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

            if ($this->retries > 0) {
                $request = $request->retry(
                    $this->retries + 1,
                    $this->retryDelay,
                    static fn (Throwable $e): bool => ! ($e instanceof RequestException && $e->response->clientError()),
                    throw: false,
                );
            }

            $response = $request->get($url);
        } catch (ConnectionException $e) {
            throw new ConsentLawUnavailableException(
                "consentLaw-Verwaltung ist nicht erreichbar ({$anzeigeUrl}): ".TokenMaskierung::bereinige($e->getMessage(), $this->token)
            );
        } catch (Throwable $e) {
            throw new ConsentLawUnavailableException(
                "Unerwarteter Transportfehler bei {$anzeigeUrl}: ".TokenMaskierung::bereinige($e->getMessage(), $this->token)
            );
        }

        return $this->auswerten($response, $anzeigeUrl);
    }

    /** @return array<mixed> */
    private function auswerten(Response $response, string $anzeigeUrl): array
    {
        $status = $response->status();

        if ($status === 401 || $status === 403) {
            $grund = $status === 401
                ? 'Token ungültig, widerrufen oder nicht gesetzt.'
                : 'Token ohne Fähigkeit verwaltung:lesen, Konto gesperrt, fremde Domain oder Rechtstext-Typ außerhalb des Tarifs.';

            throw new VerwaltungZugriffVerweigertException(
                "consentLaw-Verwaltung verweigert den Zugriff (Status {$status}, {$anzeigeUrl}): {$grund}",
                $status,
            );
        }

        if ($status === 404) {
            throw new ConsentLawResponseException("consentLaw-Verwaltung: nicht gefunden ({$anzeigeUrl}).", 404);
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
}
