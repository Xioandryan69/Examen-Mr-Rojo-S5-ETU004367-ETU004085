# Notes du binôme

**Binôme :** RANDRIAMAHEFA Jean Pierre (A, ETU004085) et Ny Avo Andrianandrainy (B, ETU004367)
**Groupe / classe :** À renseigner

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation R1, capacité R3, durée/adulte R4 | Disponibilité R2 |
| 2 | Saisons R5, week-end R6, séjour minimal R7 | Remises, taxe et acompte R8–R12 |
| 3 | Annulation R13–R14 | Réservation sûre R9 et R15 |

## Architecture choisie

- `Base` : ouvre la base SQLite, crée les tables/données de départ et installe le déclencheur du bonus B.
- `Dates` : valide les dates, calcule les écarts et énumère les nuits.
- `Disponibilite` : détecte les conflits de réservations/fermetures et recherche la prochaine arrivée libre (bonus A).
- `Saison` : retourne le coefficient saisonnier d'une nuit (R5).
- `Tarification` : calcule le prix d'une nuit, les remises, la taxe et l'acompte (R6, R8–R12).
- `Sejour` : détermine le nombre minimal de nuits (R7).
- `ReservationService` : enregistre et annule une réservation en transaction (R13–R15). La route `POST /reserver` reste à relier dans `public/index.php` (partie B).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Date de séjour impossible ou date simulée invalide | Refuser avec un seul message de date, avant les autres règles | Relecture du contrôle; essai fonctionnel à exécuter |
| 2 | R2 | Départ et arrivée le même jour | Ne pas considérer les nuits comme chevauchantes | Relecture de la condition; essai fonctionnel à exécuter |
| 3 | R3 | Vanille : 2 adultes et 5 enfants | Refuser : `2 + ceil(5/2) = 5` places pour une capacité de 4 | Calcul relu dans le contrôle; essai fonctionnel à exécuter |
| 4 | R4 | Séjour de plus de 30 nuits et aucun adulte | Afficher ensemble les deux refus cumulables | Relecture des conditions; essai fonctionnel à exécuter |
| 5 | R5–R6 | Nuit du 14/07 versus 15/07; vendredi de haute saison | Appliquer les bornes inclusives et multiplier saison par week-end | Valeurs calculées à la main; tests de tarification à exécuter |
| 6 | R7 | 24→27 décembre et 20→23 décembre | Refuser le premier (3 nuits, minimum 5); accepter le second (3 nuits, minimum 3) | Relecture des nuits testées; essai fonctionnel à exécuter |
| 7 | R13–R14 | Annulation 13 jours avant une arrivée haute saison | Appliquer 70 %, car les seuils doublés rendent le palier 4–13 jours applicable | Valeur vérifiée dans la table; test d'annulation à exécuter |
| 8 | Bonus A–B | Recherche avec réservations/fermetures; insertion chevauchante directe | Trouver Ylang le 16/01, Vanille le 08/03; bloquer l'insertion qui chevauche | Vérifiés sur une base SQLite en mémoire |

## Table de décision de l'annulation

| Jours entre annulation et arrivée | Arrivée hors haute saison | Arrivée en haute saison | Pénalité |
|---|---|---|---|
| Au moins 14 jours | 14 jours ou plus | 28 jours ou plus | 0 % |
| Palier intermédiaire | 7 à 13 jours | 14 à 27 jours | 30 % |
| Palier rapproché | 2 à 6 jours | 4 à 13 jours | 70 % |
| Dernier palier ou arrivée dépassée | 0 ou 1 jour, ou négatif | 0 à 3 jours, ou négatif | 100 % |

La haute saison est déterminée par la nuit d'arrivée seulement. La pénalité est calculée sur le net et arrondie à l'ariary le plus proche (0,5 vers le haut) ; remboursement et reste dû sont respectivement `max(0, versé - pénalité)` et `max(0, pénalité - versé)`.

### Jeux d'essai d'annulation à exécuter

| Arrivée | Date d'annulation | Jours avant | Taux | Pénalité | Remboursement | Reste dû |
|---|---|---:|---:|---:|---:|---:|
| 10/01/2027, hors haute saison | 27/12/2026 | 14 | 0 % | 0 Ar | 137 000 Ar | 0 Ar |
| 10/01/2027, hors haute saison | 03/01/2027 | 7 | 30 % | 136 800 Ar | 200 Ar | 0 Ar |
| 10/01/2027, hors haute saison | 05/01/2027 | 5 | 70 % | 319 200 Ar | 0 Ar | 182 200 Ar |
| 10/08/2027, haute saison | 13/07/2027 | 28 | 0 % | 0 Ar | 438 000 Ar | 0 Ar |
| 10/08/2027, haute saison | 28/07/2027 | 13 | 70 % | 1 020 600 Ar | 0 Ar | 582 600 Ar |
| 10/08/2027, haute saison | 06/08/2027 | 4 | 70 % | 1 020 600 Ar | 0 Ar | 582 600 Ar |
| 10/08/2027, haute saison | 07/08/2027 | 3 | 100 % | 1 458 000 Ar | 0 Ar | 1 020 000 Ar |

