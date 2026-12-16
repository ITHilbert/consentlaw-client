<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

/** Eine Version eines Rechtstexts (ohne Inhalt). */
final readonly class RechtstextVersion
{
    public function __construct(
        public string $versionId,
        public string $typ,
        public RechtstextStatus $status,
        public ?string $versionsbezeichnung,
    ) {}

    /** @param  array<mixed>  $eintrag */
    public static function ausApi(string $typ, array $eintrag): self
    {
        return new self(
            versionId: ApiFelder::text($eintrag, 'version_id'),
            typ: $typ,
            status: RechtstextStatus::ausApi(ApiFelder::pflicht($eintrag, 'status')),
            versionsbezeichnung: ApiFelder::textOderNull($eintrag, 'versionsbezeichnung'),
        );
    }
}
