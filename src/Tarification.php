<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Tarification
{
    /** Calcule le prix d'une nuit avec les majorations saisonnière et de week-end. */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        if ($prixBase <= 0) {
            throw new InvalidArgumentException('Le prix de base doit être positif.');
        }

        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new InvalidArgumentException('La nuit doit être une date valide au format AAAA-MM-JJ.');
        }

        $coefficientWeekend = \in_array((int) $date->format('N'), [5, 6], true) ? 120 : 100;
        $numerateur = $prixBase * Saison::coefficient($nuit) * $coefficientWeekend;

        return intdiv($numerateur + 5_000, 10_000);
    }
}
