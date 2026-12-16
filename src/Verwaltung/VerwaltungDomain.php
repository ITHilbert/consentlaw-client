<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

/** Eine Domain des consentLaw-Kontos. */
final readonly class VerwaltungDomain
{
    public function __construct(
        public int $id,
        public string $domain,
        public ?string $name,
        public ?string $rechtsrahmen,
    ) {}

    /** @param  array<mixed>  $eintrag */
    public static function ausApi(array $eintrag): self
    {
        return new self(
            id: ApiFelder::ganzzahl($eintrag, 'id'),
            domain: ApiFelder::text($eintrag, 'domain'),
            name: ApiFelder::textOderNull($eintrag, 'name'),
            rechtsrahmen: ApiFelder::textOderNull($eintrag, 'rechtsrahmen'),
        );
    }
}