À vérifier également : identifiant inconnu, réservation déjà annulée et date d'annulation égale ou postérieure au départ doivent être refusés.

## Bonus A : prochaine arrivée libre

La recherche teste les dates d'arrivée de la date de départ choisie (incluse) jusqu'à son anniversaire l'année suivante (exclu). Pour chaque date candidate, elle vérifie toutes les nuits demandées avec la règle de disponibilité existante; le départ peut donc tomber après la fin de l'horizon.

| Bungalow | Nuits | Début de recherche | Première arrivée attendue |
|---|---:|---|---|
| Ylang | 2 | 13/01/2027 | 16/01/2027 |
| Vanille | 2 | 28/02/2027 | 08/03/2027 |

Ces exemples couvrent les réservations existantes et la période de fermeture. Vérifiés en mémoire : Ylang retourne `2027-01-16`, Vanille retourne `2027-03-08`.

## Bonus B : déclencheur anti-chevauchement

`Base::ouvrir()` installe `bonus-declencheur.sql`, y compris si la base SQLite existait déjà. Après avoir ouvert l'application une fois (ou exécuté le fichier du déclencheur manuellement), ces deux insertions directes illustrent le contrôle :

```sql
INSERT INTO reservation (
    id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
    statut, net, taxe, verse, cree_le
) VALUES (
    1, 'Test bonus', 'bonus@exemple.mg', '2027-04-01', '2027-04-03', 1, 0,
    'CONFIRMEE', 250000, 4000, 75000, '2026-12-18'
);

INSERT INTO reservation (
    id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
    statut, net, taxe, verse, cree_le
) VALUES (
    1, 'Test chevauchement', 'chevauchement@exemple.mg',
    '2027-04-02', '2027-04-04', 1, 0, 'CONFIRMEE', 250000, 4000, 75000,
    '2026-12-18'
);
```

La première insertion passe; la seconde doit être refusée avec `CHEVAUCHEMENT` (vérifié sur une base en mémoire). Le déclencheur ne rend pas `BEGIN IMMEDIATE` inutile : il protège la contrainte au niveau de la base, tandis que la transaction protège la séquence applicative de vérification puis d'enregistrement et permet son annulation atomique.

## Réponses aux questions

1. Pour deux séjours semi-ouverts `[arrivée, départ)`, ils se chevauchent si `arrivée1 < départ2 && départ1 > arrivée2`. Les inégalités strictes permettent un départ et une arrivée le même jour sans nuit partagée.
2. Le départ d'un client libère la nuit du même jour pour le prochain séjour : le premier client quitte le bungalow le matin et l'équipe le prépare avant l'arrivée suivante l'après-midi.
3. Dans C, la fidélité pourrait s'appliquer, mais les remises ne se cumulent pas : on retient la remise longue durée de 10 %, supérieure à 8 %. Dans E, la fidélité est non applicable, car le séjour comprend une nuit de haute saison.
4. La taxe est limitée aux sept premières nuits : `2 adultes × 2 000 Ar × min(14, 7) = 28 000 Ar`.
5. Pour une arrivée le 14 juillet, 13 jours avant correspond au palier 7–13, donc 30 %. Le 15 juillet est une nuit de haute saison : les seuils doublent, et 13 jours tombe dans le palier 4–13, donc 70 %. Seule la nuit d'arrivée détermine ce choix.
6. `DELETE` ferait perdre la trace de l'identité et du séjour du client, ainsi que l'historique financier (net, somme versée, pénalité et remboursement). Le statut `ANNULEE` conserve cet historique sans bloquer la disponibilité.
7. Sans verrou, deux clients peuvent chacun vérifier que le bungalow est libre avant que l'un ou l'autre n'insère sa réservation. Avec `BEGIN IMMEDIATE`, le premier verrouille l'écriture avant la vérification; le second attend la fin de la transaction puis voit la première réservation et est refusé.

## Bogue le plus instructif

1. **Symptôme :** une demande passée pouvait être acceptée si la date simulée était mal formée.
2. **Cause :** le contrôle d'arrivée passée était ignoré lorsque la lecture de cette date retournait `null`.
3. **Correction :** valider la date simulée explicitement et retourner un refus avant les autres contrôles.
4. **Vérification :** l'analyse PHP ne signale rien sur le contrôle ajouté; l'essai fonctionnel de cette date invalide reste à exécuter.
5. **Leçon :** une entrée de date invalide ne doit jamais désactiver silencieusement une règle métier.
