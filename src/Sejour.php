<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Sejour
{
    /** Retourne le nombre minimal de nuits exigé pour la période demandée. */
    public static function nuitsMinimales(string $arrivee, string $depart): int
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null || $depart <= $arrivee) {
            throw new InvalidArgumentException('La période doit contenir deux dates valides et un départ après l\'arrivée.');
        }

        $hauteSaison = false;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $moisJour = substr($nuit, 5);
            if ($moisJour >= '12-24' || $moisJour <= '01-01') {
                return 5;
            }
            if (Saison::coefficient($nuit) === 150) {
                $hauteSaison = true;
            }
        }

        return $hauteSaison ? 3 : 1;
    }
}
