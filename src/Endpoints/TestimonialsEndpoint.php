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
        $stimmen = $abruf->payload['testimonials'] ?? [];

        if (! is_array($stimmen)) {
            $stimmen = [];
        }

        return new Abrufergebnis($abruf->status, collect($stimmen)
            ->filter(static fn (mixed $row): bool => is_array($row))
            ->map(static fn (array $row): Testimonial => Testimonial::fromApi($row))
            ->values(), stand: $abruf->fetchedAt);
    }

    /** Pflichthinweis zur Echtheit der Stimmen; null, wenn er fehlt oder leer ist. */
    public function echtheitHinweis(): ?string
    {
        $hinweis = $this->abruf()->payload['echtheit_hinweis'] ?? null;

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
        );
    }

    /**
     * Der Token geht (gekürzt gehasht) in den Key ein: Nach einem Token-Wechsel
     * darf kein Inhalt der vorherigen Domain wiederverwendet werden.
     */
    private function cacheKey(): string
    {
        $parts = array_filter(['testimonials', $this->locale, substr(sha1($this->token), 0, 8)]);

        return implode('.', $parts);
    }
}
