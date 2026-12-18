<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class ReservationService
{

    public static function reserverEnTransaction(PDO $db, array $data): int
    {
        $db->exec('BEGIN IMMEDIATE');

        try {
            $disponible = Disponibilite::estDisponible(
                $db,
                $data['id_bungalow'],
                $data['arrivee'],
                $data['depart']
            );

            if (!$disponible) {
                throw new RuntimeException('Bungalow indisponible sur cette période.');
            }

            $sql = <<<'SQL'
                INSERT INTO reservation (
                    id_bungalow, nom_client, email, arrivee, depart,
                    adultes, enfants, statut, net, taxe, verse, cree_le
                ) VALUES (
                    :id_bungalow, :nom_client, :email, :arrivee, :depart,
                    :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree_le
                )
                SQL;

            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':id_bungalow' => $data['id_bungalow'],
                ':nom_client'  => $data['nom_client'],
                ':email'       => $data['email'],
                ':arrivee'     => $data['arrivee'],
                ':depart'      => $data['depart'],
                ':adultes'     => $data['adultes'],
                ':enfants'     => $data['enfants'],
                ':net'         => $data['net'],
                ':taxe'        => $data['taxe'],
                ':verse'       => $data['verse'],
                ':cree_le'     => $data['cree_le'],
            ]);

            $id = (int) $db->lastInsertId();
            $db->exec('COMMIT');

            return $id;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->exec('ROLLBACK');
            }
            throw $e;
        }
    }

    public static function annulerEnTransaction(PDO $db, int $id, string $dateAnnulation): array
    {
        if ($id < 1) {
            throw new InvalidArgumentException('Identifiant de réservation invalide.');
        }
        if (Dates::lire($dateAnnulation) === null) {
            throw new InvalidArgumentException('La date d\'annulation doit être valide au format AAAA-MM-JJ.');
        }

        $db->exec('BEGIN IMMEDIATE');

        try {
            $stmt = $db->prepare('SELECT * FROM reservation WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $reservation = $stmt->fetch();

            if ($reservation === false) {
                throw new DomainException('Réservation inconnue.');
            }
            if ($reservation['statut'] !== 'CONFIRMEE') {
                throw new DomainException('Cette réservation est déjà annulée.');
            }
            if ($dateAnnulation >= $reservation['depart']) {
                throw new DomainException('Impossible d\'annuler à la date du départ ou après.');
            }

            $joursAvant = Dates::ecartJours($dateAnnulation, $reservation['arrivee']);
            $hauteSaison = Saison::coefficient($reservation['arrivee']) === 150;
            $pourcentage = self::pourcentagePenalite($joursAvant, $hauteSaison);
            $net = (int) $reservation['net'];
            $verse = (int) $reservation['verse'];
            $penalite = intdiv($net * $pourcentage + 50, 100);
            $remboursement = max(0, $verse - $penalite);
            $resteDu = max(0, $penalite - $verse);

            $update = $db->prepare(
                "UPDATE reservation
                 SET statut = 'ANNULEE', penalite = :penalite,
                     remboursement = :remboursement, annulee_le = :annulee_le
                 WHERE id = :id AND statut = 'CONFIRMEE'"
            );
            $update->execute([
                ':penalite' => $penalite,
                ':remboursement' => $remboursement,
                ':annulee_le' => $dateAnnulation,
                ':id' => $id,
            ]);

            if ($update->rowCount() !== 1) {
                throw new DomainException('La réservation ne peut plus être annulée.');
            }

            $db->exec('COMMIT');

            return [
                'pourcentage' => $pourcentage,
                'penalite' => $penalite,
                'remboursement' => $remboursement,
                'reste_du' => $resteDu,
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->exec('ROLLBACK');
            }
            throw $e;
        }
    }

    private static function pourcentagePenalite(int $joursAvant, bool $hauteSaison): int
    {
        [$seuilSansFrais, $seuilPartiel, $seuilFort] = $hauteSaison
            ? [28, 14, 4]
            : [14, 7, 2];

        if ($joursAvant >= $seuilSansFrais) {
            return 0;
        }
        if ($joursAvant >= $seuilPartiel) {
            return 30;
        }
        if ($joursAvant >= $seuilFort) {
            return 70;
        }
        return 100;
    }
}