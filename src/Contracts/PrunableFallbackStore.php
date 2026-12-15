<?php

declare(strict_types=1);

namespace ITHilbert\ConsentLaw\Contracts;

/**
 * Optionale Erweiterung eines Fallback-Speichers: Aufräumen nach einem Token-Wechsel.
 *
 * Eine Gruppe ist der Schlüssel eines Inhalts ohne Token-Anteil (z. B. "agb.de"
 * zu "agb.de.<hash>"). Der ContentResolver ruft pruneGroup() nach einem
 * erfolgreichen Abruf und nach einer 404-Antwort auf (AK12 robustheit), damit
 * Fallback-Stände früherer Tokens nicht liegen bleiben. Speicher ohne dieses
 * Interface funktionieren unverändert weiter, es wird dann nur nicht aufgeräumt.
 */
interface PrunableFallbackStore
{
    /**
     * Löscht alle Einträge der Gruppe außer dem Schlüssel $keepKey.
     *
     * Trifft nur Schlüssel der Form "<group>.<token-hash>" – nicht die anderer
     * Sprachen (Gruppe "agb" trifft nicht "agb.de.<hash>").
     *
     * Darf nicht werfen (wie forget()): Speicherfehler fängt die Implementierung
     * selbst ab.
     */
    public function pruneGroup(string $group, string $keepKey): void;
}
