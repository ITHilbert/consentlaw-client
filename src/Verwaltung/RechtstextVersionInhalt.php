<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

use Carbon\CarbonImmutable;

/** Eine Version eines Rechtstexts mit Inhalt (HTML, unverändert aus consentLaw). */
final readonly class RechtstextVersionInhalt
{
    public function __construct(
        public string $versionId,
        public string $typ,
        public RechtstextStatus $status,
        public ?string $versionsbezeichnung,
        public string $inhalt,
        public ?CarbonImmutable $erstelltAm = null,
        public ?CarbonImmutable $geaendertAm = null,
        public ?CarbonImmutable $onlineSeit = null,
    ) {}

    /** @param  array<mixed>  $daten */
    public static function ausApi(array $daten): self
    {
        return new self(
            versionId: ApiFelder::text($daten, 'version_id'),
            typ: ApiFelder::text($daten, 'typ'),
            status: RechtstextStatus::ausApi(ApiFelder::pflicht($daten, 'status')),
            versionsbezeichnung: ApiFelder::textOderNull($daten, 'versionsbezeichnung'),
            inhalt: ApiFelder::text($daten, 'inhalt'),
            erstelltAm: ApiFelder::datumOderNull($daten, 'erstellt_am'),
            geaendertAm: ApiFelder::datumOderNull($daten, 'geaendert_am'),
            onlineSeit: ApiFelder::datumOderNull($daten, 'online_seit'),
        );
    }
}
