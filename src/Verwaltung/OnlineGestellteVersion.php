<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Verwaltung;

/**
 * Ergebnis von {@see Verwaltung::onlineStellen()}: die Version nach dem Online-Stellen und
 * optional ein Hinweis, wenn die Domain für den Typ die globale Fassung erbt (die Version
 * wird dann noch nicht ausgeliefert).
 */
final readonly class OnlineGestellteVersion
{
    public function __construct(
        public RechtstextVersion $version,
        public ?string $hinweis = null,
    ) {}

    /**
     * Typ aus dem Antwortfeld `typ`, sonst der angefragte Typ.
     *
     * @param  array<mixed>  $daten
     */
    public static function ausApi(string $typ, array $daten): self
    {
        $hinweis = ApiFelder::textOderNull($daten, 'hinweis');

        return new self(
            version: RechtstextVersion::ausApi(ApiFelder::textOderNull($daten, 'typ') ?? $typ, $daten),
            hinweis: $hinweis === null || trim($hinweis) === '' ? null : $hinweis,
        );
    }

    public function erbtGlobaleFassung(): bool
    {
        return $this->hinweis !== null;
    }
}
