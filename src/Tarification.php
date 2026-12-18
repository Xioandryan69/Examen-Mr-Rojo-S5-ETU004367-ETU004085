<?php
declare(strict_types=1);
namespace Bungalows;
use InvalidArgumentException;

use PDO;

class Tarification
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
    public static function pctLongueDuree(int $nbNuits): int
    {
        if ($nbNuits >= 14) {
            return 15;
        }
        if ($nbNuits >= 7) {
            return 10;
        }
        return 0;
    }

    public static function compterSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $sql = <<<SQL
        SELECT COUNT(*)
        FROM reservation
        WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
          AND statut = 'CONFIRMEE'
          AND depart <= :jour
        SQL;

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':jour' => $jour,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public static function pctFidelite(PDO $db, string $email, string $jour, bool $aHauteSaison): int
    {
        if ($aHauteSaison) {
            return 0;
        }
        $nb = self::compterSejoursTermines($db, $email, $jour);
        if ($nb >= 5) {
            return 8;
        }
        if ($nb >= 2) {
            return 5;
        }
        return 0;
    }

    public static function calculerRemise(
        int $sousTotal,
        int $pctLongue,
        int $pctFidelite
    ): array {
        if ($pctLongue === 0 && $pctFidelite === 0) {
            return ['type' => 'aucune', 'pct' => 0, 'montant' => 0];
        }

        if ($pctLongue >= $pctFidelite) {
            $type = 'longue_duree';
            $pct = $pctLongue;
        } else {
            $type = 'fidelite';
            $pct = $pctFidelite;
        }

        $montant = intdiv($sousTotal * $pct + 50, 100);

        return ['type' => $type, 'pct' => $pct, 'montant' => $montant];
    }

    public static function calculerTaxe(int $adultes, int $nbNuits): int
    {
        $nuitsTaxables = min(max(0, $nbNuits), 7);
        return 2000 * max(0, $adultes) * $nuitsTaxables;
    }

    public static function calculerAcompte(int $net, string $jour, string $arrivee): int
    {
        if ($net <= 0) {
            return 0;
        }
        if (Dates::ecartJours($jour, $arrivee) < 7) {
            return $net;
        }
        $milliers = intdiv($net * 30 + 999, 1000);
        return min($net, $milliers * 1000);
    }
}

?>