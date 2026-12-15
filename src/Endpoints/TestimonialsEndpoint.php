<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Endpoints;

use Illuminate\Support\Collection;
use ITHilbert\ConsentLaw\Data\Abruf;
use ITHilbert\ConsentLaw\Data\Abrufergebnis;
use ITHilbert\ConsentLaw\Data\Testimonial;
use ITHilbert\ConsentLaw\Support\ContentResolver;

/**
 * Zugriff auf die Kundenstimmen einer Domain samt Hinweis zur Echtheit
 * (§ 5b Abs. 3 UWG).
 */
final readonly class TestimonialsEndpoint
{
    public function __construct(
        private ContentResolver $resolver,
        private string $token,
        private ?string $locale,
    ) {}

    /**
     * @return Collection<int, Testimonial>
     */
    public function all(): Collection
    {
        return $this->abrufen()->inhalt;
    }

    /**
     * Wie all(), nennt aber zusätzlich den Grund (aktuell, Fallback, nicht
     * veröffentlicht, Störung). Der Inhalt ist immer eine Collection.
     *
     * @return Abrufergebnis<Collection<int, Testimonial>>
     */
    public function abrufen(): Abrufergebnis
    {
        $abruf = $this->abruf();

        return new Abrufergebnis($abruf->status, self::stimmenAus($abruf), stand: $abruf->fetchedAt);
    }

    /** Pflichthinweis zur Echtheit der Stimmen; null, wenn er fehlt oder leer ist. */
    public function echtheitHinweis(): ?string
    {
        return self::hinweisAus($this->abruf());
    }

    /**
     * Stimmen und Echtheitshinweis aus genau einem Abruf (ein Rendern = ein
     * API-Aufruf, auch bei abgeschaltetem Cache).
     *
     * @return array{stimmen: Collection<int, Testimonial>, hinweis: ?string}
     */
    public function stimmenMitHinweis(): array
    {
        $abruf = $this->abruf();

        return ['stimmen' => self::stimmenAus($abruf), 'hinweis' => self::hinweisAus($abruf)];
    }

    /**
     * @return Collection<int, Testimonial>
     */
    private static function stimmenAus(Abruf $abruf): Collection
    {
        $stimmen = $abruf->payload['testimonials'] ?? [];

        if (! is_array($stimmen)) {
            $stimmen = [];
        }

        return collect($stimmen)
            ->filter(static fn (mixed $row): bool => is_array($row))
            ->map(static fn (array $row): Testimonial => Testimonial::fromApi($row))
            ->values();
    }

    private static function hinweisAus(Abruf $abruf): ?string
    {
        $hinweis = $abruf->payload['echtheit_hinweis'] ?? null;

        if (! is_string($hinweis)) {
            return null;
        }

        $hinweis = trim($hinweis);

        return $hinweis === '' ? null : $hinweis;
    }

    /**
     * Verwirft Cache-Eintrag und Sperrvermerk und ruft sofort frisch ab.
     *
     * @return Abrufergebnis<Collection<int, Testimonial>>
     */
    public function neuLaden(): Abrufergebnis
    {
        $this->forget();

        return $this->abrufen();
    }

    /** Verwirft Cache-Eintrag und Sperrvermerk (Fallback-Datei bleibt erhalten). */
    public function forget(): void
    {
        $this->resolver->forget($this->cacheKey());
    }

    private function abruf(): Abruf
    {
        return $this->resolver->resolve(
            key: $this->cacheKey(),
            typ: 'testimonials',
            locale: $this->locale,
            endpoint: "api/testimonials/{$this->token}",
            query: ['locale' => $this->locale],
            group: $this->gruppe(),
        );
    }

    /**
     * Der Token geht (gekürzt gehasht) in den Key ein: Nach einem Token-Wechsel
     * darf kein Inhalt der vorherigen Domain wiederverwendet werden.
     */
    private function cacheKey(): string
    {
        return $this->gruppe().'.'.substr(sha1($this->token), 0, 8);
    }

    /** Schlüssel ohne Token-Anteil – fasst die Fallback-Einträge aller Tokens eines Inhalts zusammen. */
    private function gruppe(): string
    {
        return implode('.', array_filter(['testimonials', $this->locale]));
    }
}
