<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Dates;
use Bungalows\ReservationService;
use Bungalows\Saison;
use Bungalows\Sejour;
use Bungalows\Tarification;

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
    $jour = jourDuFormulaire();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => $jour,
        'recherche_libre' => ['id_bungalow' => 1, 'nuits' => 1, 'debut' => $jour],
        'recherche_libre_resultat' => null,
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;

    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}



function verifierCapacite(PDO $db, int $id_bungalow, int $adultes, int $enfants): ?bool
{
    $stmt = $db->prepare('SELECT capacite FROM bungalow WHERE id = :id');
    $stmt->execute([':id' => $id_bungalow]);
    $capacite = $stmt->fetchColumn();

    if ($capacite === false) {
        return null;
    }
    $placesEnfants = intdiv(max(0, $enfants) + 1, 2);
    return ($adultes + $placesEnfants) <= (int) $capacite;
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

function validerDemandeNiveau1(PDO $db, array $saisie, string $jour): array
{
    $arrivee = $saisie['arrivee'];
    $depart = $saisie['depart'];
    $adultes = $saisie['adultes'];
    $enfants = $saisie['enfants'];
    $idBungalow = $saisie['id_bungalow'];

    // R1 : vraies dates au format AAAA-MM-JJ -> si invalide, SEUL ce refus s'affiche
    if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
        return [
            'erreurs' => ['Dates invalides : utilisez de vraies dates au format AAAA-MM-JJ.'],
            'dates_ok' => false,
        ];
    }
    if (Dates::lire($jour) === null) {
        return [
            'erreurs' => ['Date du jour invalide : utilisez le format AAAA-MM-JJ.'],
            'dates_ok' => false,
        ];
    }

    $erreursDates = [];
    if ($arrivee < $jour) {
        $erreursDates[] = 'La date d\'arrivée ne peut pas être dans le passé.';
    }
    if ($depart <= $arrivee) {
        $erreursDates[] = 'La date de départ doit être strictement après la date d\'arrivée.';
    }

    if ($erreursDates !== []) {
        return [
            'erreurs' => $erreursDates,
            'dates_ok' => false,
        ];
    }

    // R3 & R4 : cumulables
    $erreurs = [];
    $nbNuits = Dates::ecartJours($arrivee, $depart);

    if ($nbNuits > 30) {
        $erreurs[] = 'Un séjour ne peut pas durer plus de 30 nuits.';
    }
    if ($adultes < 1) {
        $erreurs[] = 'Il faut au moins un adulte.';
    }
    if ($enfants < 0) {
        $erreurs[] = 'Le nombre d\'enfants ne peut pas être négatif.';
    }

    $capOk = verifierCapacite($db, $idBungalow, $adultes, $enfants);
    if ($capOk === null) {
        $erreurs[] = 'Bungalow inexistant.';
    } elseif ($capOk === false) {
        $erreurs[] = 'Capacité du bungalow dépassée.';
    }

    return [
        'erreurs' => $erreurs,
        'dates_ok' => true,
    ];
}

Flight::route('GET /', fn() => page());


// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
Flight::route('POST /devis', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();
    $validation = validerDemandeNiveau1($db, $saisie, $jour);
    $erreurs = $validation['erreurs'];

    // R7 et R2 : uniquement si la demande est valide
    if ($erreurs === [] && $validation['dates_ok']) {
        $nuitsMinimales = Sejour::nuitsMinimales($saisie['arrivee'], $saisie['depart']);
        if (Dates::ecartJours($saisie['arrivee'], $saisie['depart']) < $nuitsMinimales) {
            $erreurs[] = "Séjour trop court : cette période exige au moins $nuitsMinimales nuits.";
        }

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
    if ($erreurs === [] && $validation['dates_ok']) {
        $stmt = $db->prepare('SELECT nom, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $saisie['id_bungalow']]);
        $bungalow = $stmt->fetch();

        if ($bungalow !== false) {
            $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
            $nbNuits = count($nuits);
            $sousTotal = 0;
            $detail = [];
            $aHauteSaison = false;

            foreach ($nuits as $nuit) {
                if (Saison::coefficient($nuit) === 150) {
                    $aHauteSaison = true;
                }
                $prixNuit = Tarification::prixNuit((int) $bungalow['prix_base'], $nuit);
                $sousTotal += $prixNuit;
                $detail[] = [$nuit, $prixNuit];
            }

            $pctLongue = Tarification::pctLongueDuree($nbNuits);
            $pctFidelite = $saisie['email'] !== ''
                ? Tarification::pctFidelite($db, $saisie['email'], $jour, $aHauteSaison)
                : 0;

            $remise = Tarification::calculerRemise($sousTotal, $pctLongue, $pctFidelite);
            $net = $sousTotal - $remise['montant'];
            $taxe = Tarification::calculerTaxe($saisie['adultes'], $nbNuits);
            $total = $net + $taxe;
            $acompte = Tarification::calculerAcompte($net, $jour, $saisie['arrivee']);

            $libelleRemise = match ($remise['type']) {
                'longue_duree' => 'Remise longue durée (' . $remise['pct'] . ' %)',
                'fidelite' => 'Remise fidélité (' . $remise['pct'] . ' %)',
                default => 'Remise (aucune)',
            };

            $resultat = [
                'erreurs' => [],
                'lignes' => [
                    ['Nombre de nuits', (string) $nbNuits],
                    ['Sous-total', $sousTotal],
                    [$libelleRemise, $remise['montant']],
                    ['Net', $net],
                    ['Taxe de séjour', $taxe],
                    ['Total', $total],
                    ['Acompte à verser', $acompte],
                ],
                'detail' => $detail,
                'reservable' => true,
            ];
        }
    }
    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => $resultat,
    ]);
});
//   POST /reserver       enregistre la réservation

Flight::route('POST /prochaine-libre', function (): void {
    $donnees = Flight::request()->data;
    $idBungalow = filter_var((string) $donnees->id_bungalow, FILTER_VALIDATE_INT);
    $nbNuits = filter_var((string) $donnees->nuits, FILTER_VALIDATE_INT);
    $debutRecherche = (string) $donnees->debut;
    $recherche = [
        'id_bungalow' => is_int($idBungalow) ? $idBungalow : 0,
        'nuits' => is_int($nbNuits) ? $nbNuits : 1,
        'debut' => $debutRecherche,
    ];

    try {
        if (!is_int($idBungalow) || !is_int($nbNuits)) {
            throw new \InvalidArgumentException('Bungalow et nombre de nuits doivent être des nombres entiers.');
        }

        $arriveeLibre = Disponibilite::prochaineArriveeLibre(
            Base::ouvrir(),
            $idBungalow,
            $nbNuits,
            $debutRecherche
        );
        $resultatRecherche = $arriveeLibre === null
            ? ['type' => 'erreur', 'texte' => 'Aucune arrivée libre dans l\'horizon d\'un an.']
            : ['type' => 'ok', 'texte' => 'Prochaine arrivée libre : ' . $arriveeLibre . '.'];
    } catch (\DomainException | \InvalidArgumentException $e) {
        $resultatRecherche = ['type' => 'erreur', 'texte' => $e->getMessage()];
    }

    page([
        'recherche_libre' => $recherche,
        'recherche_libre_resultat' => $resultatRecherche,
    ]);
});

