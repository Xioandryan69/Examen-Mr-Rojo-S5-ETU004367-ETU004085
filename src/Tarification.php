<?php
namespace Bungalows;

use PDO;

class Tarification
{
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
          AND statut = '''CONFIRMEE'''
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
}

?>