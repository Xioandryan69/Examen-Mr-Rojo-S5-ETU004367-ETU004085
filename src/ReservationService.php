<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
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
}