Flight::route('POST /annuler/@id', function ($id): void {
    $jour = jourDuFormulaire();
    $idReservation = filter_var((string) $id, FILTER_VALIDATE_INT);

    if ($idReservation === false || $idReservation < 1) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Identifiant de réservation invalide.'],
        ]);
        return;
    }

    try {
        $annulation = ReservationService::annulerEnTransaction(Base::ouvrir(), $idReservation, $jour);
        $message = sprintf(
            'Réservation annulée. Pénalité (%d %%) : %d Ar ; remboursement : %d Ar ; reste dû : %d Ar.',
            $annulation['pourcentage'],
            $annulation['penalite'],
            $annulation['remboursement'],
            $annulation['reste_du']
        );
        page([
            'jour' => $jour,
            'message' => ['type' => 'ok', 'texte' => $message],
        ]);
    } catch (\DomainException | \InvalidArgumentException $e) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => $e->getMessage()],
        ]);
    }
});

Flight::route('POST /reserver', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();
    $validation = validerDemandeNiveau1($db, $saisie, $jour);
    $erreurs = $validation['erreurs'];

    if ($saisie['nom_client'] === '') {
        $erreurs[] = 'Le nom du client est obligatoire pour réserver.';
    }

    if ($erreurs === [] && $validation['dates_ok']) {
        $nuitsMinimales = Sejour::nuitsMinimales($saisie['arrivee'], $saisie['depart']);
        if (Dates::ecartJours($saisie['arrivee'], $saisie['depart']) < $nuitsMinimales) {
            $erreurs[] = "Séjour trop court : cette période exige au moins $nuitsMinimales nuits.";
        }

        if (!Disponibilite::estDisponible($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
            $erreurs[] = 'Bungalow indisponible sur cette période.';
        }
    }

    $stmt = $db->prepare('SELECT nom, prix_base FROM bungalow WHERE id = :id');
    $stmt->execute([':id' => $saisie['id_bungalow']]);
    $bungalow = $stmt->fetch();

    if ($erreurs === [] && $bungalow === false) {
        $erreurs[] = 'Bungalow inexistant.';
    }

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => [
                'type' => 'erreur',
                'texte' => 'Réservation refusée.',
            ],
        ]);
        return;
    }

    $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
    $nbNuits = count($nuits);
    $sousTotal = 0;
    $aHauteSaison = false;

    foreach ($nuits as $nuit) {
        if (Saison::coefficient($nuit) === 150) {
            $aHauteSaison = true;
        }
        $sousTotal += Tarification::prixNuit((int) $bungalow['prix_base'], $nuit);
    }

    $pctLongue = Tarification::pctLongueDuree($nbNuits);
    $pctFidelite = $saisie['email'] !== ''
        ? Tarification::pctFidelite($db, $saisie['email'], $jour, $aHauteSaison)
        : 0;
    $remise = Tarification::calculerRemise($sousTotal, $pctLongue, $pctFidelite);
    $net = $sousTotal - $remise['montant'];
    $taxe = Tarification::calculerTaxe($saisie['adultes'], $nbNuits);
    $acompte = Tarification::calculerAcompte($net, $jour, $saisie['arrivee']);

    try {
        $idReservation = ReservationService::reserverEnTransaction($db, [
            'id_bungalow' => $saisie['id_bungalow'],
            'nom_client'  => $saisie['nom_client'],
            'email'       => $saisie['email'],
            'arrivee'     => $saisie['arrivee'],
            'depart'      => $saisie['depart'],
            'adultes'     => $saisie['adultes'],
            'enfants'     => $saisie['enfants'],
            'net'         => $net,
            'taxe'        => $taxe,
            'verse'       => $acompte,
            'cree_le'     => $jour,
        ]);

        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'message' => [
                'type' => 'ok',
                'texte' => sprintf(
                    'Réservation #%d confirmée. Net : %d Ar ; taxe : %d Ar ; acompte versé : %d Ar.',
                    $idReservation,
                    $net,
                    $taxe,
                    $acompte
                ),
            ],
        ]);
    } catch (\Throwable $e) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => [$e->getMessage()],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => [
                'type' => 'erreur',
                'texte' => 'Impossible d\'enregistrer la réservation.',
            ],
        ]);
    }
});

Flight::start();
