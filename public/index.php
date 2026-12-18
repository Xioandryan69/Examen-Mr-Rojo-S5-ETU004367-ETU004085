<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Dates;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    $erreur [] = array();

    // il faut verifier les 2 dates si c'est des vraies dates au format AAAA-MM-JJ
    if (Dates::lire((string) $d->arrivee) === null || Dates::lire((string) $d->depart) === null) {
        $erreur['format'] = 'Les dates doivent être au format AAAA-MM-JJ.';
    }

    // Verification de date d'arrive si c'est deja passe
    if (Dates::lire((string) $d->arrivee) < new DateTime()) {
        $erreur['arrivee'] = 'La date d\'arrivée ne peut pas être dans le passé.';
    }

    // Verification de date de depart si c'est est avant la date d'arrivee
    if (Dates::lire((string) $d->depart) < Dates::lire((string) $d->arrivee)) {
        $erreur['depart'] = 'La date de départ ne peut pas être avant la date d\'arrivée.';
    }

    // Verification de la capacite du bungalow selectionne
    if (!verifierCapacite((int) $d->id_bungalow, (int) $d->adultes, (int) $d->enfants)) {
        $erreur['capacite'] = 'Le nombre total d\'adultes et d\'enfants dépasse la capacité du bungalow sélectionné.';
    }

    // Verification dn séjour dure **30 nuits au plus**. Il faut **au moins un adulte**.
    $ecart = Dates::ecartJours((string) $d->arrivee, (string) $d->depart);
    if ($ecart > 30) {
        $erreur['duree'] = 'Un séjour ne peut pas durer plus de 30 nuits.';
    }
    if ((int) $d->adultes < 1) {
        $erreur['adultes'] = 'Il faut au moins un adulte pour un séjour.';
    }
    if ((int) $d->enfants < 0) {
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,

        'message' => $erreur !== [] ? [
            'type' => 'erreur',
            'texte' => 'Des erreurs sont survenues dans le formulaire.'
        ] : null
    ];
}

function verifierCapacite(int $id_bungalow, int $adultes, int $enfants): bool
{
    $db = Base::ouvrir();
    $bungalow = $db->query('SELECT capacite FROM bungalow WHERE id = ?', $id_bungalow)->fetch();
    if (!$bungalow) {
        return false; // Bungalow non trouvé
    }
    $capacite = (int) $bungalow['capacite'];
    return ($adultes + $enfants) <= $capacite;
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn() => page());
Flight::route('POST /devis', fn () => page(['saisie' => demande()]));


// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
Flight::route('POST /devis', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();
    $erreurs = [];

    $stmt = $db->prepare('SELECT id FROM bungalow WHERE id = :id');
    $stmt->execute([':id' => $saisie['id_bungalow']]);
    if (!$stmt->fetchColumn()) {
        $erreurs[] = 'Bungalow inexistant.';
    }

    // TODO (Personne A) : valider R1, R3, R4 dans $erreurs.
    // Si dates valides et pas d'erreurs bloquantes :
    if ($erreurs === [] && $saisie['arrivee'] !== '' && $saisie['depart'] !== '' && $saisie['depart'] > $saisie['arrivee']) {
        if (!Disponibilite::estDisponible($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
            $erreurs[] = 'Bungalow indisponible sur cette période.';
        }
    }

    $resultat = $erreurs !== []
        ? ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false]
        : [
            'erreurs' => [],
            'lignes' => [['Disponibilité', 'Demande acceptable']],
            'detail' => [],
            'reservable' => false,
        ];

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => $resultat,
    ]);
});
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
