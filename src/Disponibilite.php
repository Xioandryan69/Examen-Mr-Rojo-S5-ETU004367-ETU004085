<?php
namespace Bungalows;

use DomainException;
use InvalidArgumentException;
use PDO;

class Disponibilite
{
    public static function compterConflitsReservations(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerReservationId = null): int
    {
        $sql = ' SELECT COUNT(*)      FROM reservation   WHERE id_bungalow = :id_bungalow        AND statut = :statut  AND arrivee < :depart  AND depart > :arrivee ';
        if ($ignorerReservationId !== null) {
            $sql .= ' AND id <> :ignorer_id';
        }
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':id_bungalow', $idBungalow, PDO::PARAM_INT);
        $stmt->bindValue(':statut', 'CONFIRMEE', PDO::PARAM_STR);
        $stmt->bindValue(':depart', $depart, PDO::PARAM_STR);
        $stmt->bindValue(':arrivee', $arrivee, PDO::PARAM_STR);
        if ($ignorerReservationId !== null) {
            $stmt->bindValue(':ignorer_id', $ignorerReservationId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
    public static function compterFermetures(PDO $db, int $idBungalow, string $arrivee, string $depart): int
    {
        $sql = '             SELECT COUNT(*)             FROM fermeture             WHERE id_bungalow = :id_bungalow               AND debut < :depart               AND fin > :arrivee         ';
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':id_bungalow', $idBungalow, PDO::PARAM_INT);
        $stmt->bindValue(':depart', $depart, PDO::PARAM_STR);
        $stmt->bindValue(':arrivee', $arrivee, PDO::PARAM_STR);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
    public static function compterConflits(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerReservationId = null): int
    {
        $reservations = self::compterConflitsReservations($db, $idBungalow, $arrivee, $depart, $ignorerReservationId);
        $fermetures = self::compterFermetures($db, $idBungalow, $arrivee, $depart);
        return $reservations + $fermetures;
    }
    public static function estDisponible(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerReservationId = null): bool
    {
        return self::compterConflits($db, $idBungalow, $arrivee, $depart, $ignorerReservationId) === 0;
    }

    public static function prochaineArriveeLibre(
        PDO $db,
        int $idBungalow,
        int $nbNuits,
        string $debutRecherche
    ): ?string {
        if ($idBungalow < 1) {
            throw new InvalidArgumentException('Bungalow invalide.');
        }
        if ($nbNuits < 1 || $nbNuits > 30) {
            throw new InvalidArgumentException('Le nombre de nuits doit être compris entre 1 et 30.');
        }

        $debut = Dates::lire($debutRecherche);
        if ($debut === null) {
            throw new InvalidArgumentException('La date de recherche doit être valide au format AAAA-MM-JJ.');
        }

        $stmt = $db->prepare('SELECT 1 FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $idBungalow]);
        if ($stmt->fetchColumn() === false) {
            throw new DomainException('Bungalow inexistant.');
        }

        $finHorizon = $debut->modify('+1 year')->format('Y-m-d');
        for ($arrivee = $debutRecherche; $arrivee < $finHorizon; $arrivee = Dates::ajouter($arrivee, 1)) {
            $depart = Dates::ajouter($arrivee, $nbNuits);
            if (self::estDisponible($db, $idBungalow, $arrivee, $depart)) {
                return $arrivee;
            }
        }

        return null;
    }
}
