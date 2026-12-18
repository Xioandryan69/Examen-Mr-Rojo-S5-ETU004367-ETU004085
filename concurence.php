<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\ReservationService;

$dbPath = __DIR__ . '/data/concurrence-test.sqlite';
@unlink($dbPath);

$init = new PDO('sqlite:' . $dbPath);
$init->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$init->exec('PRAGMA foreign_keys = ON');
$init->exec(file_get_contents(__DIR__ . '/schema.sql'));
$init->exec(file_get_contents(__DIR__ . '/seed.sql'));

$ouvrir = static function () use ($dbPath): PDO {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
};

echo "=== (a) Sans verrou : double réservation possible ===\n";
$c1 = $ouvrir();
$c2 = $ouvrir();

$arrivee = '2027-08-10';
$depart = '2027-08-15';
$idBungalow = 2; // Vanille

$ok1 = Disponibilite::estDisponible($c1, $idBungalow, $arrivee, $depart);
$ok2 = Disponibilite::estDisponible($c2, $idBungalow, $arrivee, $depart);
echo "Conn 1 dispo: " . ($ok1 ? 'oui' : 'non') . " | Conn 2 dispo: " . ($ok2 ? 'oui' : 'non') . "\n";

$sql = "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
        VALUES (2, 'Client', 'c@exemple.mg', '2027-08-10', '2027-08-15', 2, 0, 'CONFIRMEE', 1458000, 20000, 438000, '2026-12-18')";
$c1->exec($sql);
$c2->exec($sql);

$nb = (int) $c1->query("SELECT COUNT(*) FROM reservation WHERE id_bungalow=2 AND arrivee='2027-08-10' AND depart='2027-08-15' AND statut='CONFIRMEE'")->fetchColumn();
echo "Réservations créées sans verrou : $nb\n\n";

echo "=== (b) Avec BEGIN IMMEDIATE : la seconde est refusée ===\n";
@unlink($dbPath);
$init = new PDO('sqlite:' . $dbPath);
$init->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$init->exec('PRAGMA foreign_keys = ON');
$init->exec(file_get_contents(__DIR__ . '/schema.sql'));
$init->exec(file_get_contents(__DIR__ . '/seed.sql'));

$tx1 = $ouvrir();
$tx2 = $ouvrir();

$tx1->exec('BEGIN IMMEDIATE');
$tx1->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
            VALUES (2, 'Client A', 'a@exemple.mg', '2027-08-10', '2027-08-15', 2, 0, 'CONFIRMEE', 1458000, 20000, 438000, '2026-12-18')");

try {
    ReservationService::reserverEnTransaction($tx2, [
        'id_bungalow' => 2,
        'nom_client'  => 'Client B',
        'email'       => 'b@exemple.mg',
        'arrivee'     => '2027-08-10',
        'depart'      => '2027-08-15',
        'adultes'     => 2,
        'enfants'     => 0,
        'net'         => 1458000,
        'taxe'        => 20000,
        'verse'       => 438000,
        'cree_le'     => '2026-12-18',
    ]);
    echo "ERREUR : la seconde transaction aurait dû échouer\n";
} catch (Throwable $e) {
    echo "OK : seconde transaction bloquée (" . $e->getMessage() . ")\n";
}

$tx1->exec('COMMIT');
@unlink($dbPath);