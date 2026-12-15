<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Tests;

/**
 * API-Antworten für `GET /api/testimonials/{token}` (Spec features/testimonials.md, #3832).
 */
trait TestimonialsPayload
{
    protected const HINWEIS = 'Die hier gezeigten Kundenstimmen haben wir selbst ausgewählt.';

    /**
     * @param  array<string, mixed>  $stimme  Felder, die die Standard-Stimme überschreiben
     * @param  array<string, mixed>  $antwort  Felder, die die Antwort überschreiben (z. B. echtheit_hinweis)
     * @return array<string, mixed>
     */
    protected function testimonialsPayload(array $stimme = [], array $antwort = []): array
    {
        $eintrag = array_merge([
            'id' => 5,
            'name' => 'Anna Muster',
            'firma' => 'Muster GmbH',
            'text' => "Super\nArbeit",
            'sterne' => 5,
            'datum' => '2026-11-02',
        ], $stimme);

        return array_merge([
            'domain_id' => 2,
            'testimonials' => [$eintrag],
            'total' => 1,
            'echtheit_hinweis' => self::HINWEIS,
        ], $antwort);
    }

    /** @return list<string> */
    protected function testimonialsAufrufe(): array
    {
        return array_values(array_filter($this->aufrufe, static fn (string $url): bool => str_contains($url, '/api/testimonials/')));
    }
}
