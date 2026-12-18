<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Saison
{
    /** Retourne le coefficient saisonnier d'une nuit, en pourcentage. */
    public static function coefficient(string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new InvalidArgumentException('La nuit doit être une date valide au format AAAA-MM-JJ.');
        }

        $moisJour = $date->format('m-d');

        if (
            $moisJour >= '07-15' && $moisJour <= '09-15'
            || $moisJour >= '12-15'
            || $moisJour <= '01-05'
        ) {
            return 150;
        }

        if (
            $moisJour >= '05-01' && $moisJour <= '07-14'
            || $moisJour >= '09-16' && $moisJour <= '11-30'
        ) {
            return 120;
        }

        return 100;
    }
}
